<?php
include 'config/database.php';
include 'config/auth.php';

if (!isset($_GET['id'])) {
    header('Location: events.php');
    exit;
}

$id = intval($_GET['id']);
$query = "SELECT * FROM events WHERE id = $id";
$result = mysqli_query($conn, $query);
$event = mysqli_fetch_assoc($result);
if (!$event) {
    header('Location: events.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($event['title']); ?> - CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/navbar.php'; ?>

<?php
// compute prev/next event ids for simple navigation
$prevId = null; $nextId = null;
$prevRes = mysqli_query($conn, "SELECT id FROM events WHERE id < $id ORDER BY id DESC LIMIT 1");
if ($rowp = mysqli_fetch_assoc($prevRes)) { $prevId = $rowp['id']; }
$nextRes = mysqli_query($conn, "SELECT id FROM events WHERE id > $id ORDER BY id ASC LIMIT 1");
if ($rown = mysqli_fetch_assoc($nextRes)) { $nextId = $rown['id']; }
?>

<section class="event-hero position-relative text-white" style="background:url('assets/images/<?php echo $event['image']; ?>') center/cover no-repeat; height:60vh;">
  <a href="events.php" class="btn btn-outline-light position-absolute top-0 end-0 m-3">List Event</a>
  <?php if ($prevId): ?>
    <a href="event.php?id=<?php echo $prevId; ?>" class="position-absolute top-50 start-0 translate-middle-y btn btn-sm btn-light opacity-75"><</a>
  <?php endif; ?>
  <?php if ($nextId): ?>
    <a href="event.php?id=<?php echo $nextId; ?>" class="position-absolute top-50 end-0 translate-middle-y btn btn-sm btn-light opacity-75">></a>
  <?php endif; ?>
</section>

<section class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold"><?php echo htmlspecialchars($event['title']); ?></h2>
      <div>
        <?php if (isLoggedIn()): ?>
          <?php if (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN): ?>
            <a href="admin/dashboard.php?edit=<?php echo $event['id']; ?>" class="btn btn-warning btn-sm">Ubah Event</a>
          <?php else: ?>
            <a href="#" class="btn btn-danger btn-sm">Gabung Event</a>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="row mb-4">
      <div class="col-md-4">
        <div class="p-3 bg-light rounded">
          <strong>Tanggal</strong><br>
          <?php echo date('d M Y', strtotime($event['event_date'])); ?>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 bg-light rounded">
          <strong>Waktu</strong><br>
          <?php echo isset($event['start_time']) ? date('H:i', strtotime($event['start_time'])) : '-'; ?> - <?php echo isset($event['end_time']) ? date('H:i', strtotime($event['end_time'])) : '-'; ?>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 bg-light rounded">
          <strong>Lokasi</strong><br>
          <?php echo htmlspecialchars($event['location']); ?>
        </div>
      </div>
    </div>

    <h5>Tentang Event</h5>
    <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>

    <?php if (!empty($event['additional_info'])): ?>
      <h6>Info Lainnya</h6>
      <ul>
        <?php foreach (explode("\n", $event['additional_info']) as $info): ?>
          <li><?php echo htmlspecialchars($info); ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

  </div>
</section>

<?php include 'partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>