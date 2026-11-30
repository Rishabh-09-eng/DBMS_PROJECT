<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$error = $_SESSION['error'] ?? "";
$success = $_SESSION['success'] ?? "";
unset($_SESSION['error'], $_SESSION['success']);

if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $chk = mysqli_query($conn, "SELECT product_id FROM products WHERE product_id = $delete_id AND user_id = $user_id");
    if ($chk && mysqli_num_rows($chk) > 0) {
        mysqli_query($conn, "DELETE FROM products WHERE product_id = $delete_id");
        $success = "Product deleted successfully.";
    } else {
        $error = "Unable to delete product or permission denied.";
    }
}

$sql = "SELECT * FROM products WHERE user_id = $user_id ORDER BY product_id DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Product Listings - Online Auction</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="table-container">

        <div class="page-header">
            <h3>My Product Listings</h3>
            <a href="products.php" class="btn">+ Add New Product</a>
        </div>

        <?php if (!empty($success)) { ?>
            <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php } ?>

        <?php if (!empty($error)) { ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <?php if ($result && mysqli_num_rows($result) > 0) { ?>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Starting Price</th>
                    <th>Current Bid</th>
                    <th>Status</th>
                    <th>Result / Order</th>
                    <th>Actions</th>
                </tr>
                <?php while ($row = mysqli_fetch_assoc($result)) {
                    $pid = intval($row['product_id']);
                    $starting_price = $row['price'];
                    $auction_id = null;
                    $auction_status = 'active';
                    $current_bid = $starting_price;
                    $total_bids = 0;
                    $result_status = null;
                    $final_price = 0;
                    $winner_name = '';
                    $order_id = null;
                    $order_status = '';

                    $aucRes = mysqli_query($conn, "SELECT * FROM auctions WHERE product_id = $pid ORDER BY auction_id DESC LIMIT 1");
                    if ($aucRes && ($auc = mysqli_fetch_assoc($aucRes))) {
                        $auction_id = intval($auc['auction_id']);
                        $starting_price = $auc['starting_price'];
                        $auction_status = $auc['auction_status'];
                        $current_bid = $starting_price;

                        $bidRes = mysqli_query($conn, "SELECT COUNT(*) AS total_bids, MAX(bid_amount) AS max_bid FROM bids WHERE auction_id = $auction_id");
                        if ($bidRes && ($bidRow = mysqli_fetch_assoc($bidRes))) {
                            $total_bids = intval($bidRow['total_bids']);
                            if ($bidRow['max_bid'] !== null) {
                                $current_bid = $bidRow['max_bid'];
                            }
                        }

                        $resQuery = mysqli_query($conn, "SELECT * FROM auction_results WHERE auction_id = $auction_id LIMIT 1");
                        if ($resQuery && ($ar = mysqli_fetch_assoc($resQuery))) {
                            $result_status = $ar['result_status'];
                            $final_price = $ar['final_price'];

                            if ($result_status === 'sold') {
                                $winner_id = intval($ar['winner_id']);
                                $winRes = mysqli_query($conn, "SELECT name FROM users WHERE user_id = $winner_id LIMIT 1");
                                if ($winRes && ($winRow = mysqli_fetch_assoc($winRes))) {
                                    $winner_name = $winRow['name'];
                                }

                                $result_id = intval($ar['result_id']);
                                $ordRes = mysqli_query($conn, "SELECT order_id, order_status FROM orders WHERE result_id = $result_id LIMIT 1");
                                if ($ordRes && ($ordRow = mysqli_fetch_assoc($ordRes))) {
                                    $order_id = intval($ordRow['order_id']);
                                    $order_status = $ordRow['order_status'];
                                }
                            }
                        }
                    }
                    ?>
                    <tr>
                        <td><b><?php echo htmlspecialchars($row['title']); ?></b></td>
                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                        <td>$<?php echo number_format($starting_price, 2); ?></td>
                        <td>
                            <b>$<?php echo number_format($current_bid, 2); ?></b> (<?php echo $total_bids; ?> bids)
                        </td>
                        <td><?php echo htmlspecialchars(ucfirst($auction_status)); ?></td>
                        <td>
                            <?php if ($result_status === 'sold') { ?>
                                Sold to <b><?php echo htmlspecialchars($winner_name); ?></b> ($<?php echo number_format($final_price, 2); ?>)
                                <?php if ($order_id) { ?>
                                    <br><a href="order_details.php?order_id=<?php echo $order_id; ?>">Order #<?php echo $order_id; ?> (<?php echo htmlspecialchars($order_status); ?>)</a>
                                <?php } ?>
                            <?php } elseif ($result_status === 'unsold') { ?>
                                Ended Unsold
                            <?php } else { ?>
                                In progress
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($auction_id) { ?>
                                <a href="bid.php?auction_id=<?php echo $auction_id; ?>">View</a> |
                            <?php } ?>

                            <?php if ($auction_status === 'active') { ?>
                                <a href="products.php?edit=<?php echo $pid; ?>">Edit</a> |
                                <a href="end_auction.php?id=<?php echo $auction_id ?? $pid; ?>" onclick="return confirm('End this auction now?');">End Auction</a> |
                            <?php } ?>

                            <a href="manage_products.php?delete=<?php echo $pid; ?>" onclick="return confirm('Delete this listing?');" class="text-danger">Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p class="muted text-center">
                You have not listed any products yet. <a href="products.php">Add one now!</a>
            </p>
        <?php } ?>

    </div>

</body>
</html>
