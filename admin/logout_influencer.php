<?php
session_start(); 

if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time() - 3600, '/'); 
}

if (isset($_COOKIE['token'])) {
    setcookie('token', '', time() - 3600, '/');
}

session_unset();
session_destroy();

header("Location: marketer_login.php");
exit;
?>
