<?php
session_start();
unset($_SESSION['admin'], $_SESSION['admin_id'], $_SESSION['admin_username']);
session_regenerate_id(true);
header("Location: login.php");
exit();
?>
