<?php
include 'config/auth.php';
// destroy session
session_unset();
session_destroy();
header('Location: index.php');
exit;
?>