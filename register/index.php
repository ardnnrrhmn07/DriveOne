<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

redirectIfAuth();
$pageTitle = 'Register';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — DriveOne</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <!-- Left Sidebar (Illustration) -->
    <div class="auth-sidebar d-none d-lg-flex">
        <i class="fas fa-rocket" style="font-size: 8rem; margin-bottom: 2rem; opacity: 0.9;"></i>
        <h1>Bergabung dengan DriveOne</h1>
        <p>Dapatkan ruang penyimpanan 15 GB gratis untuk semua file Anda.</p>
    </div>

    <!-- Right Content (Form) -->
    <div class="auth-content">
        <div class="container-fluid" style="max-width: 450px;">
            <div class="auth-header">
                <h2>Buat Akun Baru</h2>
                <p>Isi data di bawah untuk mendaftar</p>
            </div>

            <form id="registerForm" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required placeholder="John Doe">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required placeholder="Minimal 6 karakter">
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="password_confirm" id="password_confirm" class="form-control" required placeholder="Ulangi password">
                </div>
                
                <button type="submit" class="btn auth-btn" id="btnRegister">
                    <span>Daftar Sekarang</span>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="text-secondary">Sudah punya akun? <a href="<?php echo BASE_URL; ?>login/" class="text-primary fw-bold text-decoration-none">Masuk di sini</a></p>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const APP = { baseUrl: '<?php echo BASE_URL; ?>' };
    
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();
        
        // Basic validation
        const pass = $('#password').val();
        const conf = $('#password_confirm').val();
        
        if (pass.length < 6) {
            Swal.fire('Warning', 'Password minimal 6 karakter', 'warning');
            return;
        }
        
        if (pass !== conf) {
            Swal.fire('Warning', 'Konfirmasi password tidak cocok', 'warning');
            return;
        }
        
        const $btn = $('#btnRegister');
        const originalText = $btn.html();
        
        $btn.html('<i class="fas fa-spinner fa-spin"></i> Memproses...').prop('disabled', true);
        
        $.ajax({
            url: APP.baseUrl + 'ajax/auth.php',
            type: 'POST',
            data: $(this).serialize() + '&action=register',
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: res.message,
                        icon: 'success',
                        confirmButtonText: 'Lanjut Login'
                    }).then(() => {
                        window.location.href = APP.baseUrl + 'login/';
                    });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                    $btn.html(originalText).prop('disabled', false);
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
                $btn.html(originalText).prop('disabled', false);
            }
        });
    });
</script>

</body>
</html>
