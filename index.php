<?php
include 'config/database.php';
include 'config/auth.php';

// handle search term
$search = '';
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT * FROM events WHERE title LIKE '%$search%' ORDER BY event_date ASC LIMIT 6";
} else {
    $query = "SELECT * FROM events ORDER BY event_date ASC LIMIT 6";
}
$result = mysqli_query($conn, $query);

// get slides for hero carousel (first 3 upcoming events)
$sliderQuery = "SELECT * FROM events ORDER BY event_date ASC LIMIT 3";
$sliderResult = mysqli_query($conn, $sliderQuery);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'partials/navbar.php'; ?>
<!-- ADMIN/OPERATOR BANNER -->
<?php if (isLoggedIn() && (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN)): ?>
  <div class="alert alert-info alert-dismissible fade show mt-5 mx-4" role="alert">
    <strong>👋 Selamat datang, <?php echo htmlspecialchars($_SESSION['name']); ?>!</strong>
    <p class="mb-0">Anda memiliki akses ke dashboard admin. <a href="admin/dashboard.php" class="btn btn-sm btn-primary ms-2">Buka Dashboard</a></p>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
<!-- HERO CAROUSEL -->
<section class="hero-carousel">
  <div id="mainCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
      <?php $first = true; while ($slide = mysqli_fetch_assoc($sliderResult)) { ?>
        <div class="carousel-item <?php echo $first ? 'active' : ''; ?>">
          <div class="carousel-image" style="background-image: url('assets/images/<?php echo $slide['image']; ?>');"></div>
          <div class="carousel-caption d-md-block text-start px-3">
            <h2 class="fw-bold"><?php echo htmlspecialchars($slide['title']); ?></h2>
            <p><?php echo htmlspecialchars($slide['description'] ?? ''); ?></p>
            <a href="event.php?id=<?php echo $slide['id']; ?>" class="btn btn-danger rounded-pill px-4 me-2">Beli Tiket</a>
            <a href="event.php?id=<?php echo $slide['id']; ?>" class="btn btn-outline-light rounded-pill px-4">Selengkapnya</a>
          </div>
        </div>
      <?php $first = false; } ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Next</span>
    </button>
  </div>
</section>

<!-- EVENT SECTION -->
<section class="section-light">
<div class="container">
  <h4 class="fw-bold mb-4">Event Akan Datang</h4>

  <div class="mb-4">
    <form method="GET" action="index.php">
      <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control rounded-pill" placeholder="Search event...">
    </form>
  </div>

  <div class="row">
  <?php while($row = mysqli_fetch_assoc($result)) { ?>
    <div class="col-md-4 mb-4">
      <a href="event.php?id=<?php echo $row['id']; ?>" class="text-decoration-none">
        <div class="card event-card shadow-sm border-0 h-100" style="cursor: pointer; transition: transform 0.3s, box-shadow 0.3s;">
          <img src="assets/images/<?php echo $row['image']; ?>" class="card-img-top">
          <div class="card-body">
            <small class="text-danger fw-bold">
              <?php echo date('d', strtotime($row['event_date'])); ?>
            </small>
            <h6 class="fw-bold mt-2"><?php echo $row['title']; ?></h6>
            <small class="text-muted"><?php echo $row['location']; ?></small>
          </div>
        </div>
      </a>
    </div>
  <?php } ?>
  </div>
  <div class="text-center mt-3">
    <a href="events.php" class="btn btn-outline-danger rounded-pill px-4">Lihat Semua Event</a>
  </div>
</div>
</section>

<!-- PARTNER -->
<section class="partner-section text-center">
  <div class="container">
    <h5 class="fw-bold mb-5">Bergabunglah dengan merek-merek ini</h5>
    <div class="row justify-content-center">

      <div class="col-6 col-md-2 partner-item">
        <img src="assets/images/spotify.png">
      </div>

      <div class="col-6 col-md-2 partner-item">
        <img src="assets/images/google.png">
      </div>

      <div class="col-6 col-md-2 partner-item">
        <img src="assets/images/youtube.png">
      </div>

      <div class="col-6 col-md-2 partner-item">
        <img src="assets/images/microsoft.png">
      </div>

      <div class="col-6 col-md-2 partner-item">
        <img src="assets/images/heineken.png">
      </div>

    </div>
  </div>
</section>

<!-- BLOG -->
<section class="blog-section bg-light">
  <div class="container">
    <h4 class="fw-bold text-center mb-4">Blog</h4>
    <div class="row">

      <div class="col-md-4 mb-4">
        <div class="card blog-card border-0 shadow-sm rounded-4">
          <img src="assets/images/concert.jpg" class="card-img-top">
          <div class="card-body">
            <h6 class="fw-bold">6 Strategies to Find Your Conference</h6>
            <p class="text-muted small">Strategi menemukan event terbaik untuk kebutuhan Anda.</p>
          </div>
        </div>
      </div>

      <div class="col-md-4 mb-4">
        <div class="card blog-card border-0 shadow-sm rounded-4">
          <img src="assets/images/concert1.jpg" class="card-img-top">
          <div class="card-body">
            <h6 class="fw-bold">How Successfully Used Paid Marketing in a Conference</h6>
            <p class="text-muted small">Cara menggunakan pemasaran berbayar untuk menyukseskan event.</p>
          </div>
        </div>
      </div>

      <div class="col-md-4 mb-4">
        <div class="card blog-card border-0 shadow-sm rounded-4">
          <img src="assets/images/tugu.jpg" class="card-img-top">
          <div class="card-body">
            <h6 class="fw-bold">Workshop Networking With Innovators</h6>
            <p class="text-muted small">Workshop networking untuk profesional di industri.</p>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include 'partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>