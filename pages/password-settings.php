<?php
session_start();

// Redirect ke halaman login jika belum login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: ../login.php');
    exit;
}

// Load data users
$users = [];
if (file_exists('../data/users.json')) {
    $usersData = file_get_contents('../data/users.json');
    $users = json_decode($usersData, true) ?: [];
}

// Proses perubahan password
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $username = $_SESSION['username'];
    
    // Validasi
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field harus diisi!';
    } elseif (!password_verify($current_password, $users[$username]['password'])) {
        $error = 'Password saat ini salah!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Password baru tidak cocok!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password baru minimal 6 karakter!';
    } else {
        // Update password
        $users[$username]['password'] = password_hash($new_password, PASSWORD_DEFAULT);
        $users[$username]['last_updated'] = date('Y-m-d H:i:s');
        
        // Simpan ke file
        if (file_put_contents('../data/users.json', json_encode($users, JSON_PRETTY_PRINT))) {
            $message = 'Password berhasil diubah!';
        } else {
            $error = 'Gagal menyimpan perubahan.';
        }
    }
}

// Load shop settings untuk konsistensi tema
$shopSettings = [];
if (file_exists('../data/shop_settings.json')) {
    $shopData = file_get_contents('../data/shop_settings.json');
    $shopSettings = json_decode($shopData, true) ?: [];
}

