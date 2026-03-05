<?php
// Include database dan authentication dari direktori parent (../config/)
// Menggunakan __DIR__ untuk path absolut mencegah absolute path issues
include __DIR__ . '/../config/database.php';
include __DIR__ . '/../config/auth.php';
requireRole(ROLE_ADMIN);

$message = '';
$error = '';

// Handle create user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = $_POST['password'];
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
        $role = intval($_POST['role']);
        $status = intval($_POST['status'] ?? 1);
        
        if ($name === '' || $email === '' || $password === '') {
            $error = 'Semua field diperlukan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = "INSERT INTO users (name, email, password, phone, role, status) VALUES ('$name', '$email', '$hash', '$phone', $role, $status)";
            if (mysqli_query($conn, $ins)) {
                $message = 'User berhasil dibuat.';
            } else {
                $error = 'Email sudah terdaftar atau kesalahan lainnya.';
            }
        }
    } elseif ($_POST['action'] === 'update') {
        $uid = intval($_POST['user_id']);
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = intval($_POST['role']);
        $status = intval($_POST['status'] ?? 1);
        
        if ($uid != $_SESSION['user_id']) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = "UPDATE users SET name='$name', email='$email', phone='$phone', password='$hash', role=$role, status=$status WHERE id=$uid";
            } else {
                $upd = "UPDATE users SET name='$name', email='$email', phone='$phone', role=$role, status=$status WHERE id=$uid";
            }
            if (mysqli_query($conn, $upd)) {
                $message = 'User berhasil diperbarui.';
            } else {
                $error = 'Kesalahan saat update: ' . mysqli_error($conn);
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $uid = intval($_POST['user_id']);
        if ($uid != $_SESSION['user_id']) {
            mysqli_query($conn, "DELETE FROM users WHERE id=$uid");
            $message = 'User berhasil dihapus.';
        }
    }
}

