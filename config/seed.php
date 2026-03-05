<?php
// quick seeder for demonstration, run once via browser or CLI
include 'config/database.php';

function createUser($conn, $name, $email, $password, $role) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $name = mysqli_real_escape_string($conn, $name);
    $email = mysqli_real_escape_string($conn, $email);
    $role = (int)$role;
    mysqli_query($conn, "INSERT INTO users (name,email,password,role) VALUES ('$name','$email','$hash',$role)");
}

// create users if table empty
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users");
$row = mysqli_fetch_assoc($res);
if ($row && $row['cnt'] == 0) {
    createUser($conn, 'Super Admin', 'admin@example.com', 'adminpass', 2);
    createUser($conn, 'Operator One', 'operator@example.com', 'operatorpass', 1);
    createUser($conn, 'Regular User', 'user@example.com', 'userpass', 0);
    echo "Seeded default users.\n";
} else {
    echo "Users already exist, not seeding.\n";
}

// create a couple of events if none exist
$res2 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM events");
$row2 = mysqli_fetch_assoc($res2);
if ($row2 && $row2['cnt'] == 0) {
    mysqli_query($conn, "INSERT INTO events (title,category,status,capacity,event_date,location,description,image) VALUES
        ('Seminar Pengembangan Web','Seminar',1,100,'2026-04-15','Hotel Merdeka','Belajar membangun aplikasi dengan PHP dan MySQL','seminar.jpg'),
        ('Konser Musik Rock','Konser',1,500,'2026-05-20','Stadion Utama','Pertunjukan live band rock terbaik','konser.jpg')
    ");
    echo "Seeded sample events.\n";
} else {
    echo "Events already exist, not seeding.\n";
}
?>