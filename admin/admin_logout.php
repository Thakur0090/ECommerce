<?php
session_start();
unset($_SESSION['admin']);
header("Location: admin_login.php?message=loggedout");
exit;
?>
