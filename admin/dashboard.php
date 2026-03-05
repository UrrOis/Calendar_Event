<?php
include __DIR__ . '/../config/database.php';
include __DIR__ . '/../config/auth.php';

// Only admin and operator can access
requireRole([ROLE_OPERATOR, ROLE_ADMIN]);

// Handle create/update dengan file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error_msg = '';
    $success_msg = '';
    
    // common fields
    $id = intval($_POST['event_id'] ?? 0);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $status = intval($_POST['status']);
    $capacity = intval($_POST['capacity']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $additional = mysqli_real_escape_string($conn, $_POST['additional_info']);
    
    // Validasi field penting
    if (empty($title) || empty($event_date) || empty($description) || empty($additional)) {
        $error_msg = 'Semua field (judul, tanggal, deskripsi, info tambahan) harus diisi!';
    }
    
    // Handle file upload untuk gambar
    $image = '';
    $upload_dir = __DIR__ . '/../assets/images/';
    
    // Jika ada file upload, proses file
    if (!$error_msg && isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image_file']['tmp_name'];
            $file_name = basename($_FILES['image_file']['name']);
            $file_size = $_FILES['image_file']['size'];
            
            // Validasi ukuran file (max 2MB = 2097152 bytes)
            if ($file_size > 2097152) {
                $error_msg = 'Ukuran file terlalu besar. Maksimal 2MB.';
            } else {
                // Validasi ekstensi file
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_ext)) {
                    $error_msg = 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF.';
                } else {
                    // Buat nama file unik untuk menghindari konflik
                    $unique_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
                    $file_path = $upload_dir . $unique_filename;
                    
                    // Pindahkan file ke folder assets/images/
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $image = $unique_filename;
                    } else {
                        $error_msg = 'Gagal upload gambar. Periksa permission folder assets/images/.';
                    }
                }
            }
        } else {
            $error_msg = 'Error upload file: ' . $_FILES['image_file']['error'];
        }
    } elseif (!$error_msg && !$id && empty($_POST['image'])) {
        // Untuk create event baru, gambar harus ada
        $error_msg = 'Gambar event harus di-upload!';
    } elseif (!empty($_POST['image']) && !isset($_FILES['image_file'])) {
        // Jika tidak ada file upload baru tapi ada nama file dari edit form, gunakan yang lama
        $image = mysqli_real_escape_string($conn, $_POST['image']);
    }
    
    // Proses database hanya jika tidak ada error
    if (!$error_msg) {
        if ($id) {
            // UPDATE event
            if (!empty($image)) {
                $sql = "UPDATE events SET title='$title', category='$category', status=$status, capacity=$capacity, event_date='$event_date', start_time='$start_time', end_time='$end_time', location='$location', description='$description', additional_info='$additional', image='$image' WHERE id=$id";
            } else {
                // Jika tidak ada update gambar, tetap pakai gambar lama
                $sql = "UPDATE events SET title='$title', category='$category', status=$status, capacity=$capacity, event_date='$event_date', start_time='$start_time', end_time='$end_time', location='$location', description='$description', additional_info='$additional' WHERE id=$id";
            }
            
            if (mysqli_query($conn, $sql)) {
                $_SESSION['success_msg'] = 'Event berhasil diperbarui!';
                header('Location: dashboard.php');
                exit;
            } else {
                $error_msg = 'Gagal update event: ' . mysqli_error($conn);
            }
        } else {
            // INSERT event baru
            $sql = "INSERT INTO events (title,category,status,capacity,event_date,start_time,end_time,location,description,additional_info,image) VALUES ('$title','$category',$status,$capacity,'$event_date','$start_time','$end_time','$location','$description','$additional','$image')";
            
            if (mysqli_query($conn, $sql)) {
                $_SESSION['success_msg'] = 'Event berhasil ditambahkan!';
                header('Location: dashboard.php');
                exit;
            } else {
                $error_msg = 'Gagal tambah event: ' . mysqli_error($conn);
            }
        }
    }
}

