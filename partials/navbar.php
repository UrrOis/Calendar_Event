<?php
// navbar with role checks
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../config/auth.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark position-absolute w-100">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">CalendarEvent</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="events.php">Jadwal</a></li>
        <li class="nav-item"><a class="nav-link" href="artists.php">Artis</a></li>
        <li class="nav-item"><a class="nav-link" href="tickets.php">Tiket</a></li>
        <?php if (isLoggedIn() && (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN)): ?>
            <li class="nav-item"><a class="nav-link" href="admin/dashboard.php">Dashboard</a></li>
        <?php endif; ?>
        <?php if (isLoggedIn() && currentUserRole() === ROLE_ADMIN): ?>
            <li class="nav-item"><a class="nav-link" href="manage_users.php">Kelola Users</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if (isLoggedIn()): ?>
          <li class="nav-item">
            <a class="btn btn-light text-danger rounded-pill ms-3 px-3" href="logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="btn btn-light text-danger rounded-pill ms-3 px-3" href="login.php">Login</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>