// Set default values jika data kosong
if (empty($shopSettings)) {
    $shopSettings = [
        'name' => 'Warung Makan Enak',
        'tagline' => 'Rasa yang selalu dirindukan',
        'logo' => 'https://via.placeholder.com/150'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shopSettings['name']); ?> - Pengaturan Password</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css">        
    <style>
        :root {
            --primary-color: #e74c3c;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --text-color: #333;
            --light-gray: #f5f5f5;
            --border-color: #ddd;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f9f9f9;
            color: var(--text-color);
            display: flex;
            min-height: 100vh;            
        }
        
        /* Sidebar Styles */
        /* Tombol toggle sidebar */
        .sidebar-toggle-btn {
            display: none;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1000;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 10px;
            cursor: pointer;
            font-size: 1.2rem;
        }

        /* State sidebar collapsed */
        .sidebar-collapsed {            
            overflow: hidden;
        }

        .sidebar-collapsed .sidebar-title,
        .sidebar-collapsed .nav-item span {
            justify-content: center;
        }

        .sidebar-collapsed .nav-item {
            justify-content: center;
            padding: 0.75rem;
        }

        .sidebar-collapsed .nav-item i {
            margin-right: 0;
            font-size: 1.2rem;
        }
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 0;
            position: fixed;
            height: 100%;
            overflow-y: auto;
            z-index: 90;
            transition: width 0.3s ease, transform 0.3s ease;            
        }
        
        .sidebar-header {
            padding: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 1rem;
        }
        
        .sidebar-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-left: 3rem;
        }

        /* Responsive design */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                transition: width 0.3s ease, transform 0.3s ease;                
            }
            
            .sidebar.sidebar-expanded {
                transform: translateX(0);
            }
            
            .sidebar-toggle-btn {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                transition: margin-left 0.3s ease, width 0.3s ease;                
            }
        }

        @media (min-width: 1025px) {
            .sidebar-collapsed {
                transform: translateX(0);
            }
            
            .main-content.sidebar-collapsed {
                margin-left: 60px;
                width: calc(100% - 60px);
            }
        }
        .nav-item {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
        }
        
        .nav-item:hover, .nav-item.active {
            background-color: rgba(255,255,255,0.1);
        }
        
        .nav-item i {
            margin-right: 0.5rem;
            width: 20px;
            text-align: center;
        }

        /* Sticky header untuk bagian Pengaturan Password */
        .password-settings-sticky-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            margin-left: 100px;
            width: calc(100% - 250px);
            height: 100vh;
            position: relative;
            z-index: 1;
            padding-top: 0;
            transition: margin-left 0.3s ease, width 0.3s ease;            
        }
        
        .content-header {
            margin-bottom: 1.5rem;
        }
        
        .content-title {
            font-size: 1.5rem;
            color: var(--primary-color);
            text-align: center; /* Tambahkan ini untuk membuat teks di tengah */
            width: 100%; /* Pastikan lebar penuh */
        }
        
        /* Form Styles */
        .form-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.25rem;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-primary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-danger {
            background-color: var(--accent-color);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .message {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-strength {
            margin-top: 0.5rem;
            height: 5px;
            border-radius: 5px;
            background-color: #eee;
        }
        
        .strength-meter {
            height: 100%;
            border-radius: 5px;
            width: 0;
            transition: width 0.3s, background-color 0.3s;
        }
    </style>
</head>
<body>
    <button id="sidebar-toggle" class="sidebar-toggle-btn">☰</button>
    <!-- Sidebar Navigation -->
    <div class="sidebar sidebar-collapsed">
        <div class="sidebar-header">
            <div class="sidebar-title">Admin Warung</div>
        </div>
        <div class="nav-item" onclick="window.location.href='admin-kuliner.php'">
            <i>⚙️</i> Pengaturan Toko
        </div>
        <div class="nav-item" onclick="window.location.href='admin-kuliner.php#menu-management'">
            <i>🍔</i> Kelola Menu
        </div>
        <div class="nav-item" onclick="window.location.href='admin-kuliner.php#orders-management'">
            <i>📋</i> Kelola Pesanan
        </div>
        <div class="nav-item" onclick="window.location.href='admin-kuliner.php#data-management'">
            <i>💾</i> Data
        </div>
        <div class="nav-item active">
            <i>🔒</i> Pengaturan Password
        </div>
        <div class="nav-item" onclick="logout()">
            <i>🚪</i> Logout
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Password Settings Section -->
        <div id="password-settings" class="content-section active">
            <!-- Tambahkan wrapper untuk sticky header -->
            <div class="password-settings-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Pengaturan Password</h1>
                </div>
            </div>
            
            <?php if (!empty($message)): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="form-section">
                <h2 class="form-title">Ubah Password</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="current_password">Password Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">Password Baru</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                        <div class="password-strength">
                            <div class="strength-meter" id="password-strength-meter"></div>
                        </div>
                        <small>Password minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password Baru</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                        <small id="password-match-message"></small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='admin-kuliner.php'">Batal</button>
                </form>
            </div>
            
            <div class="form-section">
                <h2 class="form-title">Informasi Keamanan</h2>
                <p>Terakhir diperbarui: <strong><?php echo isset($users[$_SESSION['username']]['last_updated']) ? $users[$_SESSION['username']]['last_updated'] : 'Belum pernah diubah'; ?></strong></p>
                <p>Tips untuk password yang kuat:</p>
                <ul style="margin-left: 1.5rem; margin-top: 0.5rem;">
                    <li>Gunakan minimal 8 karakter</li>
                    <li>Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol</li>
                    <li>Hindari menggunakan informasi pribadi yang mudah ditebak</li>
                    <li>Jangan gunakan password yang sama untuk banyak akun</li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>    
    <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js"></script>    
    <script src="https://cdn.jsdelivr.net/npm/browser-image-compression@2.0.0/dist/browser-image-compression.min.js"></script>
    <script>
        // Initialize the admin page
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');

            // Function to toggle sidebar
            function toggleSidebar() {
                sidebar.classList.toggle('sidebar-collapsed');
                mainContent.classList.toggle('sidebar-collapsed');
                
                // Untuk mobile
                if (window.innerWidth <= 1024) {
                    sidebar.classList.toggle('sidebar-expanded');
                }
                
                // Simpan state sidebar di localStorage
                const isCollapsed = sidebar.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            }
            
            // Event listener untuk tombol toggle
            sidebarToggle.addEventListener('click', toggleSidebar);
            
            // Load saved state dari localStorage
            const savedState = localStorage.getItem('sidebarCollapsed');
            if (savedState === 'true') {
                sidebar.classList.add('sidebar-collapsed');
                mainContent.classList.add('sidebar-collapsed');
            }
            
            // Auto close sidebar di mobile saat memilih menu
            if (window.innerWidth <= 1024) {
                document.querySelectorAll('.nav-item').forEach(item => {
                    item.addEventListener('click', function() {
                        if (!this.classList.contains('logout')) {
                            sidebar.classList.remove('sidebar-expanded');
                        }
                    });
                });
            }
            
            // Responsive behavior
            window.addEventListener('resize', function() {
                if (window.innerWidth > 1024) {
                    sidebar.classList.remove('sidebar-expanded');
                }
            });

            // Navigation event listeners
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('click', function() {
                    if (this.onclick) return; // Skip jika sudah ada onclick handler
                    
                    // Remove active class from all items
                    document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
                    // Add active class to clicked item
                    this.classList.add('active');
                    
                    // Hide all content sections
                    document.querySelectorAll('.content-section').forEach(section => {
                        section.classList.remove('active');
                    });
                    
                    // Show the target section
                    const target = this.getAttribute('data-target');
                    if (target) {
                        document.getElementById(target).classList.add('active');
                    }
                });
            });
        });

        // Fungsi logout
        function logout() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        }
        
        // Validasi kekuatan password
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthMeter = document.getElementById('password-strength-meter');
            let strength = 0;
            
            // Jika password tidak kosong
            if (password.length > 0) {
                // Hitung kekuatan password
                if (password.length > 5) strength += 25;
                if (password.length > 8) strength += 25;
                if (/[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) strength += 25;
                
                // Update meter
                strengthMeter.style.width = strength + '%';
                
                // Update warna berdasarkan kekuatan
                if (strength < 50) {
                    strengthMeter.style.backgroundColor = '#e74c3c';
                } else if (strength < 75) {
                    strengthMeter.style.backgroundColor = '#f39c12';
                } else {
                    strengthMeter.style.backgroundColor = '#27ae60';
                }
            } else {
                strengthMeter.style.width = '0';
            }
        });
        
        // Validasi konfirmasi password
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            const messageElement = document.getElementById('password-match-message');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    messageElement.textContent = 'Password cocok!';
                    messageElement.style.color = '#27ae60';
                } else {
                    messageElement.textContent = 'Password tidak cocok!';
                    messageElement.style.color = '#e74c3c';
                }
            } else {
                messageElement.textContent = '';
            }
        });
    </script>
</body>
</html>