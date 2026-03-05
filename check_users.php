<?php
include 'config/database.php';
$res = mysqli_query($conn, 'SELECT id,name,email,role,status FROM users');
while($u = mysqli_fetch_assoc($res)) {
    echo "ID={$u['id']} Name={$u['name']} Email={$u['email']} Role={$u['role']} Status={$u['status']}\n";
}
?>