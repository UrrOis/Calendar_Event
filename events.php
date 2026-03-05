<?php
include 'config/database.php';
include 'config/auth.php';

// Handle event deletion untuk operator dan admin
$deleted_msg = '';
$deleted_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (isLoggedIn() && (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN)) {
        $event_id = intval($_POST['event_id']);
        $delete_query = "DELETE FROM events WHERE id = $event_id";
        if (mysqli_query($conn, $delete_query)) {
            $deleted_msg = 'Event berhasil dihapus!';
        } else {
            $deleted_error = 'Gagal menghapus event: ' . mysqli_error($conn);
        }
    } else {
        $deleted_error = 'Anda tidak memiliki izin untuk menghapus event.';
    }
}

$search = '';
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT * FROM events WHERE title LIKE '%$search%' ORDER BY event_date ASC";
} else {
    $query = "SELECT * FROM events ORDER BY event_date ASC";
}
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Jadwal Event - CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/navbar.php'; ?>

<section class="section-light">
  <div class="container">
    <h4 class="fw-bold mb-4">Semua Event</h4>
    
    <!-- Alert Messages -->
    <?php if (!empty($deleted_msg)): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>✅ Berhasil:</strong> <?php echo htmlspecialchars($deleted_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if (!empty($deleted_error)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($deleted_error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    
    <div class="mb-4">
      <form method="GET" action="events.php">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control rounded-pill" placeholder="Search event...">
      </form>
    </div>
    <div class="row">
      <?php while($row = mysqli_fetch_assoc($result)) { ?>
        <div class="col-md-4 mb-4">
          <div class="card event-card shadow-sm border-0 position-relative">
            <img src="assets/images/<?php echo $row['image']; ?>" class="card-img-top">
            <?php if (isLoggedIn() && (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN)): ?>
              <div class="position-absolute top-0 end-0 m-2" style="display: flex; gap: 5px;">
                <a href="admin/dashboard.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">✏️ Ubah</a>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $row['id']; ?>">🗑️ Hapus</button>
              </div>
            <?php endif; ?>
            <div class="card-body">
              <small class="text-danger fw-bold"><?php echo date('d', strtotime($row['event_date'])); ?></small>
              <h6 class="fw-bold mt-2"><?php echo $row['title']; ?></h6>
              <small class="text-muted"><?php echo $row['location']; ?></small>
            </div>
          </div>
          
          <!-- Delete Confirmation Modal -->
          <?php if (isLoggedIn() && (currentUserRole() === ROLE_OPERATOR || currentUserRole() === ROLE_ADMIN)): ?>
            <div class="modal fade" id="deleteModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="deleteLabel<?php echo $row['id']; ?>" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header border-bottom-0 bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="deleteLabel<?php echo $row['id']; ?>">Hapus Event</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus event <strong><?php echo htmlspecialchars($row['title']); ?></strong>?</p>
                    <p class="text-muted small">Tindakan ini tidak dapat dibatalkan.</p>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" action="events.php" class="d-inline">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="event_id" value="<?php echo $row['id']; ?>">
                      <button type="submit" class="btn btn-danger">Hapus Event</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php } ?>
    </div>
    <div class="text-center mt-3">
      <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">Back to Home</a>
    </div>
  </div>
</section>

<?php include 'partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>