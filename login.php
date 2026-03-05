<?php
include 'config/database.php';
include 'config/auth.php';

// redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password diperlukan.';
    } else {
        $q = "SELECT id, name, password, role FROM users WHERE email = '$email' LIMIT 1";
        $res = mysqli_query($conn, $q);
        if ($user = mysqli_fetch_assoc($res)) {
            if (password_verify($password, $user['password'])) {
                // login success
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = (int)$user['role'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Password salah.';
            }
        } else {
            $error = 'Akun tidak ditemukan.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login - CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/navbar.php'; ?>

<section class="py-5">
  <div class="container" style="max-width:400px;">
    <h2 class="fw-bold mb-4 text-center">Login</h2>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="login.php">
      <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input type="email" name="email" class="form-control" id="email" placeholder="name@example.com" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
      </div>
      <button type="submit" class="btn btn-danger w-100 rounded-pill">Submit</button>
    </form>
  </div>
</section>

<?php include 'partials/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>