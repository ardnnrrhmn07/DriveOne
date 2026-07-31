<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

redirectIfAuth();
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — DriveOne</title>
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
        <i class="fas fa-cloud" style="font-size: 8rem; margin-bottom: 2rem; opacity: 0.9;"></i>
        <h1>DriveOne</h1>
        <p>Akses file Anda dari mana saja, kapan saja dengan aman dan cepat.</p>
    </div>

    <!-- Right Content (Form) -->
    <div class="auth-content">
        <div class="container-fluid" style="max-width: 450px;">
            <div class="auth-header">
                <h2>Selamat Datang Kembali</h2>
                <p>Silakan masuk ke akun Anda</p>
            </div>

            <form id="loginForm" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="mb-4">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
                </div>
                
                <div class="mb-4">
                    <label class="form-label d-flex justify-content-between">
                        <span>Password</span>
                        <a href="#" class="text-primary text-decoration-none" style="font-size: 0.9rem;">Lupa password?</a>
                    </label>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••">
                </div>
                
                <button type="submit" class="btn auth-btn" id="btnLogin">
                    <span>Masuk</span>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="text-secondary">Belum punya akun? <a href="<?php echo BASE_URL; ?>register/" class="text-primary fw-bold text-decoration-none">Daftar sekarang</a></p>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const APP = { baseUrl: '<?php echo BASE_URL; ?>' };
    
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnLogin');
        const originalText = $btn.html();
        
        $btn.html('<i class="fas fa-spinner fa-spin"></i> Memproses...').prop('disabled', true);
        
        $.ajax({
            url: APP.baseUrl + 'ajax/auth.php',
            type: 'POST',
            data: $(this).serialize() + '&action=login',
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    window.location.href = APP.baseUrl + 'dashboard/';
                } else {
                    Swal.fire('Login Gagal', res.message, 'error');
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
