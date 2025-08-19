<?php
session_start(); 

if (isset($_COOKIE['admin_id'])) {
    setcookie('admin_id', '', time() - 3600, '/'); 
}

if (isset($_COOKIE['token'])) {
    setcookie('token', '', time() - 3600, '/');
}

session_unset();
session_destroy();

header("Location: login.php");
exit;
?>
