<?php

define('PAYMENT_DEADLINE_HOURS', 48);

function expire_overdue_orders($conn) {
    $hours = PAYMENT_DEADLINE_HOURS;
    $sql = "UPDATE orders
            SET order_status = 'expired'
            WHERE order_status = 'pending'
              AND order_date < DATE_SUB(NOW(), INTERVAL $hours HOUR)";
    mysqli_query($conn, $sql);
}

function get_unpaid_pending_orders($conn, $user_id) {
    expire_overdue_orders($conn);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT order_id, total_amount, order_date
         FROM orders
         WHERE buyer_id = ? AND order_status = 'pending'
         ORDER BY order_id ASC"
    );
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $orders = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $orders[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $orders;
}

function get_payment_deadline_timestamp($order_date) {
    return strtotime($order_date) + (PAYMENT_DEADLINE_HOURS * 3600);
}
