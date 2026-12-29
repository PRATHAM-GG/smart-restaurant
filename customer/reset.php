<?php
session_start();
// Clear only customer-side session data; keep any admin login intact
unset(
    $_SESSION['cart'],
    $_SESSION['order_code'],
    $_SESSION['order_id_db'],
    $_SESSION['cust_name'],
    $_SESSION['cust_phone'],
    $_SESSION['table_no']
);
header("Location: welcome.php");
exit();
?>
