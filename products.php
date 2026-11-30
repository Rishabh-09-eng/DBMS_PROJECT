<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$error = "";
$success = "";

if (isset($_POST['add_product'])) {
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $min_increment = isset($_POST['minimum_increment']) && floatval($_POST['minimum_increment']) > 0 ? floatval($_POST['minimum_increment']) : 1.00;
    $duration_days = isset($_POST['duration_days']) ? intval($_POST['duration_days']) : 7;
    $end_time = date('Y-m-d H:i:s', strtotime("+$duration_days days"));
    $description = trim($_POST['description']);
    $image = trim($_POST['image']);
    $status = 'Active';

    if (empty($title) || empty($category) || $price <= 0) {
        $error = "Please provide a valid title, category, and positive starting price.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO products (user_id, title, category, price, description, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issdsss", $user_id, $title, $category, $price, $description, $image, $status);

        if (mysqli_stmt_execute($stmt)) {
            $product_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $stmtAuc = mysqli_prepare($conn, "INSERT INTO auctions (product_id, starting_price, minimum_increment, start_time, end_time, auction_status) VALUES (?, ?, ?, NOW(), ?, 'active')");
            mysqli_stmt_bind_param($stmtAuc, "idds", $product_id, $price, $min_increment, $end_time);

            if (mysqli_stmt_execute($stmtAuc)) {
                mysqli_stmt_close($stmtAuc);
                $_SESSION['success'] = "Product and auction created successfully!";
                header("Location: manage_products.php");
                exit();
            } else {
                $error = "Failed to create auction: " . mysqli_stmt_error($stmtAuc);
                mysqli_stmt_close($stmtAuc);
            }
        } else {
            $error = "Failed to insert product: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $delete_id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: manage_products.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Product - Online Auction</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="container wide">
        <h2>Add New Product</h2>

        <?php if (!empty($error)) { ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form action="products.php" method="POST" onsubmit="return confirm('Are you ready to confirm and create this product? Once added, the auction will start immediately and cannot be edited.');">

            <label>Product Title</label>
            <input type="text" name="title" required>

            <div class="form-row">
                <div>
                    <label>Category</label>
                    <select name="category" required>
                        <option value="">Select Category</option>
                        <?php
                        $categories = ['Electronics', 'Collectibles', 'Fashion', 'Jewelry & Watches', 'Art & Antiques', 'Vehicles', 'Home & Garden', 'Other'];
                        foreach ($categories as $cat) {
                            echo "<option value=\"$cat\">$cat</option>";
                        }
                        ?>
                    </select>
                </div>

                <div>
                    <label>Starting Price ($)</label>
                    <input type="number" step="0.01" min="0.01" name="price" value="10.00" required>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Minimum Bid Increment ($)</label>
                    <input type="number" step="0.01" min="0.50" name="minimum_increment" value="5.00" required>
                </div>

                <div>
                    <label>Auction Duration</label>
                    <select name="duration_days">
                        <option value="1">1 Day</option>
                        <option value="3">3 Days</option>
                        <option value="7" selected>7 Days</option>
                        <option value="14">14 Days</option>
                        <option value="30">30 Days</option>
                    </select>
                </div>
            </div>

            <label>Description</label>
            <textarea name="description" rows="4" required></textarea>

            <label>Image URL (optional)</label>
            <input type="text" name="image">

            <button type="submit" name="add_product">Create Product</button>
        </form>

        <p class="text-center"><a href="manage_products.php">Back to Products</a></p>
    </div>

</body>
</html>