$userRes = mysqli_query($conn, "SELECT id, name, email, phone, role, status FROM users ORDER BY id ASC");
$users = [];
while ($u = mysqli_fetch_assoc($userRes)) {
    $users[] = $u;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kelola Users - CalendarEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Link CSS dari folder css di direktori parent (../css/) -->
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
                    <!-- Link ke home page di direktori parent -->
                    <a href="../index.php" class="nav-link text-white">
                        🏠 Home
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="dashboard.php" class="nav-link text-white">
                        📊 Dashboard
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="manage_users.php" class="nav-link text-white active">
                        👥 Kelola Users
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <!-- Link logout ke direktori parent -->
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">User Management Section</h2>
                    <p class="text-muted">Kelola dan monitor semua pengguna di platform Anda</p>
                </div>
                <div>
                    <button class="btn btn-danger rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createUserModal">+ Add User</button>
                    <span class="badge bg-secondary ms-2"><?php echo count($users); ?> Users</span>
                </div>
            </div>

            <!-- MESSAGES -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- USERS TABLE -->
            <div class="card shadow-sm border-0 rounded-4">
                <table class="table table-hover mb-0">
                    <thead class="table-danger">
                        <tr>
                            <th style="width: 10%">#</th>
                            <th style="width: 30%">Nama</th>
                            <th style="width: 35%">Email</th>
                            <th style="width: 15%">Role</th>
                            <th style="width: 10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                                    <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-warning text-dark">Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $u['role'] == 2 ? '#dc3545' : ($u['role'] == 1 ? '#FFC107' : '#6c757d'); ?>">
                                        <?php echo $u['role'] == 2 ? 'Admin' : ($u['role'] == 1 ? 'Operator' : 'User'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <!-- Wrapper div untuk tombol dengan spacing rapi -->
                                        <div class="d-flex gap-2 flex-wrap">
                                            <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['name']); ?>', '<?php echo htmlspecialchars($u['email']); ?>', <?php echo $u['role']; ?>)">
                                                ✏️ Edit
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">🗑️ Hapus</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (empty($users)): ?>
                    <div class="text-center py-5">
                        <p class="text-muted">Belum ada user.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>
<!-- CREATE USER MODAL -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-bottom-0 bg-danger text-white rounded-top">
                <h5 class="modal-title fw-bold" id="createUserLabel">Tambah User Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="manage_users.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <!-- Avatar Upload -->
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block mb-3">
                            <img id="avatarPreview" src="https://via.placeholder.com/150" alt="avatar" class="rounded-circle border-3" style="width:150px; height:150px; object-fit:cover; border: 3px solid #dc3545;">
                        </div>
                        <div>
                            <input type="file" id="avatarFile" name="avatar" class="form-control d-none" accept="image/*">
                            <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('avatarFile').click()">
                                📤 UPLOAD AVATAR
                            </button>
                            <small class="d-block text-muted mt-2">Format: JPG, PNG, GIF (Max 2MB)</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger">ID JBS *</label>
                            <input type="text" name="id_jbs" class="form-control" placeholder="otomatis" readonly style="background-color: #f5f5f5;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger">NAMA LENGKAP *</label>
                            <input type="text" name="name" class="form-control" placeholder="Nama lengkap" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">EMAIL *</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">NOMOR TELEPON</label>
                        <div class="input-group">
                            <span class="input-group-text">+62</span>
                            <input type="tel" name="phone" class="form-control" placeholder="812345678">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">ID JBS (ROLE) *</label>
                        <select name="role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="0">User</option>
                            <option value="1">Operator</option>
                            <option value="2">Admin</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">PASSWORD *</label>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">STATUS AKUN *</label>
                        <div>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="status" id="statusAktif" value="1" checked>
                                <label class="btn btn-outline-danger fw-bold" for="statusAktif">AKTIF</label>
                                
                                <input type="radio" class="btn-check" name="status" id="statusTidakAktif" value="0">
                                <label class="btn btn-outline-secondary fw-bold" for="statusTidakAktif">TIDAK AKTIF</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" class="btn btn-danger">TAMBAH USER</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-bottom-0 bg-warning text-dark rounded-top">
                <h5 class="modal-title fw-bold" id="editUserLabel">Ubah User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="manage_users.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="user_id" id="editUserId">
                    
                    <!-- Avatar Upload -->
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block mb-3">
                            <img id="editAvatarPreview" src="https://via.placeholder.com/150" alt="avatar" class="rounded-circle border-3" style="width:150px; height:150px; object-fit:cover; border: 3px solid #ffc107;">
                        </div>
                        <div>
                            <input type="file" id="editAvatarFile" name="avatar" class="form-control d-none" accept="image/*">
                            <button type="button" class="btn btn-warning btn-sm" onclick="document.getElementById('editAvatarFile').click()">
                                📤 UPLOAD AVATAR
                            </button>
                            <small class="d-block text-muted mt-2">Format: JPG, PNG, GIF (Max 2MB)</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger">ID JBS *</label>
                            <input type="text" id="editIdJbs" class="form-control" readonly style="background-color: #f5f5f5;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger">NAMA LENGKAP *</label>
                            <input type="text" id="editUserName" name="name" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">EMAIL *</label>
                        <input type="email" id="editUserEmail" name="email" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">NOMOR TELEPON</label>
                        <div class="input-group">
                            <span class="input-group-text">+62</span>
                            <input type="tel" id="editUserPhone" name="phone" class="form-control" placeholder="812345678">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">ID JBS (ROLE) *</label>
                        <select name="role" id="editUserRole" class="form-select" required>
                            <option value="0">User</option>
                            <option value="1">Operator</option>
                            <option value="2">Admin</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">PASSWORD (Kosongkan jika tidak ingin ubah)</label>
                        <input type="password" name="password" id="editUserPassword" class="form-control" placeholder="Password baru (opsional)">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">STATUS AKUN *</label>
                        <div>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="status" id="editStatusAktif" value="1" checked>
                                <label class="btn btn-outline-danger fw-bold" for="editStatusAktif">AKTIF</label>
                                
                                <input type="radio" class="btn-check" name="status" id="editStatusTidakAktif" value="0">
                                <label class="btn btn-outline-secondary fw-bold" for="editStatusTidakAktif">TIDAK AKTIF</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" class="btn btn-warning">SIMPAN PERUBAHAN</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Avatar preview for create form
if (document.getElementById('avatarFile')) {
    document.getElementById('avatarFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('avatarPreview').src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
}

// Avatar preview for edit form
if (document.getElementById('editAvatarFile')) {
    document.getElementById('editAvatarFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('editAvatarPreview').src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
}

var usersData = [];

function editUser(id, name, email, role, phone, status) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editIdJbs').value = id;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserEmail').value = email;
    document.getElementById('editUserPhone').value = phone || '';
    document.getElementById('editUserRole').value = role;
    document.querySelector('input[name="status"][value="' + (status || 1) + '"]').checked = true;
    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}
</script>
</body>
</html>