// Ambil success/error message dari session jika ada
$success_msg_session = '';
$error_msg_session = '';
if (isset($_SESSION['success_msg'])) {
    $success_msg_session = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
if (isset($_SESSION['error_msg'])) {
    $error_msg_session = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// build filter/search query
$search = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$sort = $_GET['sort'] ?? '';
$filter_date = $_GET['date'] ?? '';

$query = "SELECT * FROM events WHERE 1";
if ($search !== '') {
    $query .= " AND title LIKE '%$search%'";
}
if ($filter_date !== '') {
    $query .= " AND event_date = '$filter_date'";
}
if ($sort === 'status') {
    $query .= " ORDER BY status DESC";
} elseif ($sort === 'date') {
    $query .= " ORDER BY event_date DESC";
} else {
    $query .= " ORDER BY event_date DESC";
}

$result = mysqli_query($conn, $query);
$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = $row;
}

// if an edit id is passed from external page, locate that event
$editEvent = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    foreach ($events as $e) {
        if ($e['id'] === $editId) {
            $editEvent = $e;
            break;
        }
    }
}

// Handle delete - operator dan admin dapat menghapus events
if (isset($_GET['delete']) && (currentUserRole() === ROLE_ADMIN || currentUserRole() === ROLE_OPERATOR)) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM events WHERE id=$id");
    $_SESSION['success_msg'] = 'Event berhasil dihapus!';
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/dashboard.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <!-- SIDEBAR -->
    <nav class="sidebar bg-danger text-white">
        <div class="p-3">
            <h5 class="fw-bold mb-4">CalendarEvent</h5>
            
            <!-- User Profile Card - Menampilkan info user yang sedang login -->
            <div class="bg-light text-dark rounded-4 p-3 mb-4">
                <div class="text-center">
                    <!-- Avatar Circle dengan inisial user -->
                    <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                        <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                    </div>
                    <!-- Nama user (huruf besar) -->
                    <h6 class="fw-bold mt-2" style="color: #333;"><?php echo strtoupper($_SESSION['name']); ?></h6>
                    <!-- Role badge dengan warna sesuai role -->
                    <span class="badge" style="background-color: <?php echo currentUserRole() == 2 ? '#dc3545' : '#FFC107'; ?>">
                        <?php echo currentUserRole() == 2 ? 'ADMIN' : 'OPERATOR'; ?>
                    </span>
                </div>
            </div>
            
            <!-- Navigation Menu -->
            <ul class="nav flex-column">
                <li class="nav-item mb-2">
                    <a href="../index.php" class="nav-link text-white">
                        🏠 Home
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="dashboard.php" class="nav-link text-white active">
                        📊 Dashboard
                    </a>
                </li>
                <?php if (currentUserRole() === ROLE_ADMIN): ?>
                    <li class="nav-item mb-2">
                        <a href="manage_users.php" class="nav-link text-white">
                            👥 Kelola Users
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item mb-2">
                    <a href="../logout.php" class="nav-link text-white">
                        🔚 Logout
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="flex-grow-1">
        <div class="p-4">
            <!-- HEADER -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="fw-bold mb-1">Event Management Section</h2>
                        <p class="text-muted m-0 small">Kelola dan monitor semua event di platform Anda</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <form class="d-flex align-items-center gap-1 flex-grow-1" method="GET" action="dashboard.php" style="min-width: 0;">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control form-control-sm" placeholder="SEARCH..." style="min-width: 120px;">
                        <button type="submit" class="btn btn-danger btn-sm px-2">🔍</button>
                        <select name="sort" onchange="this.form.submit()" class="form-select form-select-sm" style="min-width: 110px;">
                            <option value="">Urutkan</option>
                            <option value="status" <?php if($sort==='status') echo 'selected'; ?>>Status</option>
                            <option value="date" <?php if($sort==='date') echo 'selected'; ?>>Tanggal</option>
                        </select>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="this.form.submit()" class="form-control form-control-sm" style="min-width: 130px;">
                    </form>
                    <button id="addEventBtn" class="btn btn-danger rounded-pill px-4 px-md-3">+ Event Baru</button>
                    <span class="badge bg-secondary"><?php echo count($events); ?> Events</span>
                </div>
            </div>

            <!-- ALERT MESSAGES untuk form event (success/error) -->
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error_msg); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_msg_session)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>✅ Berhasil:</strong> <?php echo htmlspecialchars($success_msg_session); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_msg_session)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error_msg_session); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- EVENT CARDS GRID -->
            <div class="row g-4">
                <?php foreach ($events as $evt): ?>
                    <div class="col-md-4 mb-2">
                        <div class="card event-card-dashboard border-0 rounded-4 h-100 shadow-sm" style="overflow: visible;" <?php if($evt['status']==0) echo 'style="opacity:0.6; overflow: visible;"'; ?>>
                            <!-- Event Image -->
                            <div class="event-image-wrapper" style="background-image: url('../assets/images/<?php echo htmlspecialchars($evt['image']); ?>'); height: 220px; background-size: cover; background-position: center; border-radius: 1rem 1rem 0 0; overflow: hidden;">
                            </div>
                            
                            <div class="card-body pb-2">
                                <h6 class="fw-bold card-title mb-3" style="font-size: 1rem; line-height: 1.3;"><?php echo htmlspecialchars($evt['title']); ?></h6>
                                
                                <!-- Location -->
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span style="font-size: 0.85rem;">📍</span>
                                    <small class="text-muted"><?php echo htmlspecialchars($evt['location']); ?></small>
                                </div>
                                
                                <!-- Date -->
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span style="font-size: 0.85rem;">📅</span>
                                    <small class="text-muted"><?php echo date('d M Y', strtotime($evt['event_date'])); ?></small>
                                </div>
                                
                                <!-- Time -->
                                <?php if (!empty($evt['start_time']) && !empty($evt['end_time'])): ?>
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span style="font-size: 0.85rem;">🕐</span>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($evt['start_time'])); ?> - <?php echo date('H:i', strtotime($evt['end_time'])); ?> WIB</small>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Action Buttons -->
                            <div class="card-footer bg-white border-0 pt-2 pb-3 px-3">
                                <!-- Row 1: Lihat Button -->
                                <div class="mb-2">
                                    <a href="../event.php?id=<?php echo $evt['id']; ?>" class="btn btn-sm btn-outline-danger w-100 fw-bold rounded-pill" style="border-width: 2px; font-size: 0.85rem; white-space: nowrap;">
                                        👁 Lihat
                                    </a>
                                </div>
                                
                                <!-- Row 2: Edit Button -->
                                <div class="mb-2">
                                    <button type="button" 
                                            class="btn btn-sm btn-danger w-100 fw-bold rounded-pill edit-btn" 
                                            style="font-size: 0.85rem; white-space: nowrap;"
                                            data-id="<?php echo $evt['id']; ?>" 
                                            data-title="<?php echo htmlspecialchars($evt['title']); ?>" 
                                            data-category="<?php echo htmlspecialchars($evt['category']); ?>" 
                                            data-status="<?php echo $evt['status']; ?>" 
                                            data-capacity="<?php echo $evt['capacity']; ?>" 
                                            data-event_date="<?php echo $evt['event_date']; ?>" 
                                            data-start_time="<?php echo $evt['start_time']; ?>" 
                                            data-end_time="<?php echo $evt['end_time']; ?>" 
                                            data-location="<?php echo htmlspecialchars($evt['location']); ?>" 
                                            data-description="<?php echo htmlspecialchars($evt['description']); ?>" 
                                            data-additional="<?php echo htmlspecialchars($evt['additional_info']); ?>" 
                                            data-image="<?php echo htmlspecialchars($evt['image']); ?>">
                                        ✏️ Edit
                                    </button>
                                </div>
                                
                                <!-- Row 3: Hapus Button -->
                                <?php if (currentUserRole() === ROLE_ADMIN || currentUserRole() === ROLE_OPERATOR): ?>
                                <a href="dashboard.php?delete=<?php echo $evt['id']; ?>" class="btn btn-sm btn-outline-danger w-100 fw-bold rounded-pill" style="border-width: 2px; font-size: 0.85rem; white-space: nowrap;" onclick="return confirm('Hapus event ini?');">
                                    🗑️ Hapus
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($events)): ?>
                <div class="text-center py-5">
                    <p class="text-muted">Belum ada event. <a href="#" id="addEventLink">Buat event baru</a></p>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>



            <!-- MODAL: ADD / EDIT EVENT -->
            <div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
              <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content event-modal">
                  <div class="modal-header border-0">
                    <h5 class="modal-title" id="eventModalLabel">Tambah Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    <!-- Form dengan enctype multipart/form-data untuk upload file gambar -->
                    <form id="eventForm" method="POST" action="dashboard.php" enctype="multipart/form-data">
                      <input type="hidden" name="event_id" id="event_id">
                      <div class="section-header mb-3">📋 Informasi Dasar Event</div>
                      <div class="row gx-3">
                        <div class="col-md-6 mb-3">
                          <label class="form-label">Judul Event*</label>
                          <input type="text" name="title" id="title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                          <label class="form-label">Kategori Event*</label>
                          <select name="category" id="category" class="form-select">
                            <option value="">Pilih kategori</option>
                            <option>Seminar</option>
                            <option>Workshop</option>
                            <option>Konser</option>
                          </select>
                        </div>
                        <div class="col-md-6 mb-3">
                          <label class="form-label">Status Event*</label>
                          <select name="status" id="status" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                          </select>
                        </div>
                        <div class="col-md-6 mb-3">
                          <label class="form-label">Kapasitas Peserta*</label>
                          <input type="number" name="capacity" id="capacity" class="form-control" min="0">
                        </div>
                        <div class="col-md-12 mb-3">
                          <label class="form-label">Lokasi Event*</label>
                          <div class="input-group">
                            <span class="input-group-text">📍</span>
                            <input type="text" name="location" id="location" class="form-control" placeholder="Contoh: Hotel Shangri-La Surabaya" required>
                          </div>
                        </div>
                        <div class="col-md-4 mb-3">
                          <label class="form-label">Tanggal Event*</label>
                          <div class="input-group">
                            <span class="input-group-text">📅</span>
                            <input type="date" name="event_date" id="event_date" class="form-control" required>
                          </div>
                        </div>
                        <div class="col-md-4 mb-3">
                          <label class="form-label">Waktu Mulai*</label>
                          <div class="input-group">
                            <span class="input-group-text">⏰</span>
                            <input type="time" name="start_time" id="start_time" class="form-control">
                          </div>
                        </div>
                        <div class="col-md-4 mb-3">
                          <label class="form-label">Waktu Selesai*</label>
                          <div class="input-group">
                            <span class="input-group-text">⏰</span>
                            <input type="time" name="end_time" id="end_time" class="form-control">
                          </div>
                        </div>
                      </div>
                      <div class="section-header mt-4 mb-3">📄 Detail Event</div>
                      <div class="mb-3">
                        <label class="form-label">Deskripsi Event*</label>
                        <textarea name="description" id="description" class="form-control" rows="4" required></textarea>
                      </div>
                      <div class="mb-3">
                        <label class="form-label">Info tambahan*</label>
                        <textarea name="additional_info" id="additional_info" class="form-control" rows="2" required></textarea>
                      </div>
                      <!-- Section upload gambar dengan preview dan file input -->
                      <div class="section-header mt-4 mb-3">📷 Upload Gambar Event</div>
                      <div class="mb-3">
                        <div class="text-center mb-3">
                          <!-- Preview gambar yang akan di-upload atau gambar existing -->
                          <img id="imagePreview" src="https://via.placeholder.com/300x200" alt="preview" class="img-fluid rounded" style="max-width: 300px; height: auto;">
                        </div>
                        <label class="form-label fw-bold">📂 Upload Gambar (JPG, PNG, GIF)*</label>
                        <!-- Input file untuk upload gambar baru -->
                        <input type="file" name="image_file" id="image_file" class="form-control" accept="image/*">
                        <!-- Hidden input untuk menyimpan nama file gambar yang sudah ada (saat edit) -->
                        <input type="hidden" name="image" id="image">
                        <small class="text-muted d-block mt-2">Ukuran max: 2MB. Format: JPG, PNG, GIF</small>
                      </div>
                    </form>
                  </div>
                  <div class="modal-footer border-0">
                    <button type="button" class="btn btn-cancel-red" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" form="eventForm" class="btn btn-gradient-red">SIMPAN</button>
                  </div>
                </div>
              </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
            <script>
              // Handle file input preview gambar saat user memilih file
              document.getElementById('image_file').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                  const reader = new FileReader();
                  reader.onload = function(event) {
                    // Update preview image dengan file yang dipilih
                    document.getElementById('imagePreview').src = event.target.result;
                  };
                  reader.readAsDataURL(file);
                }
              });

              function resetForm() {
                document.getElementById('eventForm').reset();
                document.getElementById('event_id').value = '';
                // Reset preview ke placeholder saat reset form
                document.getElementById('imagePreview').src = 'https://via.placeholder.com/300x200';
              }

              document.getElementById('addEventBtn').addEventListener('click', function() {
                resetForm();
                document.getElementById('eventModalLabel').textContent = 'Tambah Event';
                var modal = new bootstrap.Modal(document.getElementById('eventModal'));
                modal.show();
              });

              document.getElementById('addEventLink')?.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('addEventBtn').click();
              });

              document.querySelectorAll('.edit-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                  resetForm();
                  document.getElementById('eventModalLabel').textContent = 'Ubah Event';
                  document.getElementById('event_id').value = this.dataset.id;
                  document.getElementById('title').value = this.dataset.title;
                  document.getElementById('category').value = this.dataset.category;
                  document.getElementById('status').value = this.dataset.status;
                  document.getElementById('capacity').value = this.dataset.capacity;
                  document.getElementById('location').value = this.dataset.location;
                  document.getElementById('event_date').value = this.dataset.event_date;
                  document.getElementById('start_time').value = this.dataset.start_time;
                  document.getElementById('end_time').value = this.dataset.end_time;
                  document.getElementById('description').value = this.dataset.description;
                  document.getElementById('additional_info').value = this.dataset.additional;
                  document.getElementById('image').value = this.dataset.image;
                  // Update preview dengan gambar yang sudah ada saat edit event
                  if (this.dataset.image) {
                    document.getElementById('imagePreview').src = '../assets/images/' + this.dataset.image;
                  }
                  var modal = new bootstrap.Modal(document.getElementById('eventModal'));
                  modal.show();
                });
              });
            </script>
<?php if (
    isset($editEvent) && $editEvent !== null
): ?>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    resetForm();
    document.getElementById('eventModalLabel').textContent = 'Ubah Event';
    var data = <?php echo json_encode($editEvent); ?>;
    document.getElementById('event_id').value = data.id;
    document.getElementById('title').value = data.title;
    document.getElementById('category').value = data.category;
    document.getElementById('status').value = data.status;
    document.getElementById('capacity').value = data.capacity;
    document.getElementById('location').value = data.location;
    document.getElementById('event_date').value = data.event_date;
    document.getElementById('start_time').value = data.start_time;
    document.getElementById('end_time').value = data.end_time;
    document.getElementById('description').value = data.description;
    document.getElementById('additional_info').value = data.additional_info;
    document.getElementById('image').value = data.image;
    // Update preview dengan gambar existing saat page load untuk edit event
    if (data.image) {
      document.getElementById('imagePreview').src = '../assets/images/' + data.image;
    }
    var modal = new bootstrap.Modal(document.getElementById('eventModal'));
    modal.show();
  });
</script>
<?php endif; ?>
</body>
</html>