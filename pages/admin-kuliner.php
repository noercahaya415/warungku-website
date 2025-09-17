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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password_form'])) {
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
        'logo' => '../images/logo3.png'
    ];
} else {
    // Jika logo masih menggunakan placeholder online, ganti dengan default lokal
    if (isset($shopSettings['logo']) && strpos($shopSettings['logo'], 'via.placeholder.com') !== false) {
        $shopSettings['logo'] = '../images/logo3.png';
    }
}

// Pastikan tidak ada output sebelum ini
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Admin - Warung Kuliner</title>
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
            z-index: 1100;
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
            z-index: 1000 !important;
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
                z-index: 1000;
            }
            
            .filter-expanded {
                max-height: 500px;
                opacity: 1;
            }

            .sidebar-toggle-btn {
                display: block;
            }

            /* Perbaikan untuk backup tabs dan list */
            .backup-tabs {
                display: flex;
                border-bottom: 1px solid var(--border-color);
                margin-bottom: 0.5rem; /* Mengurangi margin bawah */
            }

            .backup-list {
                max-height: 400px;
                overflow-y: auto;
                border: 1px solid var(--border-color);
                border-radius: 4px;
                padding: 0.5rem; /* Mengurangi padding */
                margin: 0 auto;
                max-width: 100%;
                display: none;
                margin-top: 0; /* Menghapus margin atas */
            }

            /* Perbaikan untuk form-section di data management */
            #data-management .form-section {
                padding: 0.8rem; /* Mengurangi padding */
                margin-bottom: 1rem; /* Mengurangi margin bawah */
            }

            /* Perbaikan untuk backup item */
            .backup-item {
                display: flex;
                align-items: center;
                padding: 0.5rem; /* Mengurangi padding */
                border-bottom: 1px solid var(--border-color);
                gap: 0.5rem; /* Mengurangi gap */
            }

            /* Ketika sidebar terbuka, posisikan tombol di sebelah kanan sidebar */
            .sidebar.sidebar-expanded ~ .sidebar-toggle-btn {
                left: calc(250px + 10px); /* Sesuaikan dengan lebar sidebar */
                transition: left 0.3s ease;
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
                margin-left: 150px;
                width: calc(100% - 60px);
            }

            /* Perbaikan untuk backup tabs dan list */
            .backup-tabs {
                display: flex;
                border-bottom: 1px solid var(--border-color);
                margin-bottom: 0.5rem; /* Mengurangi margin bawah */
            }

            .backup-list {
                max-height: 400px;
                overflow-y: auto;
                border: 1px solid var(--border-color);
                border-radius: 4px;
                padding: 0.5rem; /* Mengurangi padding */
                margin: 0 auto;
                max-width: 100%;
                display: none;
                margin-top: 0; /* Menghapus margin atas */
            }

            /* Perbaikan untuk form-section di data management */
            #data-management .form-section {
                padding: 0.8rem; /* Mengurangi padding */
                margin-bottom: 1rem; /* Mengurangi margin bawah */
            }

            /* Perbaikan untuk backup item */
            .backup-item {
                display: flex;
                align-items: center;
                padding: 0.5rem; /* Mengurangi padding */
                border-bottom: 1px solid var(--border-color);
                gap: 0.5rem; /* Mengurangi gap */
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

        /* Sticky header untuk bagian Pengaturan Toko */
        .shop-settings-sticky-header {
            position: sticky;
            top: 0;
            z-index: 900;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;
        }

        /* Pastikan konten form tidak tertutup oleh sticky header */
        #shop-settings .form-section {
            margin-top: 10px;
            padding-top: 10px;
        }

        /* Tambahkan style untuk cropper */
        .cropper-container {
            max-width: 100%;
            margin-bottom: 1rem;
        }

        .cropper-preview {
            width: 100%;
            height: 300px;
            overflow: hidden;
            margin-bottom: 1rem;
            display: none;
        }

        .cropper-actions {
            display: none;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .image-quality-slider {
            width: 100%;
            margin: 1rem 0;
        }

        .quality-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        /* Style tambahan untuk preview cropper */
        .cropper-preview-container {
            width: 100%;
            max-height: 300px;
            margin-bottom: 1rem;
            display: none;
            overflow: hidden;
        }
        
        .cropper-preview-container img {
            max-width: 100%;
            max-height: 300px;
        }

        /* Style untuk modal kamera */
        #camera-modal .popup-content {
            max-width: 500px;
        }

        #camera-video {
            background-color: #000;
            border-radius: 8px;
        }

        #camera-preview-img {
            max-height: 300px;
            border: 2px solid #ddd;
        }

        /* Tombol aksi kamera */
        #capture-btn {
            font-size: 1.2rem;
            padding: 10px 20px;
        }

        /* Perbaikan untuk preview di card menu */
        .menu-item img {
            width: auto;
            height: 160px;
            object-fit: cover;
            object-position: center;
        }

        .image-quality-container {
            margin: 1rem 0;
            width: 100%;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            margin-left: 100px;
            width: 100%;
            height: 100vh;
            position: relative;
            z-index: 1;
            padding-top: 0;
            transition: margin-left 0.3s ease, width 0.3s ease;            
        }
        
        .content-header {
            margin-bottom: 1.5rem;
            width: 100%;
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

        #map {
            height: 50px;
            width: 20%;
            margin: 20px auto;
            border-radius: 10px;
            overflow: hidden;
            max-width: 600px;
        }
        button {
            background: #4caf50;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #45a049;
        }
        
        /* Menu Management */
        .category-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 1rem;
        }
        
        .category-tab {
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }
        
        .category-tab.active {
            border-bottom-color: var(--secondary-color);
            color: var(--secondary-color);
            font-weight: 500;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .menu-item {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .menu-image-container {
            width: 100%;
            height: 200px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f5f5f5;
        }
        .menu-image {
            width: auto;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }
        
        .menu-details {
            padding: 1rem;
        }
        
        .menu-name {
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .menu-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            height: 40px;
            overflow: hidden;
        }
        
        .menu-price {
            font-weight: bold;
            color: var(--accent-color);
            margin-bottom: 1rem;
        }
        
        .menu-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .add-menu-btn {
            margin-bottom: 1.5rem;
        }

        .toggle-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .toggle-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        /* Untuk layar kecil, atur ulang posisi sticky */
        @media (max-width: 768px) {
            .menu-management-sticky-header {
                position: sticky;
                top: 0;
                z-index: 900;
            }
            
            .menu-list-container {
                padding-top: 70px;
            }

            #backup-buttons-container {
                max-height: 0;
                opacity: 0;
                display: grid;
                transition: max-height 0.3s ease, opacity 0.3s ease;
                overflow: hidden;
            }
            
            #backup-buttons-container.filter-expanded {
                max-height: 500px;
                opacity: 1;
            }

            .backup-tab {
                flex-shrink: 0;
                white-space: nowrap;
                min-width: max-content;
                padding: 0.5rem 0.8rem;
                font-size: 0.9rem;
            }

            .backup-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .backup-tabs::-webkit-scrollbar {
                display: none;
                margin-bottom: 0.3rem;
            }

            .backup-list {
                max-height: 400px;
                overflow-y: auto;
                border: 1px solid var(--border-color);
                border-radius: 4px;
                padding: 0.5rem;
                margin: 0 auto;
                max-width: 100%;
                display: none; /* Default disembunyikan */
                margin-top: 0.2;
            }

            .backup-item {
                flex-direction: row;
                align-items: center;
                gap: 0.8rem;
                padding: 0.4rem;
            }

            .backup-info {
                width: auto;
                flex: 1;
            }

            .backup-filename {
                font-size: 0.9rem;
                margin-bottom: 0.2rem;
            }

            .backup-details {
                font-size: 0.75rem;
            }

            .backup-item input[type="checkbox"] {
                margin-right: 0.8rem;
                margin-bottom: 0;
                width: 18px;
                height: 18px;
            }
            /* Perbaikan untuk form-section di data management */
            #data-management .form-section {
                padding: 0.8rem; /* Mengurangi padding */
                margin-bottom: 1rem; /* Mengurangi margin bawah */
            }

            #data-management.content-section {
                padding: 0.5rem;
                margin: 0;
                width: 100%;
                overflow-x: hidden;
            }

            .data-management-sticky-header {
                position: sticky;
                top: 0;
                z-index: 800;
                background: white;
                padding: 0.8rem;
                margin: -0.5rem -0.5rem 0.5rem -0.5rem;
            }
            
            .filter-toggle-btn[onclick*="toggleBackupButtons"] {
                display: block;
                width: 100%;
                margin-bottom: 10px;
            }

            .backup-buttons-container .btn {
                padding: 0.3rem 0.5rem;
                font-size: 0.8rem;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 1rem;
            }
            
            .menu-item {
                margin-bottom: 1rem;
            }

            .menu-details {
                padding: 0.8rem;
            }
            
            .menu-actions {
                display: flex;
                flex-wrap: nowrap; /* Mengubah dari wrap ke nowrap */
                gap: 8px;
                align-items: center;
                margin-bottom: 0.5rem;
                width: 100%;
                justify-content: space-between; /* Tombol akan menyebar */
            }
            
            .menu-actions .btn {
                width: 100%;
                max-width: 300px;
                margin: 0 auto;
            }
            
            .toggle-container {
                display: flex;
                align-items: center;
                gap: 0.3rem; /* Mengurangi gap */
                margin-left: 0; /* Menghapus margin kiri */
                justify-content: flex-end; /* Rata kanan */
                width: auto; /* Lebar otomatis */
                margin-top: 0; /* Menghapus margin atas */
                padding-top: 0; /* Menghapus padding atas */
                border-top: none; /* Menghapus border atas */
            }
            
            toggle-label {
                font-size: 11px; /* Sedikit lebih kecil */
                margin-right: 3px; /* Mengurangi margin */
                color: #666;
                white-space: nowrap; /* Mencegah wrap */
            }
            
            .toggle-switch {
                width: 35px; /* Lebar lebih kecil */
                height: 18px; /* Tinggi lebih kecil */
                margin-left: 5px; /* Mengurangi margin */
            }

            .toggle-slider:before {
                height: 12px;
                width: 12px;
            }

            input:checked + .toggle-slider:before {
                transform: translateX(17px); /* Sesuaikan dengan lebar baru */
            }
            
            .menu-name {
                font-size: 1rem;
            }
            
            .menu-description {
                font-size: 0.8rem;
                height: auto;
                margin-bottom: 0.5rem;
            }
            
            .menu-price {
                font-size: 0.9rem;
                margin-bottom: 0.8rem;
            }

            .menu-image-container {
                height: 160px;
            }
            
            .payment-button-container {
                padding: 0.8rem;
                margin: 0 -0.5rem;
                justify-content: center; /* Tombol di tengah di mobile */
                padding: 1rem 0.5rem;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }
            
            .payment-button-container .btn {
                width: 100%;
                max-width: 300px;
                margin: 0 auto;
            }
        }
        
        /* Orders Management */
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .orders-table th, .orders-table td {
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .orders-table th {
            position: sticky;
            top: 0;
            background-color: var(--light-gray);
            font-weight: 500;
            z-index: 1001;
        }
        
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .status-new {
            background-color: #3498db;
            color: black;
            display: inline-block;
        }
        
        .status-processing {
            background-color: #f39c12;
            color: black;
            display: inline-block;
        }
        
        .status-delivering {
            background-color: #9b59b6;
            color: black;
            display: inline-block;
        }
        
        .status-completed {
            background-color: #27ae60;
            color: black;
            display: inline-block;
        }
        
        .status-cancelled {
            background-color: #e74c3c;
            color: black;
            display: inline-block;
        }
        
        /* Hidden sections */
        .content-section {
            display: none;
        }
        
        .content-section.active {
            display: block;
        }
        
        /* Image Upload */
        .image-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 1.5rem;
            width: 100%;
        }
        
        .image-preview {
            width: 300px;
            height: 180px;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            overflow: hidden;
            background-color: #f9f9f9;
        }
        
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        /* Popup Styles */
        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: flex-start; /* Ubah dari center ke flex-start */
            padding: 20px 10px; /* Tambahkan padding */
            box-sizing: border-box;
            overflow-y: auto; /* Enable scrolling */
        }

        .popup-content {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            position: relative;
            margin-top: 20px; /* Jarak dari atas */
            margin-bottom: 20px; /* Jarak dari bawah */
        }

        .popup-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            width: 30px; /* Tambahkan lebar dan tinggi yang sama */
            height: 30px;
            border-radius: 50%; /* Pastikan border-radius 50% untuk lingkaran sempurna */
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s ease;
        }

        .popup-close:hover {
            background-color: rgba(0, 0, 0, 0.1); /* Efek hover yang lebih halus */
        }

        /* Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: #27ae60;
        }

        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }

        /* Tombol hapus */
        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c0392b;
        }

        /* Order Management Styles */
        .order-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        /* CSS TAMBAHAN UNTUK TOMBOL FILTER - DITEMPATKAN DI BAWAH .order-filters */
        .filter-group:last-child {
            flex-direction: row !important;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .filter-group:last-child .btn {
            margin-top: 0;
        }

        /* Untuk tampilan mobile */
        @media (max-width: 768px) {
            .filter-group:last-child {
                flex-direction: column !important;
                align-items: stretch;
            }
            
            .filter-group:last-child .btn {
                margin-top: 0.5rem;
                margin-right: 0;
            }
        }

        /* Di bagian CSS, tambahkan style untuk tombol filter */
        .order-filters .btn {
            margin-top: 1.5rem;
        }

        .order-filters .btn-primary {
            background-color: var(--secondary-color);
        }

        .order-filters .btn-danger {
            background-color: var(--accent-color);
        }

        .order-filters .btn:hover {
            opacity: 0.9;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            min-width: 200px;
        }

        .filter-group label {
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .filter-select, .filter-input {
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
        }

        /* Tombol toggle untuk filter di mobile */
        .filter-toggle-btn {
            display: none;
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 10px;
            cursor: pointer;
            width: 100%;
            text-align: center;
        }

        /* Style untuk container filter yang bisa di-toggle */
        .filter-container {
            transition: max-height 0.3s ease, opacity 0.3s ease;
            overflow: hidden;
        }

        .order-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .order-details-popup {
            max-width: 800px;
        }

        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .order-items {
            margin: 1rem 0;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 1rem;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px dashed var(--border-color);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-summary {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .order-total {
            font-weight: bold;
            font-size: 1.1rem;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid var(--border-color);
        }

        .status-select {
            padding: 0.25rem;
            border-radius: 4px;
            border: 1px solid var(--border-color);
        }

        /* Layout baru untuk detail order */
        .order-details-grid-new {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1rem;
        }

        .order-info-section {
            grid-column: 1 / 2;
        }

        .customer-info-section {
            grid-column: 1 / 2;
        }

        /* Pastikan container map memiliki ukuran yang tepat */
        .order-map-section {
            grid-column: 2 / 3;
            grid-row: 1 / 3;
            display: flex;
            flex-direction: column;
            min-height: 300px; /* Tinggi minimum untuk peta */
        }

        /* Style untuk mini map di dalam popup */
        .order-mini-map-popup {
            height: 200px;
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        /* Untuk tampilan mobile */
        @media (max-width: 768px) {
            .order-mini-map-popup {
                height: 200px;
            }
            
            .order-map-section {
                grid-column: 1 / 2;
                grid-row: auto;
                margin-top: 1rem;
                min-height: 250px;
            }
        }

        .map-title-popup {
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-align: center;
            color: var(--text-color);
            padding: 8px 0;
            background-color: #f5f5f5;
            border-bottom: 1px solid var(--border-color);
        }

        /* Responsive design untuk tampilan mobile */
        @media (max-width: 768px) {
            .order-details-grid-new {
                grid-template-columns: 1fr;
            }
            
            .order-info-section,
            .customer-info-section,
            .order-map-section {
                grid-column: 1 / 2;
            }
            
            .order-map-section {
                grid-row: auto;
                margin-top: 1rem;
            }
            
            .order-mini-map-popup {
                height: 250px;
            }
        }

        /* Style untuk kolom ID pesanan yang ringkas */
        .orders-table td:nth-child(1) {
            max-width: 120px;
            min-width: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: monospace;
            font-size: 1rem;
        }
        
        /* Tampilkan ID lengkap saat hover */
        .orders-table td:nth-child(1):hover {
            overflow: visible;
            white-space: normal;
            word-break: break-all;
            background-color: #f8f9fa;
            position: relative;
            z-index: 10;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        /* Style untuk tampilan mobile */
        @media (max-width: 768px) {
            .orders-table td:nth-child(1) {
                max-width: 80px;
                min-width: 70px;
                font-size: 0.75em;
            }
            .order-map-container {
                max-width: 300px;
            }            
            .order-mini-map {
                height: 200px;
            }
        }

        @media (max-width: 480px) {
            .menu-name {
                font-size: 1rem;
            }

            .menu-price {
                font-size: 0.9rem;
            }

            .menu-actions {
                flex-wrap: wrap; /* Kembali ke wrap jika sangat sempit */
                justify-content: space-between;
            }

            .menu-image-container {
                height: 150px;
            }
            
            .toggle-container {                
                display: flex;
                align-items: center;
                gap: 0.3rem; /* Mengurangi gap */
                margin-left: 0; /* Menghapus margin kiri */
                justify-content: flex-end; /* Rata kanan */
                width: auto; /* Lebar otomatis */
                margin-top: 0; /* Menghapus margin atas */
                padding-top: 0; /* Menghapus padding atas */
                border-top: none; /* Menghapus border atas */
            }
            
            .menu-actions {
                display: flex;
                flex-wrap: nowrap; /* Mengubah dari wrap ke nowrap */
                gap: 8px;
                align-items: center;
                margin-bottom: 0.5rem;
                width: 100%;
                justify-content: space-between; /* Tombol akan menyebar */
            }

            .menu-actions .btn {
                width: 100%;
                max-width: 300px;
                margin: 0 auto;
            }
            
            .order-map-container {
                max-width: 250px;
            }            

            .filter-expanded {
                max-height: 500px;
                opacity: 1;
            }

            .order-mini-map {
                height: 180px;
            }

            .payment-button-container {
                padding: 0.8rem;
                margin: 0 -0.5rem;
                justify-content: center; /* Tombol di tengah di mobile */
            }
            
            .payment-button-container .btn {
                width: 100%;
                max-width: 300px;
            }



        }
        

        /* Style untuk semua kolom tabel */
        .orders-table th, .orders-table td {
            padding: 0.5rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        /* Lebar kolom yang lebih proporsional */
        .orders-table th:nth-child(1), 
        .orders-table td:nth-child(1) {
            width: 12%;
        }
        
        .orders-table th:nth-child(2), 
        .orders-table td:nth-child(2) {
            width: 15%;
        }
        
        .orders-table th:nth-child(3), 
        .orders-table td:nth-child(3) {
            width: 18%;
        }
        
        .orders-table th:nth-child(4), 
        .orders-table td:nth-child(4) {
            width: 10%;
            text-align: center;
        }
        
        .orders-table th:nth-child(5), 
        .orders-table td:nth-child(5) {
            width: 15%;
            text-align: right;
        }
        
        .orders-table th:nth-child(6), 
        .orders-table td:nth-child(6) {
            width: 10%;
            text-align: center;
        }
        
        .orders-table th:nth-child(7), 
        .orders-table td:nth-child(7) {
            width: 20%;
            text-align: center;
        }
        
        /* Style untuk tampilan mobile */
        @media (max-width: 768px) {
            .orders-table {
                font-size: 0.8rem;
            }
            
            .orders-table th, .orders-table td {
                padding: 0.3rem;
            }
            
            .btn {
                padding: 0.3rem 0.6rem;
                font-size: 0.8rem;
            }
            
            .status-select {
                font-size: 0.8rem;
                padding: 0.2rem;
            }
        }

        /* Di bagian CSS, tambahkan style untuk order-details-content */
        .order-details-content {
            max-height: 60vh;
            overflow-y: auto;
            margin-bottom: 1rem;
        }

        .order-actions {
            position: sticky;
            bottom: 0;
            background: white;
            padding: 1rem 0;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* Mini Map Styles */
        .order-map-container {
            margin: 1.5rem 0;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            max-width: 200px; /* Lebar maksimum */
            margin-left: auto;
            margin-right: auto;
        }

        .order-mini-map {
            height: 250px;
            width: 100%;
        }

        .map-title {
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-align: center;
            color: var(--text-color);
            padding: 8px 0;
            background-color: #f5f5f5;
            border-bottom: 1px solid var(--border-color);
        }

        /* Style untuk memastikan peta berada di tengah */
        .leaflet-container {
            border-radius: 0 0 8px 8px;
        }

        /* Style untuk dropdown print */
        /* PERBAIKAN: Style untuk dropdown print dengan background warna */
        .print-dropdown {
            position: relative;
            display: inline-block;
        }

        .print-options {
            display: none;
            position: absolute;
            bottom: 100%;
            left: 0;
            background-color: #ffffff;
            min-width: 180px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1000;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #ddd;
        }

        .print-options button {
            width: 100%;
            text-align: left;
            padding: 12px 15px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 14px;
            color: #333;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
        }

        .print-options button:hover {
            background-color: #f0f7ff;
            color: #0066cc;
        }

        .print-options button:first-child {
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
        }

        .print-options button:last-child {
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }

        /* Icon untuk opsi print */
        .print-options button::before {
            content: "";
            display: inline-block;
            width: 16px;
            height: 16px;
            margin-right: 8px;
            background-size: contain;
            background-repeat: no-repeat;
        }

        .print-options button:first-child::before {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23333'%3E%3Cpath d='M19 9h-4V3H9v6H5v7h2v5h10v-5h2V9zm-8-4h2v4h-2V5zm6 14H7v-4h10v4zm2-6h-2v-2H9v2H7V9h10v4z'/%3E%3C/svg%3E");
        }

        .print-options button:last-child::before {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23333'%3E%3Cpath d='M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 2c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v3zm4-3H19v1h1.5V11H19v2h-1.5V7h3v1.5zM9 9.5h1v-1H9v1zM4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm10 5.5h1v-3h-1v3z'/%3E%3C/svg%3E");
        }

        .print-options button:hover::before {
            filter: invert(30%) sepia(98%) saturate(2475%) hue-rotate(210deg) brightness(98%) contrast(95%);
        }

        .print-dropdown:hover .print-options {
            display: block;
        }

        /* Highlight untuk tombol print utama saat dropdown aktif */
        .print-dropdown:hover > button {
            background-color: #2980b9;
        }

        /* Style untuk struk Bluetooth */
        @media print {
            body * {
                visibility: hidden;
            }
            .print-section, .print-section * {
                visibility: visible;
            }
            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
                font-family: 'Courier New', monospace;
                font-size: 12px;
            }
        }

        /* Perbaikan untuk Menu Management Section */
        #menu-management.content-section {
            position: relative;
            padding-top: 0;
            margin-top: 0;
        }

        .menu-management-sticky-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;
        }
        .menu-list-container {
            margin-top: 0;
            padding-top: 10px; /* Memberi jarak antara header sticky dan konten */
        }
        
        /* Atur margin untuk kontainer menu agar tidak tertutup sticky header */
        #menu-list {
            margin-top: 0;
            padding-top: 10px;
        }

        /* Pastikan konten utama memiliki padding atas yang cukup */
        .menu-grid {
            margin-top: 0;
            padding-top: 10px;
        }

        /* Sticky header untuk bagian Kelola Pesanan */
        .orders-management-sticky-header {
            position: sticky;
            top: 0;
            z-index: 90;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;
        }

        .orders-container {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            position: relative;
        }

        /* Sticky table header */
        .orders-table thead {
            position: sticky;
            top: 0;
            z-index: 1000;
            background-color: var(--light-gray);
            transform: translateZ(0); /* Trigger hardware acceleration */
            will-change: transform;
        }

        /* Pastikan th memiliki background */
        .orders-table th {
            background-color: var(--light-gray) !important;
            position: sticky;
            top: 200px;
        }

        /* Untuk layar yang lebih kecil, atur ulang nilai top */
        @media (max-width: 768px) {
            .orders-table thead {
                top: 60px;
            }
            
            .orders-table th {
                top: 60px;
            }
            
            .orders-container {
                max-height: calc(100vh - 280px);
            }
        }

        /* Data Management Styles */
        .data-management-sticky-header {
            position: sticky;
            top: 0;
            z-index: 900 !important;
            background: white;
            padding: 0.5rem 1rem; /* Mengurangi padding */
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 0.5rem -1rem; /* Mengurangi margin bawah */
        }
        
        #data-management.content-section {
            margin-left: 0 !important;
            padding: 1rem;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }

        .backup-item {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            gap: 0.5rem;
        }

        .backup-item input[type="checkbox"] {
            margin-right: 0.5rem;
            flex-shrink: 0;
        }

        .backup-info {
            flex: 1;
        }

        .backup-filename {
            font-weight: 500;
            margin-bottom: 0.25rem;
            word-break: break-all;
        }

        /* Tambahkan style untuk memastikan semua backup list konsisten */
        .backup-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 0.5rem;
            margin: 0 auto;
            max-width: 100%;
            display: none; /* Default disembunyikan */
            margin-top: 0;
        }
        
        .backup-list.active {
            display: block; /* Ditampilkan saat aktif */
        }

        .backup-item:last-child {
            border-bottom: none;
        }

        backup-details {
            font-size: 0.8rem;
            color: #666;
        }

        .backup-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Untuk desktop - tombol backup selalu terlihat */
        @media (min-width: 769px) {
            #backup-buttons-container {
                max-height: 500px !important;
                opacity: 1 !important;
                display: grid !important;
            }
            
            #backup-toggle-text {
                display: none; /* Sembunyikan teks toggle di desktop */
            }
            
            .filter-toggle-btn[onclick*="toggleBackupButtons"] {
                display: none; /* Sembunyikan tombol toggle di desktop */
            }
        }

        /* Untuk layar kecil (mobile) */
        @media (max-width: 1024px) {
            #data-management.content-section {
                margin-left: 0;
                padding: 0.5rem;
            }
            
            .data-management-sticky-header {
                margin: -0.5rem -0.5rem 1rem -0.5rem !important;
                z-index: 800;
            }
        }

        .backup-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 0.5rem;
        }

        .backup-tab {
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }

        .backup-tab.active {
            border-bottom-color: var(--secondary-color);
            color: var(--secondary-color);
            font-weight: 500;
        }

        .backup-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 0.5rem;
            margin: 0 auto;
            max-width: 100%;
            margin-top: 0;
        }

        .backup-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }

        .backup-item:last-child {
            border-bottom: none;
        }

        .backup-item input[type="checkbox"] {
            margin-right: 0.5rem;
            flex-shrink: 0;
        }

        .backup-info {
            flex: 1;
        }

        .backup-filename {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .backup-details {
            font-size: 0.8rem;
            color: #666;
        }

        .backup-actions {
            margin-top: 1rem;
            display: flex;
            gap: 0.5rem;
        }

        .backup-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
            gap: 1rem;
        }

        .backup-info {
            flex: 1;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .backup-buttons-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.5rem; /* Mengurangi gap */
            margin: 0.5rem 0; /* Mengurangi margin */
            width: 100%;
            transition: max-height 0.3s ease, opacity 0.3s ease;
            overflow: hidden;
        }
        
        .backup-buttons-container .btn {
            margin: 0;
            padding: 0.4rem 0.8rem; /* Mengurangi padding tombol */
            font-size: 0.85rem; /* Sedikit mengurangi ukuran font */
            white-space: nowrap;
            min-width: unset; /* Menghapus min-width sebelumnya */
            max-width: 100%; /* Membuat tombol fleksibel */    
        }
        
        /* Untuk layar yang sangat kecil */
        @media (max-width: 480px) {
            .backup-buttons-container {
                display: grid; /* Satu kolom di layar sangat kecil */
            }
        }

        /* Payment Management Styles */
        .payment-management-sticky-header {
            position: sticky;
            top: 0;
            z-index: 900;
            background: white;
            padding: 1rem;
            padding-bottom: 0.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .payment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .payment-method {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }

        .payment-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .payment-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-weight: bold;
            color: white;
        }

        .payment-button-container {
            padding: 1rem;
            background: white;
            margin: 0 -1rem;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            display: flex;
            justify-content: flex-start;
        }      

        .bank-icon {
            background-color: #3498db;
        }

        .ewallet-icon {
            background-color: #e74c3c;
        }

        .payment-name {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .payment-details {
            margin-bottom: 1rem;
            flex-grow: 1;
        }

        .payment-detail-row {
            display: flex;
            margin-bottom: 0.5rem;
        }

        .payment-label {
            font-weight: 500;
            min-width: 120px;
        }

        .payment-value {
            color: #555;
        }

        .payment-qr {
            width: 100%;
            max-width: 150px;
            margin: 0 auto 1rem;
            border: 1px solid #eee;
            border-radius: 4px;
            overflow: hidden;
        }

        .payment-qr img {
            width: 100%;
            height: auto;
        }

        .payment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-left: auto;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Sticky header untuk bagian Pengaturan Password */
        .password-settings-sticky-header {
            position: sticky;
            top: 0;
            z-index: 900;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: -1rem -1rem 1rem -1rem;            
        }

        /* Tambahkan di bagian CSS yang sudah ada */
        #password-settings.content-section {
            margin-left: 0;
            padding: 1rem;
            width: 100%;
            max-width: 100%;
        }

        /* Password input container */
        .password-input-container {
            position: relative;
            width: 100%;
        }

        /* Password toggle button */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
            padding: 5px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 4px;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            background: rgba(245, 245, 245, 0.9);
        }

        .password-toggle i {
            font-size: 16px;
            color: #666;
        }

        /* Adjust input padding to make space for the toggle */
        .password-input-container .form-control {
            padding-right: 45px;
        }

        /* Untuk layar kecil (mobile) */
        @media (max-width: 1024px) {
            #password-settings.content-section {
                margin-left: 0;
                padding: 0.5rem;
            }
            
            .password-settings-sticky-header {
                margin: -0.5rem -0.5rem 1rem -0.5rem;
            }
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

        /* Perbaikan untuk tampilan mobile */
        @media (max-width: 768px) {
            /* Pastikan konten utama menyesuaikan lebar layar */
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 0.5rem;
                overflow-x: hidden;
            }
            
            /* Perbaikan untuk section pengaturan toko */
            #shop-settings.content-section {
                width: 100%;
                margin: 0;
                padding: 0;
            }
            
            /* Perbaikan untuk form section */
            .form-section {
                padding: 1rem;
                margin: 0.5rem 0;
                width: 100%;
                box-sizing: border-box;
            }
            
            /* Perbaikan untuk form grid */
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            /* Perbaikan untuk peta */
            #map {
                width: 100% !important;
                height: 300px !important;
                margin: 10px 0 !important;
            }
            
            /* Perbaikan untuk input fields */
            .form-control {
                width: 100%;
                box-sizing: border-box;
            }
            
            /* Perbaikan untuk sticky header */
            .shop-settings-sticky-header {
                margin: -0.5rem -0.5rem 1rem -0.5rem;
                padding: 0.5rem;
            }
            
            /* Perbaikan untuk judul */
            .content-title {
                font-size: 1.2rem;
                padding: 0 0.5rem;
            }
        }

        /* Untuk tampilan mobile */
        @media (max-width: 768px) {
            .image-preview {
                width: 250px;
                height: 150px;
            }
        }

        /* Untuk layar sangat kecil (mobile portrait) */
        @media (max-width: 480px) {
            .form-section {
                padding: 0.5rem;
            }
            
            .form-title {
                font-size: 1.1rem;
            }
            
            /* Perbaikan untuk image preview */
            .image-preview {
                width: 120px;
                height: 120px;
            }
            
            /* Tombol lebih kecil di mobile */
            .btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }
        }

        /* Perbaikan sidebar untuk mobile */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                width: 80%;
                max-width: 300px;
            }
            
            .sidebar.sidebar-expanded {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .sidebar-toggle-btn {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
        /* Perbaikan untuk popup menu di mobile */
            #menu-popup .popup-content {
                width: 95vw !important;
                max-width: 95vw !important;
                margin: 10px;
                padding: 1rem;
                left: 0;
                transform: none;
                position: relative;
                max-height: 85vh;
            }
            
            .popup-overlay {
                align-items: flex-start;
                padding-top: 40px; /* Beri jarak lebih dari atas di mobile */
            }

            .popup-content {
                margin-top: 10px;
                max-height: 85vh;
            }
            
            /* Perbaikan layout form di mobile */
            .form-grid {
                grid-template-columns: 1fr !important;
                gap: 0.5rem;
            }
            
            /* Perbaikan untuk image upload */
            .image-upload {
                flex-direction: column;
                align-items: center;
            }
            
            /* Perbaikan untuk cropper */
            .cropper-preview-container {
                max-height: 200px;
                width: 100%;
            }
            
            /* Tombol lebih rapat di mobile */
            .cropper-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .cropper-actions .btn {
                width: 100%;
                margin: 0.25rem 0;
            }
        }

        @media (max-width: 480px) {
            #menu-popup .popup-content {
                padding: 0.8rem;
                margin: 5px;
                width: 98vw !important;
                margin-top: 10px;
                max-height: 85vh;
            }
            
            .form-title {
                font-size: 1.1rem;
                margin-bottom: 0.8rem;
            }
            
            .btn {
                padding: 0.6rem 1rem;
                font-size: 0.9rem;
                width: 100%;
                margin: 0.25rem 0;
            }                    
        }
            
            /* Perbaikan untuk tombol close */
            .popup-close {
                top: 5px;
                right: 5px;
                font-size: 1.5rem;
                background: rgba(255,255,255,0.9);
                border-radius: 50%;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }

        /* Untuk input fields di mobile */
        @media (max-width: 768px) {
            .form-control {
                font-size: 16px; /* Mencegah zoom di iOS */
                padding: 12px;
                border-radius: 6px;
            }
            
            /* Perbaikan untuk textarea */
            textarea.form-control {
                min-height: 100px;
            }
            
            /* Perbaikan untuk select */
            select.form-control {
                appearance: none;
                background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
                background-repeat: no-repeat;
                background-position: right 10px center;
                background-size: 16px;
                padding-right: 40px;
            }
        }

        /* Untuk tampilan mobile */
        @media (max-width: 768px) {
            .filter-toggle-btn {
                display: block;
            }
            
            .filter-container {
                max-height: 0;
                opacity: 0;
            }
            
            .filter-container.filter-expanded {
                max-height: 500px;
                opacity: 1;
            }

            .filter-expanded {
                max-height: 500px;
                opacity: 1;
            }
            
            .order-filters {
                flex-direction: column;
            }
            
            .filter-group:last-child {
                flex-direction: row !important;
                justify-content: space-between;
            }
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
        <div class="nav-item active" data-target="shop-settings">
            <i>⚙️</i> Pengaturan Toko
        </div>
        <div class="nav-item" data-target="payment-management">
            <i>💳</i> Kelola Pembayaran
        </div>
        <div class="nav-item" data-target="category-management">
            <i>📁</i> Kelola Kategori
        </div>
        <div class="nav-item" data-target="menu-management">
            <i>🍔</i> Kelola Menu
        </div>
        <div class="nav-item" data-target="orders-management">
            <i>📋</i> Kelola Pesanan
        </div>
        <div class="nav-item" data-target="data-management">
            <i>💾</i> Data
        </div>       
        <div class="nav-item" data-target="password-settings">
            <i>🔒</i> Pengaturan Password
        </div>
        <div class="nav-item" onclick="logout()">
            <i>🚪</i> Logout
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Shop Settings Section -->
        <div id="shop-settings" class="content-section active">
            <!-- Tambahkan wrapper untuk sticky header -->
            <div class="shop-settings-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Pengaturan Toko</h1>
                </div>
            </div>        
            <div class="form-section">
                <h2 class="form-title">Informasi Toko</h2>
                <div class="image-upload">
                <div class="image-preview">
                    <img id="logo-preview" src="<?php echo htmlspecialchars($shopSettings['logo'] ?? '../images/logo3.png'); ?>" alt="Logo Preview">
                </div>
                    <input type="file" id="logo-upload" accept="image/*" style="display: none;">
                    <!-- Di bagian unggah logo (Pengaturan Toko) -->
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button class="btn btn-primary" onclick="document.getElementById('logo-upload').click()">Unggah Logo</button>
                        <button class="btn btn-secondary" onclick="openCamera('logo')">Ambil Foto</button>
                        <button class="btn btn-danger" onclick="resetLogo()" id="reset-logo-btn" style="display: none;">Reset Logo</button>
                    </div>
                    <small style="margin-top: 0.5rem; color: #666;">Rekomendasi: Logo landscape dengan ukuran 300x180px</small>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="shop-name">Nama Toko</label>
                        <input type="text" id="shop-name" class="form-control" value="Warung Makan Enak">
                    </div>
                    <div class="form-group">
                        <label for="shop-tagline">Tagline</label>
                        <input type="text" id="shop-tagline" class="form-control" value="Rasa yang selalu dirindukan">
                    </div>
                    <div class="form-group">
                        <label for="owner-name">Nama Pemilik</label>
                        <input type="text" id="owner-name" class="form-control" value="Budi Santoso">
                    </div>
                    <div class="form-group">
                        <label for="shop-phone">No. Telepon</label>
                        <input type="tel" id="shop-phone" class="form-control" value="+628123456789">
                    </div>
                    <div class="form-group">
                        <label for="shop-email">Email</label>
                        <input type="email" id="shop-email" class="form-control" value="warung@example.com">
                    </div>
                    <div class="form-group">
                        <label for="service-fee">Biaya Servis</label>
                        <input type="number" id="service-fee" class="form-control" value="5000">
                    </div>
                    <div class="form-group">
                        <label for="tax-percentage">Pajak (%)</label>
                        <input type="number" id="tax-percentage" class="form-control" value="10">
                    </div>
                    <div class="form-group">
                        <label for="delivery-fee">Ongkir per Km (Rp)</label>
                        <input type="number" id="delivery-fee" class="form-control" value="5000">
                    </div>
                    <div class="form-group">
                        <label for="free-delivery">Gratis Ongkir (Km)</label>
                        <input type="number" id="free-delivery" class="form-control" value="2">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="shop-address">Alamat Toko</label>
                    <textarea id="shop-address" class="form-control" rows="3">Jl. Contoh No. 123, Jakarta</textarea>
                </div>
                
                <div class="form-group">
                    <label>Geser pin point pada peta untuk menyesuaikan lokasi toko Anda</label>
                    <div id="map" style="height:400px; width:100%; margin:20px 0;"></div>
                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">                    
                </div>
                
                <button class="btn btn-primary" onclick="saveShopSettings()">Simpan Pengaturan</button>
            </div>
        </div>
        
        <!-- Payment Management Section -->
        <div id="payment-management" class="content-section">
            <div class="payment-management-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Kelola Metode Pembayaran</h1>
                </div>
                <!-- Tombol dipindahkan ke luar dari sticky header -->
            </div>
            
            <!-- Container baru untuk tombol di bawah header -->
            <div class="payment-button-container">
                <button class="btn btn-primary" onclick="showAddPaymentForm()">+ Tambah Metode Pembayaran</button>
            </div>
            
            <div id="payment-methods-list" class="payment-grid">
                <!-- Daftar metode pembayaran akan dimuat di sini -->
            </div>

            <!-- Popup untuk Tambah/Edit Metode Pembayaran -->
            <div id="payment-popup" class="popup-overlay">
                <div class="popup-content">
                    <button class="popup-close" onclick="hidePaymentPopup()">&times;</button>
                    <h2 class="form-title" id="payment-popup-title">Tambah Metode Pembayaran</h2>
                    
                    <div class="image-upload">
                        <div class="image-preview">
                            <img id="payment-qr-preview" src="../images/qr-default.png" alt="QR Code Preview">
                        </div>
                        <input type="file" id="payment-qr-upload" accept="image/*" style="display: none;">
                        <button class="btn btn-primary" onclick="document.getElementById('payment-qr-upload').click()">Unggah QR Code</button>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="payment-type">Tipe Pembayaran</label>
                            <select id="payment-type" class="form-control" onchange="toggleBankFields()">
                                <option value="bank">Transfer Bank</option>
                                <option value="ewallet">Dompet Digital</option>
                            </select>
                        </div>
                        <div class="form-group" id="bank-name-group">
                            <label for="bank-name">Nama Bank</label>
                            <input type="text" id="bank-name" class="form-control">
                        </div>
                        <div class="form-group" id="ewallet-name-group" style="display: none;">
                            <label for="ewallet-name">Nama Dompet Digital</label>
                            <select id="ewallet-name" class="form-control">
                                <option value="DANA">DANA</option>
                                <option value="OVO">OVO</option>
                                <option value="Gopay">Gopay</option>
                                <option value="ShopeePay">ShopeePay</option>
                                <option value="LinkAja">LinkAja</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="account-number">Nomor Rekening/Telepon</label>
                            <input type="text" id="account-number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="account-name">Atas Nama</label>
                            <input type="text" id="account-name" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment-status" style="display: flex; align-items: center;">
                            <span style="margin-right: 10px;">Status Aktif</span>
                            <label class="toggle-switch">
                                <input type="checkbox" id="payment-status" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button class="btn btn-primary" onclick="savePaymentMethod()">Simpan</button>
                        <button class="btn" onclick="hidePaymentPopup()" style="margin-left: 0.5rem;">Batal</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Management Section -->
        <div id="category-management" class="content-section">
            <div class="menu-management-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Kelola Kategori</h1>
                </div>
                <button class="btn btn-primary add-menu-btn" onclick="showAddCategoryForm()">+ Tambah Kategori</button>
            </div>
        
            <div id="category-list" class="menu-grid">
                <!-- Daftar kategori akan dimuat di sini -->
            </div>

            <!-- Popup Form Kategori -->
            <div id="category-popup" class="popup-overlay">
                <div class="popup-content">
                    <button class="popup-close" onclick="hideCategoryPopup()">&times;</button>
                    <h2 class="form-title" id="category-popup-title">Tambah Kategori Baru</h2>
                    
                    <div class="image-upload">
                        <div class="image-preview">
                            <img id="category-logo-preview" src="../images/logo3.png" alt="Logo Preview">
                        </div>
                        
                        <!-- Container untuk cropper -->
                        <div id="category-cropper-container" class="cropper-preview-container">
                            <img id="category-cropper-image" src="" style="max-width: 100%;">
                        </div>
                        
                        <!-- Slider kualitas gambar -->
                        <div class="image-quality-container">
                            <div class="quality-label">
                                <span>Kualitas Gambar:</span>
                                <span id="category-quality-value">80%</span>
                            </div>
                            <input type="range" id="category-image-quality" class="image-quality-slider" min="30" max="100" value="80">
                        </div>
                        
                        <!-- Actions untuk cropper -->
                        <div id="category-cropper-actions" class="cropper-actions">
                            <button class="btn btn-primary" onclick="applyCategoryCrop()">Terapkan Crop</button>
                            <button class="btn" onclick="cancelCategoryCrop()">Batal</button>
                        </div>
                        
                        <input type="file" id="category-logo-upload" accept="image/*" style="display: none;">
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <button class="btn btn-primary" onclick="document.getElementById('category-logo-upload').click()">Unggah Logo</button>
                            <button class="btn btn-secondary" onclick="openCamera('category')">Ambil Foto</button>
                            <button class="btn btn-secondary" onclick="initCategoryCropper()">Atur Fokus Gambar</button>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="category-name">Nama Kategori</label>
                            <input type="text" id="category-name" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="category-status" style="display: flex; align-items: center;">
                            <span style="margin-right: 10px;">Status Aktif</span>
                            <label class="toggle-switch">
                                <input type="checkbox" id="category-status" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button class="btn btn-primary" onclick="saveCategory()">Simpan Kategori</button>
                        <button class="btn" onclick="hideCategoryPopup()" style="margin-left: 0.5rem;">Batalkan</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Management Section -->
        <div id="menu-management" class="content-section">
            <!-- Tambahkan wrapper untuk sticky header -->
            <div class="menu-management-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Kelola Menu</h1>
                </div>
                
                <div class="category-tabs">
                    <div class="category-tab active" data-category="food">Makanan</div>
                    <div class="category-tab" data-category="drink">Minuman</div>
                    <div class="category-tab" data-category="snack">Tambahan</div>
                </div>
                
                <button class="btn btn-primary add-menu-btn" onclick="showAddMenuForm()">+ Tambah Menu</button>
            </div>
            <div id="menu-list" class="menu-grid">
                <!-- Menu items will be loaded here -->
            </div>

            <!-- Ganti form menu yang sudah ada dengan popup -->
            <div id="menu-popup" class="popup-overlay">
                <div class="popup-content">
                    <button class="popup-close" onclick="hideMenuPopup()">&times;</button>
                    <h2 class="form-title" id="menu-popup-title">Tambah Menu Baru</h2>
                    
                    <div class="image-upload">
                    <div class="image-preview">
                        <img id="menu-image-preview" src="../images/menu-default.png" alt="Menu Preview">
                    </div>
                    
                    <!-- Container untuk cropper -->
                    <div id="cropper-preview-container" class="cropper-preview-container">
                        <img id="cropper-image" src="" style="max-width: 100%;">
                    </div>
                    
                    <!-- Slider kualitas gambar -->
                    <div class="image-quality-container">
                        <div class="quality-label">
                            <span>Kualitas Gambar:</span>
                            <span id="quality-value">80%</span>
                        </div>
                        <input type="range" id="image-quality" class="image-quality-slider" min="30" max="100" value="80">
                    </div>
                    
                    <!-- Actions untuk cropper -->
                    <div id="cropper-actions" class="cropper-actions">
                        <button class="btn btn-primary" onclick="applyCrop()">Terapkan Crop</button>
                        <button class="btn" onclick="cancelCrop()">Batal</button>
                    </div>
                    
                    <input type="file" id="menu-image-upload" accept="image/*" style="display: none;">
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button class="btn btn-primary" onclick="document.getElementById('menu-image-upload').click()">Unggah Gambar</button>
                        <button class="btn btn-secondary" onclick="openCamera('menu')">Ambil Foto</button>
                        <button class="btn btn-secondary" onclick="initCropper()">Atur Fokus Gambar</button>
                    </div>
                </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="menu-name">Nama Menu</label>
                            <input type="text" id="menu-name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="menu-price">Harga (Rp)</label>
                            <input type="number" id="menu-price" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="menu-category">Kategori</label>
                            <select id="menu-category" class="form-control">
                                <option value="food">Makanan</option>
                                <option value="drink">Minuman</option>
                                <option value="snack">Tambahan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="menu-description">Deskripsi Menu</label>
                        <textarea id="menu-description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="menu-status" style="display: flex; align-items: center;">
                            <span style="margin-right: 10px;">Status Aktif</span>
                            <label class="toggle-switch">
                                <input type="checkbox" id="menu-status">
                                <span class="toggle-slider"></span>
                            </label>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button class="btn btn-primary" onclick="saveMenu()">Simpan Menu</button>
                        <button class="btn" onclick="hideMenuPopup()" style="margin-left: 0.5rem;">Batalkan</button>
                    </div>
                </div>
            </div>
        </div>
                
        <!-- Orders Management Section -->
        <div id="orders-management" class="content-section">
            <div class="orders-management-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Kelola Pesanan</h1>
                </div>
                
                <!-- Tombol toggle untuk mobile -->
                <button class="filter-toggle-btn" onclick="toggleFilters()">
                    <span id="filter-toggle-text">Tampilkan Filter</span> ▼
                </button>
                
                <div class="filter-container" id="filter-container">
                    <div class="order-filters">
                        <div class="filter-group">
                            <label for="filter-status">Filter Status</label>
                            <select id="filter-status" class="filter-select">
                                <option value="all">Semua Status</option>
                                <option value="pending">Order Baru</option>
                                <option value="processing">Proses Order</option>
                                <option value="delivering">Kirim Order</option>
                                <option value="completed">Order Selesai</option>
                                <option value="cancelled">Batalkan Order</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="filter-date">Filter Tanggal</label>
                            <input type="date" id="filter-date" class="filter-input">
                        </div>
                        
                        <div class="filter-group">
                            <label for="search-order">Cari Pesanan</label>
                            <input type="text" id="search-order" class="filter-input" placeholder="Cari berdasarkan nama atau ID...">
                        </div>
                        
                        <div class="filter-group" style="justify-content: flex-end;">
                            <button class="btn btn-primary" onclick="applyFilters()" style="margin-top: 1.5rem;">Terapkan Filter</button>
                            <button class="btn btn-danger" onclick="clearFilters()">Hapus Filter</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="orders-container">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ID Pesanan</th>
                            <th>Tanggal</th>
                            <th>Nama Pelanggan</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>                    
                </table>
            </div>
            
            <div class="orders-container">
                <table class="orders-table">                    
                    <tbody id="orders-table-body">
                        <!-- Data order akan dimuat di sini -->
                    </tbody>
                </table>
            </div>

            <!-- Popup untuk Detail Order -->
            <div id="order-details-popup" class="popup-overlay">
                <div class="popup-content order-details-popup">
                    <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    <h2 class="form-title">Detail Pesanan</h2>
                    
                    <!-- Container untuk mini map yang lebih kecil -->
                    <div id="order-map-container" class="order-map-container" style="display: none;">
                        <div class="map-title">📍 Lokasi Pengiriman</div>
                        <div id="order-mini-map" class="order-mini-map"></div>
                    </div>

                    <div id="order-details-content" class="order-details-content">
                        <!-- Detail order akan dimuat di sini -->
                    </div>
                    
                    <!-- Tombol aksi -->
                    <div class="order-actions" id="order-action-buttons">
                        <!-- Tombol aksi akan dimuat melalui JavaScript -->
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Data Management Section -->    
        <div id="data-management" class="content-section">
            <div class="data-management-sticky-header">
                <div class="content-header">
                    <h1 class="content-title">Manajemen Data</h1>
                </div>

                <!-- Tombol toggle untuk backup buttons -->
                <button class="filter-toggle-btn" onclick="toggleBackupButtons()" style="margin-bottom: 10px;">
                    <span id="backup-toggle-text">Tampilkan Tombol Backup</span> ▼
                </button>

                <div id="backup-buttons-container" class="backup-buttons-container">                
                    <button class="btn btn-primary" onclick="createBackup('all')">Backup Semua Data</button>
                    <button class="btn btn-primary" onclick="restoreSelectedBackups()">Restore Backup Terpilih</button>
                    <button class="btn btn-success" onclick="downloadSelectedBackups()">Download Backup Terpilih</button>
                    <button class="btn btn-danger" onclick="deleteSelectedBackups()">Hapus Backup Terpilih</button>
                </div>
                
                <div class="form-section">
                    <h2 class="form-title">Daftar Backup</h2>            
                    <div class="backup-tabs">
                        <div class="backup-tab active" data-type="settings">Backup Settings</div>
                        <div class="backup-tab" data-type="menu">Backup Menu</div>
                        <div class="backup-tab" data-type="orders">Backup Pesanan</div>                        
                        <div class="backup-tab" data-type="payment">Backup Payment</div>
                        <div class="backup-tab" data-type="categories">Backup Kategori</div>
                    </div>               
                </div>
            </div> <!-- Tutup data-management-sticky-header -->
                
            <div class="form-section"> 
                <!-- Daftar backup untuk setiap tipe -->
                <div id="backup-list-settings" class="backup-list active">
                    <!-- Daftar backup settings akan dimuat di sini -->
                </div>
                
                <div id="backup-list-menu" class="backup-list">
                    <!-- Daftar backup menu akan dimuat di sini -->
                </div>
                
                <div id="backup-list-orders" class="backup-list">
                    <!-- Daftar backup pesanan akan dimuat di sini -->
                </div>
                
                <div id="backup-list-payment" class="backup-list">
                    <!-- Daftar backup payment akan dimuat di sini -->
                </div>
                
                <div id="backup-list-categories" class="backup-list">
                    <!-- Daftar backup kategori akan dimuat di sini -->
                </div>
            </div>        
        </div>       

        <!-- Password Settings Section -->
        <div id="password-settings" class="content-section">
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
                        <div class="password-input-container">
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                            <span class="password-toggle" onclick="togglePasswordVisibility('current_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <input type="hidden" name="password_form" value="1">
                    </div>
                    <div class="form-group">
                        <label for="new_password">Password Baru</label>
                        <div class="password-input-container">
                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                            <span class="password-toggle" onclick="togglePasswordVisibility('new_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <div class="password-strength">
                            <div class="strength-meter" id="password-strength-meter"></div>
                        </div>
                        <small>Password minimal 6 karakter</small>
                    </div>
                        
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password Baru</label>
                        <div class="password-input-container">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                            <span class="password-toggle" onclick="togglePasswordVisibility('confirm_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <small id="password-match-message"></small>
                    </div>
                        
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='admin-kuliner.php'">Batal</button>
                </form>
            </div>
            <div class="form-section">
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
        
        // Initialize map with saved coordinates        
        function initMap(lat = -6.200000, lng = 106.816666) {
            var map = L.map('map').setView([lat, lng], 15);

            // Load tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // Tambahkan marker yang bisa digeser
            var marker = L.marker([lat, lng], {draggable: true}).addTo(map);

            // Update koordinat saat marker digeser
            marker.on('dragend', function (e) {
                var newLatLng = e.target.getLatLng();
                document.getElementById("latitude").value = newLatLng.lat;
                document.getElementById("longitude").value = newLatLng.lng;
            });
            
            // Penyesuaian untuk perangkat mobile
            setTimeout(function() {
                map.invalidateSize();
            }, 100);

            return map;
        }        

        // Inisialisasi jsPDF
        window.jsPDF = window.jspdf.jsPDF;

        // Initialize the admin page
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');

            // Variabel global
            let cropper;
            let currentImageFile;
            let currentImageQuality = 0.8; // Nilai default 80%

            
            
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            // Fungsi untuk mengkonversi file ke base64
            function fileToBase64(file) {
                return new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.readAsDataURL(file);
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = error => reject(error);
                });
            }

            // Ekspos fungsi ke global scope jika diperlukan
            window.fileToBase64 = fileToBase64;

            if (sidebarToggle && sidebar && mainContent) {
                // Function to toggle sidebar - MODIFIKASI
                function toggleSidebar() {
                    const sidebar = document.querySelector('.sidebar');
                    const mainContent = document.querySelector('.main-content');
                    const toggleBtn = document.getElementById('sidebar-toggle');
                    
                    sidebar.classList.toggle('sidebar-collapsed');
                    mainContent.classList.toggle('sidebar-collapsed');
                    
                    // Untuk mobile
                    if (window.innerWidth <= 1024) {
                        sidebar.classList.toggle('sidebar-expanded');
                        
                        // Pindahkan tombol ketika sidebar terbuka
                        if (sidebar.classList.contains('sidebar-expanded')) {
                            toggleBtn.style.left = 'calc(250px + 10px)';
                        } else {
                            toggleBtn.style.left = '10px';
                        }
                    }
                    
                    // Simpan state sidebar di localStorage
                    const isCollapsed = sidebar.classList.contains('sidebar-collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);    
                }
            }
            
            // Event listener untuk tombol toggle
            document.getElementById('sidebar-toggle').addEventListener('click', toggleSidebar);
                        
            window.addEventListener('resize', function() {
                // Reset posisi popup jika sedang terbuka
                const popup = document.getElementById('menu-popup');
                if (window.innerWidth <= 768 && popup.style.display === 'flex') {
                    popup.style.left = '0';
                    popup.style.justifyContent = 'flex-start';
                    popup.style.alignItems = 'flex-start';
                    popup.style.paddingTop = '20px';
                }                
                if (window.innerWidth > 768) {
                    // Di desktop, pastikan filter selalu terlihat
                    document.getElementById('filter-container').classList.add('filter-expanded');
                    document.getElementById('filter-toggle-text').textContent = 'Tampilkan Filter';                    
                } else {
                    // Di mobile, sembunyikan filter
                    document.getElementById('filter-container').classList.remove('filter-expanded');
                    document.getElementById('filter-toggle-text').textContent = 'Tampilkan Filter';                    
                }
            });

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
                            const sidebar = document.querySelector('.sidebar');
                            const toggleBtn = document.getElementById('sidebar-toggle');
                            
                            sidebar.classList.remove('sidebar-expanded');
                            toggleBtn.style.left = '10px';
                        }
                    });
                });
            }
            
            // Responsive behavior
            // Tambahkan event listener untuk menangani resize
            window.addEventListener('resize', function() {
                // Reset margin untuk data management section
                document.getElementById('data-management').style.marginLeft = '0';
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
                        
                        // Jika target adalah orders-management, load orders
                        if (target === 'orders-management') {
                            const ordersManagement = document.getElementById('orders-management');
                            if (ordersManagement && ordersManagement.classList.contains('active')) {
                                loadOrders();
                            }
                        }
                    }
                });
            });
            
            // Event listener untuk category tabs
            document.querySelector('.category-tabs').addEventListener('click', function(e) {
                const tab = e.target.closest('.category-tab');
                if (tab) {
                    // Remove active class from all tabs
                    document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
                    // Add active class to clicked tab
                    tab.classList.add('active');
                    
                    // Load menu for the selected category ID
                    const categoryId = tab.getAttribute('data-category');
                    loadMenuByCategory(categoryId);
                }
            });

            // Load initial data
            loadShopSettings();
            loadMenuByCategory('food');
            
            // Modifikasi event listener untuk logo upload
            document.getElementById('logo-upload').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('logo-preview').src = e.target.result;
                        document.getElementById('reset-logo-btn').style.display = 'inline-block';
                    };
                    reader.readAsDataURL(file);
                }
            });
            
            document.querySelector('[data-target="category-management"]').addEventListener('click', function() {
                loadCategories();
            });

            // Event listener untuk menu management
            document.querySelector('[data-target="menu-management"]').addEventListener('click', function() {
                loadCategoriesForMenu();
            });
            
            // Event listener untuk upload logo kategori
            document.getElementById('category-logo-upload').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    currentCameraType = 'category';
                    handleImageUpload(file);
                }
            });
            
            // Event listener untuk slider kualitas gambar kategori
            document.getElementById('category-image-quality').addEventListener('input', function() {
                document.getElementById('category-quality-value').textContent = this.value + '%';
                currentImageQuality = this.value / 100;
            });

            // Event listener untuk upload gambar menu            
            document.getElementById('menu-image-upload').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    currentCameraType = 'menu'; // Penting! Set tipe kamera ke 'menu'
                    handleImageUpload(file);    // Panggil fungsi yang sudah ada
                }
            });
            
            
            // Sembunyikan filter secara default di mobile
            if (window.innerWidth <= 768) {
                document.getElementById('filter-container').classList.remove('filter-expanded');                
            }
            
            // Event listener untuk navigation
            const paymentNavItem = document.querySelector('[data-target="payment-management"]');
            if (paymentNavItem) {
                paymentNavItem.addEventListener('click', function() {
                    // Pastikan section payment-management aktif
                    document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    
                    document.querySelectorAll('.content-section').forEach(section => {
                        section.classList.remove('active');
                    });
                    
                    const paymentManagement = document.getElementById('payment-management');
                    if (paymentManagement) {
                        paymentManagement.classList.add('active');
                        // Load payment methods
                        loadPaymentMethods();
                    }
                });
            }

            // Event listener untuk tombol toggle backup            
            const backupToggleBtn = document.querySelector('.filter-toggle-btn[onclick*="toggleBackupButtons"]');
            if (backupToggleBtn) {
                // Hapus onclick dari HTML untuk menghindari duplikasi
                backupToggleBtn.removeAttribute('onclick');
                backupToggleBtn.addEventListener('click', toggleBackupButtons);
            }
            
            // Untuk desktop, pastikan tombol backup selalu terlihat
            if (window.innerWidth > 768) {
                const buttonsContainer = document.getElementById('backup-buttons-container');
                if (buttonsContainer) {
                    buttonsContainer.classList.add('filter-expanded');
                }
            }            
            
            // Event listener untuk tab backup
            document.querySelectorAll('.backup-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs
                    document.querySelectorAll('.backup-tab').forEach(t => t.classList.remove('active'));
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Hide all backup lists
                    document.querySelectorAll('.backup-list').forEach(list => {
                        list.classList.remove('active');
                        list.style.display = 'none';
                    });
                    
                    // Show the selected backup list
                    const type = this.getAttribute('data-type');
                    const targetList = document.getElementById(`backup-list-${type}`);
                    if (targetList) {
                        targetList.classList.add('active');
                        targetList.style.display = 'block';
                    }
                    
                    // Load backups jika data section aktif
                    if (document.getElementById('data-management').classList.contains('active')) {
                        loadBackups();
                    }
                });
            });
            
            // Load backups when data management section is active
            document.querySelector('[data-target="data-management"]').addEventListener('click', function() {
                loadBackups();
            });          

            if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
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
            });
        }
    
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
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
            });
        }

        });      
        
        // Modifikasi fungsi loadShopSettings() untuk menampilkan tombol reset jika logo bukan default
        function loadShopSettings() {
            fetch('../api.php?action=get_shop_settings')
                .then(response => response.json())
                .then(shopData => {
                    // Pastikan shopData adalah array dan ambil elemen pertama
                    if (Array.isArray(shopData) && shopData.length > 0) {
                        shopData = shopData[0];
                    }
                    
                    // Update form fields with shop data
                    document.getElementById('shop-name').value = shopData.name || "";
                    document.getElementById('shop-tagline').value = shopData.tagline || "";
                    document.getElementById('owner-name').value = shopData.owner || "";
                    document.getElementById('shop-phone').value = shopData.phone || "";
                    document.getElementById('shop-email').value = shopData.email || "";
                    document.getElementById('service-fee').value = shopData.serviceFee || 0;
                    document.getElementById('tax-percentage').value = shopData.taxPercentage || 0;
                    document.getElementById('delivery-fee').value = shopData.deliveryFeePerKm || 0;
                    document.getElementById('free-delivery').value = shopData.freeDeliveryRadius || 0;
                    document.getElementById('shop-address').value = shopData.address || "";
                    
                    // Set logo preview
                    const logoPreview = document.getElementById('logo-preview');
                    if (shopData.logo && shopData.logo !== 'https://via.placeholder.com/150') {
                        logoPreview.src = shopData.logo;
                        document.getElementById('reset-logo-btn').style.display = 'inline-block';
                    } else {
                        logoPreview.src = '../images/logo3.png';
                        document.getElementById('reset-logo-btn').style.display = 'none';
                    }
                    
                    // Set latitude and longitude
                    let lat = shopData.latitude || -6.200000;
                    let lng = shopData.longitude || 106.816666;
                    
                    document.getElementById("latitude").value = lat;
                    document.getElementById("longitude").value = lng;
                    
                    // Initialize map with saved coordinates
                    initMap(lat, lng);
                })
                .catch(error => {
                    console.error('Error loading shop settings:', error);
                    // Default Jakarta jika terjadi error
                    let lat = -6.200000;
                    let lng = 106.816666;
                    document.getElementById("latitude").value = lat;
                    document.getElementById("longitude").value = lng;
                    initMap(lat, lng);
                });
        }
        
        function saveLocation() {
            let lat = document.getElementById("latitude").value;
            let lng = document.getElementById("longitude").value;

            fetch('../api.php', {
                method: "POST",
                headers: {"Content-Type": "application/x-www-form-urlencoded"},
                body: "action=save_shop_location&latitude=" + lat + "&longitude=" + lng
            })
            .then(res => res.json())
            .then(data => alert(data.message))
            .catch(err => alert("Gagal menyimpan lokasi: " + err));
        }

        // Save shop settings to JSON file
        function saveShopSettings() {
            // Collect form data
            const shopData = {
                name: document.getElementById('shop-name').value,
                tagline: document.getElementById('shop-tagline').value,
                owner: document.getElementById('owner-name').value,
                phone: document.getElementById('shop-phone').value,
                email: document.getElementById('shop-email').value,
                serviceFee: parseInt(document.getElementById('service-fee').value),
                taxPercentage: parseInt(document.getElementById('tax-percentage').value),
                deliveryFeePerKm: parseInt(document.getElementById('delivery-fee').value),
                freeDeliveryRadius: parseInt(document.getElementById('free-delivery').value),
                address: document.getElementById('shop-address').value,
                logo: document.getElementById('logo-preview').src,
                latitude: parseFloat(document.getElementById('latitude').value),
                longitude: parseFloat(document.getElementById('longitude').value)
            };
            
            // Save to server
            fetch('../api.php?action=save_shop_settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify([shopData]) // Kirim sebagai array
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Pengaturan toko berhasil disimpan!');
                } else {
                    alert('Gagal menyimpan pengaturan: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error saving shop settings:', error);
                alert('Terjadi kesalahan saat menyimpan pengaturan.');
            });
        }
        
        // Tambahkan fungsi JavaScript untuk menangani reset logo
        function resetLogo() {
            if (confirm('Apakah Anda yakin ingin mengembalikan logo ke default?')) {
                document.getElementById('logo-preview').src = '../images/logo3.png';
                document.getElementById('reset-logo-btn').style.display = 'none';
                
                // Simpan perubahan ke shop settings
                const shopData = {
                    // ... data lainnya ...
                    logo: '../images/logo3.png'
                };
                
                // Kirim perubahan ke server
                saveShopSettings();
            }
        }

        // Fungsi untuk menangani unggahan gambar
        async function handleImageUpload(file) {
            if (!file) return;
            
            try {
            // Tampilkan loading
            if (currentCameraType === 'category') {
                document.getElementById('category-logo-preview').src = 'data:image/gif;base64,R0lGODlhEAAQAPIAAP///wAAAMLCwkJCQgAAAGJiYoKCgpKSkiH/C05FVFNDQVBFMi4wAwEAAAAh/hpDcmVhdGVkIHdpdGggYWpheGxvYWQuaW5mbwAh+QQJCgAAACwAAAAAEAAQAAADMwi63P4wyklrE2MIOggZnAdOmGYJRbExwroUmcG2LmDEwnHQLVsYOd2mBzkYDAdKa+dIAAAh+QQJCgAAACwAAAAAEAAQAAADNAi63P5OjCEgG4QMu7DmikRxQlFUYDEZIGBMRVsaqHwctXXf7WEYB4Ag1xjihkMZsiUkKhIAIfkECQoAAAAsAAAAABAAEAAAAzYIujIjK8pByJDMlFYvBoVjHA70GU7xSUJhmKtwHPAKzLO9HMaoKwJZ7Rf8AYPDDzKpZBqfvwQAIfkECQoAAAAsAAAAABAAEAAAAzMIumIlK8oyhpHsnFZfhYumCYUhDAQxRIdhHBGqRoKw0R8DYlJd8z0fMDgsGo/IpHI5TAAAIfkECQoAAAAsAAAAABAAEAAAAzIIunInK0rnZBTwGPNMgQwmdsNgXGJUlIWEuR5oWUIpz8pAEAMe6TwfwyYsGo/IpFKSAAAh+QQJCgAAACwAAAAAEAAQAAADMwi6IMKQORfjdOe82p4wGccc4CEuQradylesojEMBgsUc2G7sDX3lQGBMLAJibufbSlKAAAh+QQJCgAAACwAAAAAEAAQAAADMgi63P7wCRHZnFVdmgHu2nFwlWCI3WGc3TSWhUFGxTAUkGCbtgENBMJAEJsxgMLWzpEAACH5BAkKAAAALAAAAAAQABAAAAMyCLrc/jDKSatlQtScKdceCAjDII7HcQ4EMTCpyrCuUBjCYRgHVtqlAiB1YhiCnlsRkAAAOwAAAAAAAAAAAA==';
            }
            
            // Dapatkan nilai kualitas dari slider yang tepat
            let qualityValue, qualitySlider;
            if (currentCameraType === 'category') {
                qualitySlider = document.getElementById('category-image-quality');
            } else if (currentCameraType === 'menu') {
                qualitySlider = document.getElementById('image-quality');
            } else {
                qualitySlider = document.getElementById('image-quality');
            }
            
            qualityValue = qualitySlider.value;
            currentImageQuality = qualityValue / 100;
            
            // Kompresi gambar
            const options = {
                maxSizeMB: 1,
                maxWidthOrHeight: 1200,
                useWebWorker: true,
                quality: currentImageQuality
            };
            
            const compressedFile = await imageCompression(file, options);
            currentImageFile = compressedFile;
            
            // Buat URL untuk gambar yang sudah dikompresi
            const reader = new FileReader();
            reader.onload = function(e) {
                // Tampilkan di preview yang sesuai
                if (currentCameraType === 'category') {
                document.getElementById('category-logo-preview').src = e.target.result;
                } else if (currentCameraType === 'menu') {
                document.getElementById('menu-image-preview').src = e.target.result;
                document.getElementById('cropper-preview-container').style.display = 'none';
                document.getElementById('cropper-actions').style.display = 'none';
                } else if (currentCameraType === 'logo') {
                document.getElementById('logo-preview').src = e.target.result;
                document.getElementById('reset-logo-btn').style.display = 'inline-block';
                }
            };
            reader.readAsDataURL(compressedFile);
            
            } catch (error) {
            console.error('Error compressing image:', error);
            alert('Gagal mengkompresi gambar. Silakan coba lagi dengan gambar yang berbeda.');
            
            // Fallback ke gambar asli jika kompresi gagal
            const reader = new FileReader();
            reader.onload = function(e) {
                if (currentCameraType === 'category') {
                document.getElementById('category-logo-preview').src = e.target.result;
                } else if (currentCameraType === 'menu') {
                document.getElementById('menu-image-preview').src = e.target.result;
                currentImageFile = file;
                } else if (currentCameraType === 'logo') {
                document.getElementById('logo-preview').src = e.target.result;
                document.getElementById('reset-logo-btn').style.display = 'inline-block';
                }
            };
            reader.readAsDataURL(file);
            }
        }
        
        let categoryCropper;

        function initCategoryCropper() {
        const imagePreview = document.getElementById('category-logo-preview');
        
        if (imagePreview.src.includes('via.placeholder.com') || !currentImageFile) {
            alert('Silakan unggah gambar terlebih dahulu sebelum mengatur fokus.');
            return;
        }
        
        document.getElementById('category-cropper-container').style.display = 'block';
        document.getElementById('category-cropper-actions').style.display = 'flex';
        
        const cropperImage = document.getElementById('category-cropper-image');
        cropperImage.src = imagePreview.src;
        
        if (categoryCropper) {
            categoryCropper.destroy();
        }
        
        categoryCropper = new Cropper(cropperImage, {
            aspectRatio: 1, // Rasio 1:1 untuk logo kategori
            viewMode: 1,
            autoCropArea: 0.8,
            movable: true,
            zoomable: true,
            rotatable: true,
            scalable: true
        });
        }

        async function applyCategoryCrop() {
            if (!categoryCropper) return;
            
            try {
                const qualityValue = document.getElementById('category-image-quality').value;
                const quality = qualityValue / 100;
                
                const canvas = categoryCropper.getCroppedCanvas({
                width: 300,
                height: 300,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
                });
                
                canvas.toBlob(async function(blob) {
                const options = {
                    maxSizeMB: 0.5,
                    useWebWorker: true,
                    quality: quality
                };
            
                const compressedBlob = await imageCompression(blob, options);
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('category-logo-preview').src = e.target.result;
                    document.getElementById('category-cropper-container').style.display = 'none';
                    document.getElementById('category-cropper-actions').style.display = 'none';
                    
                    currentImageFile = new File([compressedBlob], 'cropped-category-logo.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now()
                    });
            };
            reader.readAsDataURL(compressedBlob);
            
            }, 'image/jpeg', quality);
            
            } catch (error) {
                console.error('Error applying crop:', error);
                alert('Gagal menerapkan crop. Silakan coba lagi.');
            }
        }

        function cancelCategoryCrop() {
        document.getElementById('category-cropper-container').style.display = 'none';
        document.getElementById('category-cropper-actions').style.display = 'none';
        
            if (categoryCropper) {
                categoryCropper.destroy();
                categoryCropper = null;
            }
        }

        // Fungsi untuk inisialisasi cropper dengan aspect ratio portrait
        function initCropper() {
            const imagePreview = document.getElementById('menu-image-preview');
            
            // Pastikan ada gambar yang diunggah
            if (imagePreview.src.includes('via.placeholder.com') || !currentImageFile) {
                alert('Silakan unggah gambar terlebih dahulu sebelum mengatur fokus.');
                return;
            }
            
            // Tampilkan cropper dan sembunyikan preview biasa
            document.getElementById('cropper-preview-container').style.display = 'block';
            document.getElementById('cropper-actions').style.display = 'flex';
            
            // Setel gambar untuk cropper
            const cropperImage = document.getElementById('cropper-image');
            cropperImage.src = imagePreview.src;
            
            // Inisialisasi cropper
            if (cropper) {
                cropper.destroy();
            }
            
            cropper = new Cropper(cropperImage, {
                aspectRatio: 3/4, // Rasio portrait 3:4 untuk gambar menu
                viewMode: 1,
                autoCropArea: 0.8,
                movable: true,
                zoomable: true,
                rotatable: true,
                scalable: true
            });
        }

        // Fungsi untuk menerapkan crop dengan orientasi portrait
        async function applyCrop() {
            if (!cropper) return;
            
            try {
                // Dapatkan nilai kualitas dari slider
                const qualityValue = document.getElementById('image-quality').value;
                const quality = qualityValue / 100;
                
                // Dapatkan canvas hasil crop dengan orientasi portrait
                const canvas = cropper.getCroppedCanvas({
                    width: 600,   // Lebar untuk orientasi portrait
                    height: 800,  // Tinggi untuk orientasi portrait
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high'
                });
                
                // Konversi canvas ke blob
                canvas.toBlob(async function(blob) {
                    // Kompresi gambar hasil crop
                    const options = {
                        maxSizeMB: 0.5,
                        useWebWorker: true,
                        quality: quality
                    };
                    
                    const compressedBlob = await imageCompression(blob, options);
                    
                    // Konversi ke data URL untuk preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('menu-image-preview').src = e.target.result;
                        
                        // Sembunyikan cropper
                        document.getElementById('cropper-preview-container').style.display = 'none';
                        document.getElementById('cropper-actions').style.display = 'none';
                        
                        // Simpan file yang sudah dipotong dan dikompresi
                        currentImageFile = new File([compressedBlob], 'cropped-image.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                    };
                    reader.readAsDataURL(compressedBlob);
                    
                }, 'image/jpeg', quality);
                
            } catch (error) {
                console.error('Error applying crop:', error);
                alert('Gagal menerapkan crop. Silakan coba lagi.');
            }
        }

        // Fungsi untuk membatalkan crop
        function cancelCrop() {
            document.getElementById('cropper-preview-container').style.display = 'none';
            document.getElementById('cropper-actions').style.display = 'none';
            
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
        }

        // Event listener untuk slider kualitas gambar
        document.getElementById('image-quality').addEventListener('input', function() {
            document.getElementById('quality-value').textContent = this.value + '%';
            currentImageQuality = this.value / 100;
        });

        function loadCategories() {
            fetch('../api.php?action=get_categories')
            .then(response => response.json())
            .then(categories => {
                renderCategories(categories);
            })
            .catch(error => {
                console.error('Error loading categories:', error);
            });
        }

        function loadCategoriesForMenu() {
            fetch('../api.php?action=get_categories')
            .then(response => response.json())
            .then(categories => {
                populateCategoryDropdown(categories);
                // Load menu untuk kategori pertama yang aktif
                const firstActiveCategory = categories.find(cat => cat.status === 'active');
                if (firstActiveCategory) {
                    loadMenuByCategory(firstActiveCategory.id);
                    updateCategoryTabs(categories);
                }
            })
            .catch(error => {
                console.error('Error loading categories for menu:', error);
            });
        }       

        // Fungsi untuk mengisi dropdown kategori di form menu
        function populateCategoryDropdown(categories) {
            const categorySelect = document.getElementById('menu-category');
            categorySelect.innerHTML = '';
            
            // Hanya tampilkan kategori yang aktif
            const activeCategories = categories.filter(cat => cat.status === 'active');
            
            activeCategories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                categorySelect.appendChild(option);
            });
        }

        // Fungsi untuk memperbarui tab kategori
        function updateCategoryTabs(categories) {
            const categoryTabsContainer = document.querySelector('.category-tabs');
            categoryTabsContainer.innerHTML = '';
            
            // Hanya tampilkan kategori yang aktif
            const activeCategories = categories.filter(cat => cat.status === 'active');
            
            activeCategories.forEach((category, index) => {
                const tab = document.createElement('div');
                tab.className = `category-tab ${index === 0 ? 'active' : ''}`;
                tab.setAttribute('data-category', category.id);
                tab.textContent = category.name;
                
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs
                    document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Load menu for the selected category
                    loadMenuByCategory(category.id);
                });
                
                categoryTabsContainer.appendChild(tab);
            });
        }

        

        function renderCategories(categories) {
            const container = document.getElementById('category-list');
            container.innerHTML = '';

            if (categories.length === 0) {
                container.innerHTML = '<p style="text-align: center; grid-column: 1 / -1; color: #888;">Belum ada kategori.</p>';
                return;
            }

            categories.forEach(category => {
                const categoryItem = document.createElement('div');
                categoryItem.className = 'menu-item';
                categoryItem.innerHTML = `
                <div class="menu-image-container">
                    <img src="${category.logo}" alt="${category.name}" class="menu-image">
                </div>
                <div class="menu-details">
                    <div class="menu-name">${category.name}</div>
                    <div class="menu-actions">
                    <button class="btn btn-primary" onclick="editCategory(${category.id})">Edit</button>
                    <button class="btn btn-delete" onclick="deleteCategory(${category.id})">Hapus</button>
                    <div class="toggle-container">
                        <span class="toggle-label">${category.status === 'active' ? 'Aktif' : 'Nonaktif'}</span>
                        <label class="toggle-switch">
                        <input type="checkbox" ${category.status === 'active' ? 'checked' : ''} 
                            onchange="toggleCategoryStatus(${category.id}, this.checked)">
                        <span class="toggle-slider"></span>
                        </label>
                    </div>
                    </div>
                </div>
                `;
                container.appendChild(categoryItem);
            });
        }

        function showAddCategoryForm() {
            document.getElementById('category-popup-title').textContent = 'Tambah Kategori Baru';
            document.getElementById('category-name').value = '';
            document.getElementById('category-status').checked = true;
            document.getElementById('category-logo-preview').src = '../images/kategori-default.png';
            document.getElementById('category-popup').removeAttribute('data-edit-id');
            document.getElementById('category-popup').style.display = 'flex';
        }
        
        function hideCategoryPopup() {
            document.getElementById('category-popup').style.display = 'none';
        }      

        function editCategory(categoryId) {
        fetch('../api.php?action=get_categories')
            .then(response => response.json())
            .then(categories => {
            const category = categories.find(c => c.id == categoryId);
            if (category) {
                document.getElementById('category-popup-title').textContent = 'Edit Kategori';
                document.getElementById('category-name').value = category.name;
                document.getElementById('category-status').checked = category.status === 'active';
                document.getElementById('category-logo-preview').src = category.logo;
                
                document.getElementById('category-popup').setAttribute('data-edit-id', categoryId);
                document.getElementById('category-popup').style.display = 'flex';
                
                // Reset currentImageFile karena kita menggunakan gambar yang sudah ada
                currentImageFile = null;
            }
            })
            .catch(error => {
            console.error('Error loading category:', error);
            alert('Gagal memuat data kategori.');
            });
        }

        function deleteCategory(categoryId) {
        if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
            fetch('../api.php?action=delete_category', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: categoryId })
            })
            .then(response => response.json())
            .then(data => {
            if (data.success) {
                alert('Kategori berhasil dihapus!');
                loadCategories();
            } else {
                alert('Gagal menghapus kategori: ' + data.message);
            }
            })
            .catch(error => {
            console.error('Error deleting category:', error);
            alert('Terjadi kesalahan saat menghapus kategori.');
            });
        }
        }

        function toggleCategoryStatus(categoryId, isActive) {
        const status = isActive ? 'active' : 'inactive';
        
        if (confirm(`Apakah Anda yakin ingin ${isActive ? 'mengaktifkan' : 'menonaktifkan'} kategori ini?`)) {
            fetch('../api.php?action=toggle_category_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                id: categoryId, 
                status: status 
            })
            })
            .then(response => response.json())
            .then(data => {
            if (data.success) {
                alert(`Kategori berhasil ${isActive ? 'diaktifkan' : 'dinonaktifkan'}!`);
                loadCategories();
            } else {
                alert('Gagal mengubah status kategori: ' + data.message);
                // Reload to reset toggle state
                loadCategories();
            }
            })
            .catch(error => {
            console.error('Error toggling category status:', error);
            alert('Terjadi kesalahan saat mengubah status kategori.');
            // Reload to reset toggle state
            loadCategories();
            });
        } else {
            // If user cancels, reload to reset toggle state
            loadCategories();
        }
        }

        // Ganti fungsi saveCategory() dengan yang ini
        async function saveCategory() {
            const name = document.getElementById('category-name').value;
            const status = document.getElementById('category-status').checked ? 'active' : 'inactive';
            
            if (!name) {
                alert('Harap isi nama kategori.');
                return;
            }
            
            const categoryData = {
                name,
                status
            };
            
            // Check if editing
            const editId = document.getElementById('category-popup').getAttribute('data-edit-id');
            
            // Handle logo upload - hanya jika ada file baru
            if (currentImageFile && currentCameraType === 'category') {
                try {
                    const base64Image = await fileToBase64(currentImageFile);
                    categoryData.logo = base64Image;
                } catch (error) {
                    console.error('Error converting image:', error);
                    alert('Gagal mengkonversi gambar. Silakan coba lagi.');
                    return;
                }
            } else if (editId) {
                // Jika sedang edit dan tidak ada file baru, pertahankan logo yang ada
                try {
                    const existingCategories = await fetch('../api.php?action=get_categories')
                        .then(response => response.json());
                    
                    const existingCategory = existingCategories.find(c => c.id == editId);
                    if (existingCategory && existingCategory.logo) {
                        categoryData.logo = existingCategory.logo;
                    }
                } catch (error) {
                    console.error('Error loading existing category:', error);
                    alert('Gagal memuat data kategori yang ada.');
                    return;
                }
            } else {
                // Untuk kategori baru wajib ada logo
                if (!currentImageFile) {
                    alert('Harap unggah logo untuk kategori baru.');
                    return;
                }
            }
            
            // Set ID
            if (editId) {
                categoryData.id = parseInt(editId);
            } else {
                categoryData.id = Date.now();
            }
            
            // Save to server
            fetch('../api.php?action=save_category', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(categoryData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Kategori berhasil disimpan!');
                    hideCategoryPopup();
                    loadCategories();
                    
                    // Reset currentImageFile setelah berhasil disimpan
                    currentImageFile = null;
                } else {
                    alert('Gagal menyimpan kategori: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error saving category:', error);
                alert('Terjadi kesalahan saat menyimpan kategori.');
            });
        }

        // Load menu by category ID (bukan by nama kategori)
        function loadMenuByCategory(categoryId) {
            fetch('../api.php?action=get_menu&category=' + categoryId)
                .then(response => response.json())
                .then(menuItems => {
                    // Pastikan menuItems adalah array
                    if (!Array.isArray(menuItems)) {
                        console.error('Data menu bukan array:', menuItems);
                        menuItems = [];
                    }
                    renderMenuItems(menuItems, categoryId);
                })
                .catch(error => {
                    console.error('Error loading menu:', error);
                });
        }
        
        // Render menu items
        function renderMenuItems(items, categoryId) {
            const container = document.getElementById('menu-list');
            container.innerHTML = '';

            if (items.length === 0) {
                container.innerHTML = '<p style="text-align: center; grid-column: 1 / -1; color: #888;">Belum ada menu untuk kategori ini.</p>';
                return;
            }

            items.forEach(item => {
                const menuItem = document.createElement('div');
                menuItem.className = 'menu-item';
                menuItem.innerHTML = `
                    <div class="menu-image-container">
                        <img src="${item.image}" alt="${item.name}" class="menu-image">
                    </div>
                    <div class="menu-details">
                        <div class="menu-name">${item.name}</div>
                        <div class="menu-description">${item.description}</div>
                        <div class="menu-price">Rp ${item.price.toLocaleString('id-ID')}</div>
                        <div class="menu-actions">
                            <button class="btn btn-primary" onclick="editMenu(${item.id}, '${categoryId}')">Edit</button>
                            <button class="btn btn-delete" onclick="deleteMenu(${item.id}, '${categoryId}')">Hapus</button>
                            <div class="toggle-container">
                                <span class="toggle-label">${item.status === 'active' ? 'Aktif' : 'Nonaktif'}</span>
                                <label class="toggle-switch">
                                    <input type="checkbox" ${item.status === 'active' ? 'checked' : ''} 
                                        onchange="toggleMenuStatus(${item.id}, '${categoryId}', this.checked)">
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                `;
                container.appendChild(menuItem);
            });
        }
    

        // Variabel global untuk kamera
        let cameraStream = null;
        let currentCameraType = 'logo'; // 'logo' atau 'menu'
        let availableCameras = [];
        let currentCameraIndex = 0;

        // Fungsi untuk membuka kamera
        async function openCamera(type) {
            currentCameraType = type;
            try {
                // Cek dukungan mediaDevices
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    alert('Browser Anda tidak mendukung akses kamera. Pastikan menggunakan browser modern seperti Chrome, Firefox, atau Safari.');
                    return;
                }
                
                // Dapatkan daftar perangkat kamera
                const devices = await navigator.mediaDevices.enumerateDevices();
                availableCameras = devices.filter(device => device.kind === 'videoinput');
                
                if (availableCameras.length === 0) {
                    alert('Tidak ada kamera yang terdeteksi. Pastikan kamera tidak sedang digunakan oleh aplikasi lain.');
                    return;
                }
                
                // Konfigurasi untuk kamera
                const constraints = {
                    video: {
                        facingMode: 'environment', // Gunakan kamera belakang secara default
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
                
                // Akses kamera
                cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                const videoElement = document.getElementById('camera-video');
                videoElement.srcObject = cameraStream;
                
                // Tampilkan modal kamera
                document.getElementById('camera-modal').style.display = 'flex';
                document.getElementById('camera-preview').style.display = 'none';
                document.getElementById('capture-btn').style.display = 'block';
                
            } catch (error) {
                console.error('Error accessing camera:', error);
                
                // Berikan pesan error yang lebih spesifik
                if (error.name === 'NotAllowedError') {
                    alert('Akses kamera ditolak. Silakan izinkan penggunaan kamera untuk website ini di pengaturan browser Anda.');
                } else if (error.name === 'NotFoundError') {
                    alert('Tidak dapat menemukan kamera. Pastikan perangkat memiliki kamera yang berfungsi.');
                } else if (error.name === 'NotReadableError') {
                    alert('Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi yang mungkin menggunakan kamera.');
                } else {
                    alert('Tidak dapat mengakses kamera: ' + error.message);
                }
            }
        }

        // Fungsi untuk menutup kamera
        function closeCamera() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
            document.getElementById('camera-modal').style.display = 'none';
        }

        // Fungsi untuk mengganti kamera (depan/belakang)
        async function switchCamera() {
            if (availableCameras.length <= 1) {
                alert('Hanya satu kamera yang tersedia.');
                return;
            }
            
            // Hentikan kamera saat ini
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
            }
            
            // Ganti ke kamera berikutnya
            currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
            const deviceId = availableCameras[currentCameraIndex].deviceId;
            
            try {
                const constraints = {
                    video: { 
                        deviceId: { exact: deviceId },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    }
                };
                
                cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                const videoElement = document.getElementById('camera-video');
                videoElement.srcObject = cameraStream;
                
            } catch (error) {
                console.error('Error switching camera:', error);
                alert('Tidak dapat mengganti kamera.');
            }
        }

        // Fungsi untuk mengambil foto
        function capturePhoto() {
            const video = document.getElementById('camera-video');
            const canvas = document.getElementById('camera-canvas');
            const previewImg = document.getElementById('camera-preview-img');
            
            // Sesuaikan ukuran canvas dengan video
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            
            // Gambar frame video ke canvas
            const context = canvas.getContext('2d');
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Tampilkan preview
            previewImg.src = canvas.toDataURL('image/png');
            document.getElementById('camera-preview').style.display = 'block';
            document.getElementById('capture-btn').style.display = 'none';
        }

        // Fungsi untuk mengambil ulang foto
        function retakePhoto() {
            document.getElementById('camera-preview').style.display = 'none';
            document.getElementById('capture-btn').style.display = 'block';
        }

        // Fungsi untuk menggunakan foto yang diambil
        async function usePhoto() {
            const canvas = document.getElementById('camera-canvas');
            
            try {
                // Konversi canvas ke blob
                canvas.toBlob(async function(blob) {
                    // Kompresi gambar
                    const options = {
                        maxSizeMB: 1,
                        maxWidthOrHeight: 1200,
                        useWebWorker: true,
                        quality: currentImageQuality
                    };
                    
                    const compressedFile = await imageCompression(blob, options);
                    
                    // Tentukan apakah ini untuk logo atau menu
                    if (currentCameraType === 'logo') {
                        // Untuk logo
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('logo-preview').src = e.target.result;
                            document.getElementById('reset-logo-btn').style.display = 'inline-block';
                        };
                        reader.readAsDataURL(compressedFile);
                    } else {
                        // Untuk menu
                        currentImageFile = compressedFile;
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('menu-image-preview').src = e.target.result;
                            document.getElementById('cropper-preview-container').style.display = 'none';
                            document.getElementById('cropper-actions').style.display = 'none';
                        };
                        reader.readAsDataURL(compressedFile);
                    }
                    
                    // Tutup kamera
                    closeCamera();
                }, 'image/jpeg', currentImageQuality);
                
            } catch (error) {
                console.error('Error processing photo:', error);
                alert('Terjadi kesalahan saat memproses foto.');
            }
        }

        // Toggle menu status
        function toggleMenuStatus(menuId, category, isActive) {
            if (confirm(`Apakah Anda yakin ingin ${isActive ? 'mengaktifkan' : 'menonaktifkan'} menu ini?`)) {
                // Load menu data
                fetch('../api.php?action=get_menu&category=' + category)
                    .then(response => response.json())
                    .then(menuItems => {
                        // Pastikan menuItems adalah array
                        if (!Array.isArray(menuItems)) {
                            console.error('Data menu bukan array:', menuItems);
                            menuItems = [];
                        }
                        
                        const menuData = menuItems.find(item => item.id == menuId);
                        if (menuData) {
                            // Toggle status
                            menuData.status = isActive ? 'active' : 'inactive';
                            
                            // Save updated data
                            fetch('../api.php?action=save_menu', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify(menuData)
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    // Reload menu
                                    loadMenuByCategory(category);
                                    alert(`Menu berhasil ${isActive ? 'diaktifkan' : 'dinonaktifkan'}!`);
                                } else {
                                    alert('Gagal mengubah status menu.');
                                }
                            })
                            .catch(error => {
                                console.error('Error updating menu status:', error);
                                alert('Terjadi kesalahan saat mengubah status menu.');
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading menu item:', error);
                    });
            } else {
                // Jika user membatalkan, reload menu untuk mengembalikan toggle ke state semula
                loadMenuByCategory(category);
            }
        }

        // Show add menu form
        function showAddMenuForm() {
            document.getElementById('menu-popup-title').textContent = 'Tambah Menu Baru';
            
            // Reset form
            document.getElementById('menu-name').value = '';
            document.getElementById('menu-price').value = '';
            document.getElementById('menu-description').value = '';
            document.getElementById('menu-category').value = 'food';
            document.getElementById('menu-status').checked = true;
            document.getElementById('menu-image-preview').src = '../images/menu-default.png';
            
            // Reset edit state
            document.getElementById('menu-popup').removeAttribute('data-edit-id');
            
            // Show popup
            document.getElementById('menu-popup').style.display = 'flex';

            // Scroll ke atas popup
            setTimeout(() => {
                const popupContent = document.querySelector('#menu-popup .popup-content');
                if (popupContent) {
                    popupContent.scrollTop = 0;
                }
            }, 100);
        }
        
        // Hide menu popup
        function hideMenuPopup() {
            document.getElementById('menu-popup').style.display = 'none';
        }
        
        // Pada fungsi editMenu(), tambahkan penyimpanan gambar asli
        function editMenu(menuId, categoryId) {
            // Load menu data dari API dengan kategori spesifik
            fetch('../api.php?action=get_menu&category=' + categoryId)
                .then(response => response.json())
                .then(menuItems => {
                    // Pastikan menuItems adalah array
                    if (!Array.isArray(menuItems)) {
                        console.error('Data menu bukan array:', menuItems);
                        menuItems = [];
                    }
                    
                    const menuData = menuItems.find(item => item.id == menuId);
                    if (menuData) {
                        // Populate form
                        document.getElementById('menu-popup-title').textContent = 'Edit Menu';
                        document.getElementById('menu-name').value = menuData.name;
                        document.getElementById('menu-price').value = menuData.price;
                        document.getElementById('menu-description').value = menuData.description;
                        
                        // Set category ID, bukan nama kategori
                        document.getElementById('menu-category').value = menuData.category_id;
                        
                        document.getElementById('menu-status').checked = menuData.status === 'active';
                        document.getElementById('menu-image-preview').src = menuData.image;
                        
                        // Simpan gambar asli untuk referensi
                        document.getElementById('menu-popup').setAttribute('data-original-image', menuData.image);
                        
                        // Reset currentImageFile karena kita menggunakan gambar yang sudah ada
                        currentImageFile = null;
                        
                        // Set edit state
                        document.getElementById('menu-popup').setAttribute('data-edit-id', menuId);
                        document.getElementById('menu-popup').setAttribute('data-edit-category', categoryId);
                        
                        // Show popup
                        document.getElementById('menu-popup').style.display = 'flex';

                        // Scroll ke atas popup setelah ditampilkan
                        setTimeout(() => {
                            const popupContent = document.querySelector('#menu-popup .popup-content');
                            if (popupContent) {
                                popupContent.scrollTop = 0;
                            }
                        }, 100);
                    }
                })
                .catch(error => {
                    console.error('Error loading menu item:', error);
                    alert('Gagal memuat data menu.');
                });
        }
        
        
        // Modifikasi fungsi saveMenu() untuk menggunakan gambar asli jika tidak ada gambar baru
        async function saveMenu() {
            const name = document.getElementById('menu-name').value;
            const price = parseInt(document.getElementById('menu-price').value);
            const description = document.getElementById('menu-description').value;
            const categoryId = document.getElementById('menu-category').value;
            const status = document.getElementById('menu-status').checked ? 'active' : 'inactive';

            // Validasi input
            if (!name || !price || !description || !categoryId) {
                alert('Harap isi semua field yang diperlukan.');
                return;
            }

            // Prepare menu data
            const menuData = {
                name,
                price,
                description,
                category_id: categoryId,
                status
            };

            // Handle image upload - HANYA jika ada file baru
            if (currentImageFile) {
                try {
                    const base64Image = await fileToBase64(currentImageFile);
                    menuData.image = base64Image;
                } catch (error) {
                    console.error('Error converting image:', error);
                    alert('Gagal mengkonversi gambar. Silakan coba lagi.');
                    return;
                }
            } else {
                // Jika tidak ada gambar baru, gunakan gambar yang sudah ada
                const originalImage = document.getElementById('menu-popup').getAttribute('data-original-image');
                if (originalImage && originalImage !== 'https://via.placeholder.com/150?text=Pratinjau') {
                    menuData.image = originalImage;
                } else {
                    // Fallback ke gambar default jika tidak ada gambar asli
                    menuData.image = 'https://via.placeholder.com/150x200?text=Menu+Default';
                }
            }

            // Check if editing existing menu
            const editId = document.getElementById('menu-popup').getAttribute('data-edit-id');
            if (editId) {
                menuData.id = parseInt(editId);
            } else {
                // Generate new ID for new menu
                menuData.id = Date.now();
            }

            // Save to server
            fetch('../api.php?action=save_menu', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(menuData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Menu berhasil disimpan!');
                    hideMenuPopup();
                    // Reload current category
                    const currentCategory = document.querySelector('.category-tab.active').getAttribute('data-category');
                    loadMenuByCategory(currentCategory);
                    
                    // Reset currentImageFile setelah berhasil disimpan
                    currentImageFile = null;
                } else {
                    alert('Gagal menyimpan menu: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error saving menu:', error);
                alert('Terjadi kesalahan saat menyimpan menu.');
            });
        }
        
        // Delete menu
        function deleteMenu(menuId, category) {
            if (confirm('Apakah Anda yakin ingin menghapus menu ini?')) {
                fetch('../api.php?action=delete_menu_item', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: menuId, category: category })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Menu berhasil dihapus!');
                        // Reload current category
                        loadMenuByCategory(category);
                    } else {
                        alert('Gagal menghapus menu: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error deleting menu:', error);
                    alert('Terjadi kesalahan saat menghapus menu.');
                });
            }
        }
        
        // Variabel global untuk menyimpan semua pesanan
        let allOrders = [];
        
        // Fungsi untuk memuat data pesanan
        function loadOrders() {
            fetch('../api.php?action=get_all_orders')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Pastikan data.orders adalah array
                        allOrders = Array.isArray(data.orders) ? data.orders : [];
                        applyFilters();
                    } else {
                        console.error('Gagal memuat pesanan:', data.message);
                        document.getElementById('orders-table-body').innerHTML = 
                            '<tr><td colspan="7" style="text-align: center; color: #888;">Gagal memuat data pesanan.</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading orders:', error);
                    document.getElementById('orders-table-body').innerHTML = 
                        '<tr><td colspan="7" style="text-align: center; color: #888;">Terjadi kesalahan saat memuat pesanan.</td></tr>';
                });
        }
        
        // Fungsi untuk menerapkan filter
        function applyFilters() {
            const statusFilter = document.getElementById('filter-status').value;
            const dateFilter = document.getElementById('filter-date').value;
            const searchFilter = document.getElementById('search-order').value.toLowerCase();
            
            // Filter data
            let filteredOrders = allOrders;
            
            // Filter berdasarkan status
            if (statusFilter !== 'all') {
                filteredOrders = filteredOrders.filter(order => order.status === statusFilter);
            }
            
            // Filter berdasarkan tanggal
            if (dateFilter) {
                filteredOrders = filteredOrders.filter(order => {
                    const orderDate = new Date(order.created_at).toISOString().split('T')[0];
                    return orderDate === dateFilter;
                });
            }
            
            // Filter berdasarkan pencarian
            if (searchFilter) {
                filteredOrders = filteredOrders.filter(order => 
                    order.id.toLowerCase().includes(searchFilter) || 
                    order.customer.name.toLowerCase().includes(searchFilter)
                );
            }
            
            // Render hasil filter
            renderOrders(filteredOrders);
        }

        // Fungsi untuk menghapus semua filter
        function clearFilters() {
            // Reset semua input filter ke nilai default
            document.getElementById('filter-status').value = 'all';
            document.getElementById('filter-date').value = '';
            document.getElementById('search-order').value = '';
            
            // Tampilkan semua pesanan tanpa filter
            renderOrders(allOrders);
        }
        
        // Fungsi untuk toggle filter di mobile
        function toggleFilters() {
            const filterContainer = document.getElementById('filter-container');
            const toggleText = document.getElementById('filter-toggle-text');
            
            filterContainer.classList.toggle('filter-expanded');
            
            if (filterContainer.classList.contains('filter-expanded')) {
                toggleText.textContent = 'Sembunyikan Filter';
            } else {
                toggleText.textContent = 'Tampilkan Filter';
            }
        }

        // Fungsi untuk merender data pesanan ke dalam tabel
        function renderOrders(orders) {
            const tbody = document.getElementById('orders-table-body');
            tbody.innerHTML = '';
            
            if (orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #888;">Tidak ada pesanan yang sesuai dengan filter.</td></tr>';
                return;
            }
            
            // Urutkan pesanan berdasarkan tanggal (terbaru pertama)
            orders.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            
            orders.forEach(order => {
                const row = document.createElement('tr');
                
                // Format tanggal
                const orderDate = new Date(order.created_at);
                const formattedDate = orderDate.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                // Buat ID yang lebih ringkas
                const shortId = order.id.length > 15 
                    ? `ORD_${order.id.split('_')[1]}_${order.id.slice(-4)}` 
                    : order.id;
                
                // Hitung total item
                const totalItems = order.items.reduce((sum, item) => sum + item.quantity, 0);
                
                // Format status dengan badge
                let statusClass = '';
                let statusText = '';
                
                switch(order.status) {
                    case 'pending':
                        statusClass = 'status-new';
                        statusText = 'Order Baru';
                        break;
                    case 'processing':
                        statusClass = 'status-processing';
                        statusText = 'Proses Order';
                        break;
                    case 'delivering':
                        statusClass = 'status-delivering';
                        statusText = 'Kirim Order';
                        break;
                    case 'completed':
                        statusClass = 'status-completed';
                        statusText = 'Order Selesai';
                        break;
                    case 'cancelled':
                        statusClass = 'status-cancelled';
                        statusText = 'Batalkan Order';
                        break;
                    default:
                        statusClass = 'status-new';
                        statusText = order.status;
                }
                
                row.innerHTML = `
                    <td title="${order.id}">${shortId}</td>
                    <td>${formattedDate}</td>
                    <td>${order.customer.name}</td>
                    <td>${totalItems} item</td>
                    <td>Rp ${order.order_details.total.toLocaleString('id-ID')}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>
                        <button class="btn btn-primary" onclick="viewOrderDetails('${order.id}')">Lihat</button>
                        <select class="status-select" onchange="updateOrderStatus('${order.id}', this.value)">
                            <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Order Baru</option>
                            <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Proses Order</option>
                            <option value="delivering" ${order.status === 'delivering' ? 'selected' : ''}>Kirim Order</option>
                            <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>Order Selesai</option>
                            <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Batalkan Order</option>
                        </select>
                    </td>
                `;
                
                tbody.appendChild(row);
            });
        }
        
        // Fungsi untuk melihat detail pesanan
        function viewOrderDetails(orderId) {
            const order = allOrders.find(o => o.id === orderId);
            if (order) {
                showOrderDetails(order);
            } else {
                alert('Pesanan tidak ditemukan.');
            }
        }

        // ===== FUNGSI KONVERSI DATA MENTAH KONSUMEN =====
        function extractCustomerCoordinates(customerData) {
            try {
                // Cek jika data memiliki struktur location {lat, lng}
                if (customerData.location && customerData.location.lat !== undefined && customerData.location.lng !== undefined) {
                    return {
                        latitude: parseFloat(customerData.location.lat),
                        longitude: parseFloat(customerData.location.lng),
                        source: 'location_object'
                    };
                }
                
                // Cek jika data memiliki latitude dan longitude langsung
                if (customerData.latitude !== undefined && customerData.longitude !== undefined) {
                    return {
                        latitude: parseFloat(customerData.latitude),
                        longitude: parseFloat(customerData.longitude),
                        source: 'direct_properties'
                    };
                }
                
                // Cek jika data memiliki lat dan lng (tanpa location object)
                if (customerData.lat !== undefined && customerData.lng !== undefined) {
                    return {
                        latitude: parseFloat(customerData.lat),
                        longitude: parseFloat(customerData.lng),
                        source: 'lat_lng_properties'
                    };
                }
                
                // Untuk data mentah dari gambar yang Anda berikan
                if (customerData.location && typeof customerData.location === 'object') {
                    const location = customerData.location;
                    if (location.lat !== undefined && location.lng !== undefined) {
                        return {
                            latitude: parseFloat(location.lat),
                            longitude: parseFloat(location.lng),
                            source: 'nested_location'
                        };
                    }
                }
                
                console.warn('Koordinat tidak ditemukan dalam data konsumen:', customerData);
                return null;
                
            } catch (error) {
                console.error('Error extracting coordinates:', error, customerData);
                return null;
            }
        }

        // ===== FUNGSI UNTUK MENDAPATKAN KOORDINAT DARI ORDER =====
        function getOrderCoordinates(order) {
            // Prioritaskan dari data customer
            if (order.customer) {
                const customerCoords = extractCustomerCoordinates(order.customer);
                if (customerCoords) return customerCoords;
            }
            
            // Fallback: cek di root level order
            if (order.latitude !== undefined && order.longitude !== undefined) {
                return {
                    latitude: parseFloat(order.latitude),
                    longitude: parseFloat(order.longitude),
                    source: 'order_root'
                };
            }
            
            // Fallback: cek di order.customer_location
            if (order.customer_location) {
                const locationCoords = extractCustomerCoordinates(order.customer_location);
                if (locationCoords) return locationCoords;
            }
            
            return null;
        }

        // Variabel global untuk menyimpan instance map
        let orderMap = null;

        // Fungsi untuk inisialisasi mini map
        function initOrderMap(lat, lng, customerName) {
            try {
                // Hapus map sebelumnya jika ada
                if (orderMap) {
                    orderMap.remove();
                    orderMap = null;
                }
                
                const mapElement = document.getElementById('order-mini-map');
                if (!mapElement) {
                    console.error('Element peta tidak ditemukan');
                    return;
                }
                
                // Pastikan element punya height
                mapElement.style.height = '250px';
                
                // Inisialisasi peta
                orderMap = L.map('order-mini-map').setView([lat, lng], 15);
                
                // Tambahkan tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(orderMap);
                
                // Tambahkan marker
                const marker = L.marker([lat, lng]).addTo(orderMap);
                marker.bindPopup(`
                    <b>Lokasi ${customerName}</b><br>
                    📍 Lat: ${lat.toFixed(6)}<br>
                    📍 Lng: ${lng.toFixed(6)}
                `).openPopup();
                
                // Trigger resize
                setTimeout(() => {
                    if (orderMap) orderMap.invalidateSize();
                }, 50);
                
            } catch (error) {
                console.error('Error initializing map:', error);
                document.getElementById('order-map-container').style.display = 'none';
            }
        }
        
        // Fungsi untuk menampilkan detail pesanan
        function showOrderDetails(order) {
            const contentDiv = document.getElementById('order-details-content');
            const actionButtonsDiv = document.getElementById('order-action-buttons');
            const mapContainer = document.getElementById('order-map-container');
            
            // Format tanggal
            const orderDate = new Date(order.created_at);
            const formattedDate = orderDate.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            // Format status
            let statusText = '';
            switch(order.status) {
                case 'pending': statusText = 'Order Baru'; break;
                case 'processing': statusText = 'Proses Order'; break;
                case 'delivering': statusText = 'Sedang Diantar'; break;
                case 'completed': statusText = 'Order Selesai'; break;
                case 'cancelled': statusText = 'Batalkan Order'; break;
                default: statusText = order.status;
            }
            
            // Hitung subtotal
            const subtotal = order.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            // Hitung pajak dan biaya layanan
            const tax = order.order_details.tax_amount || 0;
            const serviceFee = order.order_details.service_fee || 0;
            const deliveryFee = order.order_details.delivery_fee || 0;
            
            // Render detail pesanan
            contentDiv.innerHTML = `
                <div class="order-detail-section">
                    <h3>Informasi Pesanan</h3>
                    <div class="detail-row">
                        <span class="detail-label">ID Pesanan:</span>
                        <span class="detail-value">${order.id}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal:</span>
                        <span class="detail-value">${formattedDate}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value status-badge status-${order.status}">${statusText}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Metode Pembayaran:</span>
                        <span class="detail-value">${order.payment_method || 'Transfer Bank'}</span>
                    </div>
                </div>
                
                <div class="order-detail-section">
                    <h3>Informasi Pelanggan</h3>
                    <div class="detail-row">
                        <span class="detail-label">Nama:</span>
                        <span class="detail-value">${order.customer.name}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Telepon:</span>
                        <span class="detail-value">${order.customer.phone}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Alamat:</span>
                        <span class="detail-value">${order.customer.address}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Catatan:</span>
                        <span class="detail-value">${order.customer.notes || 'Tidak ada catatan'}</span>
                    </div>
                </div>
                
                <div class="order-detail-section">
                    <h3>Detail Pesanan</h3>
                    <table class="order-items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${order.items.map(item => `
                                <tr>
                                    <td>${item.name}</td>
                                    <td>${item.quantity}</td>
                                    <td>Rp ${item.price.toLocaleString('id-ID')}</td>
                                    <td>Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    
                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>Rp ${subtotal.toLocaleString('id-ID')}</span>
                        </div>
                        <div class="summary-row">
                            <span>Pajak:</span>
                            <span>Rp ${tax.toLocaleString('id-ID')}</span>
                        </div>
                        <div class="summary-row">
                            <span>Biaya Layanan:</span>
                            <span>Rp ${serviceFee.toLocaleString('id-ID')}</span>
                        </div>
                        <div class="summary-row">
                            <span>Ongkos Kirim:</span>
                            <span>Rp ${deliveryFee.toLocaleString('id-ID')}</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span>Rp ${order.order_details.total.toLocaleString('id-ID')}</span>
                        </div>
                    </div>
                </div>
            `;
            
            // ===== PENGGUNAAN KODE KONVERSI =====
            console.log('Data order mentah:', order); // Untuk debugging
            
            const coordinates = getOrderCoordinates(order);
            
            if (coordinates) {
                console.log('Koordinat ditemukan:', coordinates);
                mapContainer.style.display = 'block';
                
                setTimeout(() => {
                    initOrderMap(
                        coordinates.latitude, 
                        coordinates.longitude, 
                        order.customer?.name || 'Konsumen'
                    );
                }, 100);
            } else {
                console.warn('Tidak ada koordinat yang dapat ditemukan untuk order:', order.id);
                mapContainer.style.display = 'none';
                
                // Tampilkan pesan ke user (opsional)
                const noMapMessage = document.createElement('div');
                noMapMessage.style.textAlign = 'center';
                noMapMessage.style.color = '#888';
                noMapMessage.style.marginTop = '10px';
                noMapMessage.textContent = 'Peta tidak tersedia - koordinat lokasi tidak ditemukan';
                mapContainer.appendChild(noMapMessage);
            }
            
            // Tampilkan tombol aksi berdasarkan status
            let actionButtons = '';
            
            switch(order.status) {
                case 'pending':
                    actionButtons = `
                        <button class="btn btn-primary" onclick="updateOrderStatus('${order.id}', 'processing')">Proses Order</button>
                        <div class="print-dropdown">
                            <button class="btn btn-secondary">Cetak ▼</button>
                            <div class="print-options">
                                <button onclick="printOrder('${order.id}', 'thermal')">Struk Thermal</button>
                                <button onclick="printOrder('${order.id}', 'standard')">Invoice Standard</button>
                            </div>
                        </div>
                        <button class="btn btn-danger" onclick="updateOrderStatus('${order.id}', 'cancelled')">Batalkan Order</button>
                        <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    `;
                    break;
                case 'processing':
                    actionButtons = `
                        <button class="btn btn-primary" onclick="updateOrderStatus('${order.id}', 'delivering')">Kirim Order</button>
                        <div class="print-dropdown">
                            <button class="btn btn-secondary">Cetak ▼</button>
                            <div class="print-options">
                                <button onclick="printOrder('${order.id}', 'thermal')">Struk Thermal</button>
                                <button onclick="printOrder('${order.id}', 'standard')">Invoice Standard</button>
                            </div>
                        </div>
                        <button class="btn btn-danger" onclick="updateOrderStatus('${order.id}', 'cancelled')">Batalkan Order</button>
                        <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    `;
                    break;
                case 'delivering':
                    actionButtons = `
                        <button class="btn btn-success" onclick="updateOrderStatus('${order.id}', 'completed')">Order Selesai</button>
                        <div class="print-dropdown">
                            <button class="btn btn-secondary">Cetak ▼</button>
                            <div class="print-options">
                                <button onclick="printOrder('${order.id}', 'thermal')">Struk Thermal</button>
                                <button onclick="printOrder('${order.id}', 'standard')">Invoice Standard</button>
                            </div>
                        </div>
                        <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    `;
                    break;
                case 'completed':
                    actionButtons = `
                    <div class="print-dropdown">
                    <button class="btn btn-secondary">Cetak ▼</button>
                        <div class="print-options">
                            <button onclick="printOrder('${order.id}', 'thermal')">Struk Thermal</button>
                            <button onclick="printOrder('${order.id}', 'standard')">Invoice Standard</button>
                        </div>
                    </div>
                        <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    `;
                    break;
                case 'cancelled':
                    actionButtons = `                        
                        <button class="popup-close" onclick="hideOrderDetails()">&times;</button>
                    `;
                    break;
                    
            }
            
            actionButtonsDiv.innerHTML = actionButtons;
            
            // Tampilkan popup
            document.getElementById('order-details-popup').style.display = 'flex';
        }
        
        // Fungsi untuk menyembunyikan detail pesanan
        function hideOrderDetails() {
            document.getElementById('order-details-popup').style.display = 'none';
        }
        
        // Fungsi untuk mengupdate status pesanan
        function updateOrderStatus(orderId, newStatus) {
            if (confirm(`Apakah Anda yakin ingin mengubah status pesanan ini menjadi ${newStatus}?`)) {
                fetch('../api.php?action=update_order_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        order_id: orderId,
                        status: newStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Status pesanan berhasil diperbarui!');
                        // Perbarui data pesanan lokal
                        const orderIndex = allOrders.findIndex(o => o.id === orderId);
                        if (orderIndex !== -1) {
                            allOrders[orderIndex].status = newStatus;
                        }
                        // Perbarui tampilan
                        applyFilters();
                        // Tutup popup detail jika terbuka
                        hideOrderDetails();
                    } else {
                        alert('Gagal memperbarui status: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error updating order status:', error);
                    alert('Terjadi kesalahan saat memperbarui status pesanan.');
                });
            }
        }
        
        function printOrder(orderId) {
            const order = allOrders.find(o => o.id === orderId);
            if (!order) {
                alert('Pesanan tidak ditemukan.');
                return;
            }

            // Ambil data toko dari server
            fetch('../api.php?action=get_shop_settings')
                .then(response => response.json())
                .then(shopData => {
                    // Pastikan shopData adalah array dan ambil elemen pertama
                    if (Array.isArray(shopData) && shopData.length > 0) {
                        shopData = shopData[0];
                    }

                    // Buat instance jsPDF dengan format struk (80mm width)
                    const doc = new jsPDF({
                        orientation: 'portrait',
                        unit: 'mm',
                        format: [80, 300] // Lebar standar struk 80mm
                    });

                    // Set font monospace untuk alignment yang tepat
                    doc.setFont("courier", "normal");
                    
                    // Margin dan pengaturan
                    const margin = 2;
                    let yPos = margin;
                    const maxWidth = 70; // Lebar maksimum konten
                    
                    // Header struk
                    doc.setFontSize(9);
                    doc.setFont(undefined, 'bold');

                    yPos += 5;
                    doc.text(shopData.name || 'WARUNG KULINER', margin, yPos, { align: 'left', maxWidth: maxWidth});
                    yPos += 5;
                    
                    doc.setFontSize(7);
                    doc.setFont(undefined, 'normal');
                    doc.text(shopData.address || 'Alamat toko', margin, yPos, { align: 'left', maxWidth: maxWidth });
                    yPos += 4;
                    doc.text(shopData.phone || 'Telp: -', margin, yPos, { align: 'left' });
                    yPos += 4;
                    
                    // Garis pemisah
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 4;
                    
                    // Informasi pesanan
                    doc.setFont(undefined, 'bold');
                    doc.text('STRUK PEMBAYARAN', margin, yPos, { align: 'left' });
                    yPos += 4;
                    
                    doc.setFont(undefined, 'normal');
                    doc.text(`ID: ${order.id}`, margin, yPos);
                    yPos += 4;
                    doc.text(`Tgl: ${new Date(order.created_at).toLocaleDateString('id-ID')}`, margin, yPos);
                    yPos += 4;
                    doc.text(`Konsumen: ${order.customer.name}`, margin, yPos);
                    yPos += 4;
                    doc.text(`Konsumen: ${order.customer.phone}`, margin, yPos);
                    yPos += 4;
                    doc.text(`Alamat: ${order.customer.address}`, margin, yPos);
                    yPos += 4;
                    doc.text(`Catatan: ${order.customer.notes}`, margin, yPos);
                    yPos += 6;
                    
                    // Garis pemisah
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 4;
                    
                    // Header items
                    doc.setFont(undefined, 'bold');
                    doc.text('ITEM', margin, yPos);
                    doc.text('QTY', margin + 45, yPos);
                    doc.text('SUB', margin + 65, yPos, { align: 'right' });
                    yPos += 4;
                    
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 4;
                    
                    // Items
                    doc.setFont(undefined, 'normal');
                    order.items.forEach(item => {
                        // Nama item (bisa dipotong jika terlalu panjang)
                        const itemName = item.name.length > 20 ? item.name.substring(0, 17) + '...' : item.name;
                        doc.text(itemName, margin, yPos, { maxWidth: 40 });
                        
                        // Quantity dan subtotal
                        doc.text(item.quantity.toString(), margin + 45, yPos);
                        doc.text(`Rp ${(item.price * item.quantity).toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                        
                        yPos += 4;
                        
                        // Jika hampir mencapai batas halaman, tambahkan halaman baru
                        if (yPos > 270) {
                            doc.addPage();
                            yPos = margin;
                        }
                    });
                    
                    yPos += 4;
                    
                    // Garis pemisah
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 4;
                    
                    // Total dan pembayaran
                    doc.setFont(undefined, 'bold');
                    doc.text('SUB TOTAL:', margin, yPos);
                    const subtotal = order.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                    doc.text(`Rp ${subtotal.toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                    yPos += 4;
                    
                    // Tampilkan pajak meski 0
                    doc.text(`PAJAK:`, margin, yPos);
                    doc.text(`Rp ${order.order_details.tax_amount.toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                    yPos += 4;

                    // Tampilkan biaya layanan meski 0
                    doc.text('BIAYA LAYANAN:', margin, yPos);
                    doc.text(`Rp ${order.order_details.service_fee.toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                    yPos += 4;

                    // Tampilkan ongkos kirim meski 0
                    doc.text('ONGKOS KIRIM:', margin, yPos);
                    doc.text(`Rp ${order.order_details.delivery_fee.toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                    yPos += 4;
                    
                    doc.text('TOTAL:', margin, yPos);
                    doc.text(`Rp ${order.order_details.total.toLocaleString('id-ID')}`, margin + 65, yPos, { align: 'right' });
                    yPos += 6;
                    
                    // Garis pemisah ganda
                    doc.setLineWidth(0.2);
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 1;
                    doc.line(margin, yPos, margin + maxWidth, yPos);
                    yPos += 4;
                    
                    // Footer
                    doc.setFont(undefined, 'normal');
                    doc.setFontSize(7);
                    doc.text('Terima kasih atas kunjungan Anda', margin, yPos, { align: 'left' });
                    yPos += 3;
                    doc.text('Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan', margin, yPos, { align: 'left', maxWidth: maxWidth });
                    yPos += 8;                                      
                    
                    // Simpan PDF dengan nama yang sesuai
                    const fileName = `struk-${order.id}.pdf`;
                    
                    // Untuk printer Bluetooth, simpan lalu buka dialog print
                    doc.save(fileName);
                    
                    // Opsional: Auto-print jika didukung browser
                    try {
                        const pdfBlob = doc.output('blob');
                        const pdfUrl = URL.createObjectURL(pdfBlob);
                        
                        // Buka di tab baru untuk print otomatis
                        const printWindow = window.open(pdfUrl, '_blank');
                        setTimeout(() => {
                            printWindow.print();
                            // Optional: Tutup window setelah print
                            // setTimeout(() => printWindow.close(), 500);
                        }, 500);
                    } catch (e) {
                        console.log('Auto-print tidak didukung:', e);
                    }
                })
                .catch(error => {
                    console.error('Error loading shop settings:', error);
                    alert('Terjadi kesalahan saat memuat data toko untuk struk.');
                });
        }        

        // Fungsi untuk toggle tombol backup - DIPERBAIKI
        function toggleBackupButtons() {
            const buttonsContainer = document.getElementById('backup-buttons-container');
            const toggleText = document.getElementById('backup-toggle-text');
            
            if (buttonsContainer) {
                buttonsContainer.classList.toggle('filter-expanded');
                
                if (buttonsContainer.classList.contains('filter-expanded')) {
                    toggleText.textContent = 'Sembunyikan Tombol Backup';
                } else {
                    toggleText.textContent = 'Tampilkan Tombol Backup';
                }
            }
        }

        function createBackup(type) {
            // Jika type adalah 'all', buat backup untuk semua tipe
            if (type === 'all') {
                const backupTypes = ['settings', 'categories', 'menu', 'orders', 'payment'];
                let completed = 0;
                
                backupTypes.forEach(backupType => {
                    fetch(`../api.php?action=create_backup&type=${backupType}`)
                        .then(response => response.json())
                        .then(data => {
                            completed++;
                            if (data.success) {
                                console.log(`Backup ${backupType} berhasil: ${data.filename}`);
                            } else {
                                console.error(`Gagal backup ${backupType}: ${data.message}`);
                            }
                            
                            if (completed === backupTypes.length) {
                                alert('Backup semua data selesai!');
                                loadBackups();
                            }
                        })
                        .catch(error => {
                            console.error(`Error creating ${backupType} backup:`, error);
                            completed++;
                        });
                });
                return;
            }
            
            // Backup untuk tipe tertentu
            fetch(`../api.php?action=create_backup&type=${type}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Backup ${type} berhasil dibuat: ${data.filename}`);
                        loadBackups();
                    } else {
                        alert(`Gagal membuat backup: ${data.message}`);
                    }
                })
                .catch(error => {
                    console.error('Error creating backup:', error);
                    alert('Terjadi kesalahan saat membuat backup.');
                });
        }

        // Modifikasi fungsi loadBackups untuk menangani kategori dengan benar
        function loadBackups() {
            fetch('../api.php?action=list_backups')
                .then(response => response.json())
                .then(data => {
                    console.log('Data backup dari server:', data); // Untuk debugging
                    
                    // Pastikan data untuk setiap tipe ada, jika tidak gunakan array kosong
                    renderBackupList('settings', data.settings || []);
                    renderBackupList('categories', data.categories || []);
                    renderBackupList('menu', data.menu || []);
                    renderBackupList('orders', data.orders || []);                   
                    renderBackupList('payment', data.payment || []);
                })
                .catch(error => {
                    console.error('Error loading backups:', error);
                    // Tetap render list kosong jika error
                    renderBackupList('settings', []);
                    renderBackupList('categories', []);
                    renderBackupList('menu', []);
                    renderBackupList('orders', []);
                    renderBackupList('payment', []);
                });
        }

        // Fungsi untuk menyesuaikan posisi sticky header
        function adjustStickyHeaderPosition() {
            if (window.innerWidth <= 768) {
                // Untuk mobile
                const filterHeader = document.querySelector('.orders-management-sticky-header');
                if (filterHeader) {
                    const filterHeight = filterHeader.offsetHeight;
                    document.querySelectorAll('.orders-table thead, .orders-table th').forEach(el => {
                        el.style.top = filterHeight + 'px';
                    });
                }
            } else {
                // Untuk desktop
                document.querySelectorAll('.orders-table thead, .orders-table th').forEach(el => {
                    el.style.top = '0';
                });
            }
        }

        // Panggil saat load dan resize
        window.addEventListener('load', adjustStickyHeaderPosition);
        window.addEventListener('resize', adjustStickyHeaderPosition);

        // Perbaikan fungsi renderBackupList untuk menangani data dengan benar
        function renderBackupList(type, backups) {
            const container = document.getElementById(`backup-list-${type}`);
            if (!container) {
                console.error(`Container backup-list-${type} tidak ditemukan`);
                return;
            }
            
            container.innerHTML = '';
            
            // Debug: Tampilkan data yang diterima
            console.log(`Backup ${type}:`, backups);
            
            if (!backups || backups.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: #888; padding: 1rem;">Tidak ada backup.</p>';
                return;
            }
            
            // Pastikan backups adalah array
            if (!Array.isArray(backups)) {
                console.error(`Data backup ${type} bukan array:`, backups);
                container.innerHTML = '<p style="text-align: center; color: #888; padding: 1rem;">Format data backup tidak valid.</p>';
                return;
            }
            
            backups.forEach(backup => {
                // Pastikan backup memiliki properti yang diperlukan
                if (!backup.filename || !backup.created) {
                    console.warn(`Data backup ${type} tidak lengkap:`, backup);
                    return;
                }
                
                const backupItem = document.createElement('div');
                backupItem.className = 'backup-item';
                
                const createdDate = new Date(backup.created * 1000);
                const formattedDate = createdDate.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                const sizeKB = Math.round(backup.size / 1024);
                
                backupItem.innerHTML = `
                    <input type="checkbox" class="backup-checkbox" data-filename="${backup.filename}" data-type="${type}">
                    <div class="backup-info">
                        <div class="backup-filename">${backup.filename}</div>
                        <div class="backup-details">Dibuat: ${formattedDate} | Ukuran: ${sizeKB} KB</div>
                    </div>                   
                `;
                
                container.appendChild(backupItem);
            });
            
            // Tambahkan event listener untuk checkbox
            container.querySelectorAll('.backup-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateBackupActionsVisibility();
                });
            });
        }
        
        // Fungsi untuk memperbarui visibilitas tombol aksi backup
        function updateBackupActionsVisibility() {
            const hasSelected = document.querySelectorAll('.backup-checkbox:checked').length > 0;
            document.getElementById('backup-actions').style.display = hasSelected ? 'flex' : 'none';
        }

        // Fungsi untuk restore backup yang dipilih - DIPERBAIKI
        function restoreSelectedBackups() {
            const selectedBackups = document.querySelectorAll('.backup-checkbox:checked');
            
            if (selectedBackups.length === 0) {
                alert('Pilih setidaknya satu backup untuk direstore.');
                return;
            }
            
            if (selectedBackups.length > 1) {
                alert('Hanya dapat merestore satu backup sekaligus.');
                return;
            }
            
            const backup = selectedBackups[0];
            const filename = backup.getAttribute('data-filename');
            const type = backup.getAttribute('data-type');
            
            if (confirm(`Apakah Anda yakin ingin merestore backup ${filename}? Data ${type} saat ini akan diganti.`)) {
                fetch('../api.php?action=restore_backup', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ filename: filename })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Backup berhasil direstore!');
                        // Uncheck semua checkbox
                        document.querySelectorAll('.backup-checkbox').forEach(cb => cb.checked = false);
                        updateBackupActionsVisibility();
                        
                        // HAPUS ALERT ERROR YANG MUNCUL SETELAH INI
                        // Refresh halaman jika restore berhasil untuk memuat data terbaru
                        setTimeout(() => {
                            location.reload();
                        }, 500);
                    } else {
                        // TAMPILKAN HANYA SALAH SATU ALERT, BUKAN KEDUANYA
                        alert(`Gagal merestore backup: ${data.message}`);
                    }
                })
                .catch(error => {
                    console.error('Error restoring backup:', error);
                    // HAPUS ALERT INI AGAR TIDAK MUNCUL BERSAMAAN DENGAN ALERT SUKSES
                    // alert('Terjadi kesalahan saat merestore backup.');
                });
            }
        }

        // Fungsi untuk menghapus backup yang dipilih
        function deleteSelectedBackups() {
            const selectedBackups = document.querySelectorAll('.backup-checkbox:checked');
            
            if (selectedBackups.length === 0) {
                alert('Pilih setidaknya satu backup untuk dihapus.');
                return;
            }
            
            const filenames = Array.from(selectedBackups).map(backup => backup.getAttribute('data-filename'));
            
            if (confirm(`Apakah Anda yakin ingin menghapus ${filenames.length} backup?`)) {
                // Hapus satu per satu
                const deletePromises = filenames.map(filename => {
                    return fetch('../api.php?action=delete_backup', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ filename: filename })
                    })
                    .then(response => response.json());
                });
                
                Promise.all(deletePromises)
                    .then(results => {
                        const successCount = results.filter(r => r.success).length;
                        alert(`Berhasil menghapus ${successCount} dari ${filenames.length} backup.`);
                        
                        // Reload daftar backup
                        loadBackups();
                        updateBackupActionsVisibility();
                    })
                    .catch(error => {
                        console.error('Error deleting backups:', error);                        
                    });
            }
        }
                             
        // Fungsi untuk mendownload backup
        function downloadBackup(filename) {
            // Membuka link download di tab baru
            window.open(`../api.php?action=download_backup&filename=${encodeURIComponent(filename)}`, '_blank');
        }

        // Fungsi untuk mendownload semua backup yang dipilih
        function downloadSelectedBackups() {
            const selectedBackups = document.querySelectorAll('.backup-checkbox:checked');
            
            if (selectedBackups.length === 0) {
                alert('Pilih setidaknya satu backup untuk didownload.');
                return;
            }
            
            // Download masing-masing backup
            selectedBackups.forEach(backup => {
                const filename = backup.getAttribute('data-filename');
                downloadBackup(filename);
            });
            
            
            // Tampilkan notifikasi
            setTimeout(() => {
                alert(`Sedang mendownload ${selectedBackups.length} file backup.`);
            }, 500);
        }

        // Modifikasi fungsi downloadAllBackups untuk settings
        function downloadAllBackups(type) {
            if (type === 'all') {
                // Download semua tipe backup
                downloadAllBackups('settings');
                downloadAllBackups('menu');
                downloadAllBackups('orders');                
                downloadAllBackups('payment');
                return;
            }
            
            window.open(`../api.php?action=download_all_backups&type=${type}`, '_blank');
        }
        
        // Variabel global untuk menyimpan file QR code
        let currentQRFile = null;

        // Fungsi untuk menampilkan form tambah metode pembayaran
        function showAddPaymentForm() {
            document.getElementById('payment-popup-title').textContent = 'Tambah Metode Pembayaran';
            
            // Reset form
            document.getElementById('payment-type').value = 'bank';
            document.getElementById('bank-name').value = '';
            document.getElementById('ewallet-name').value = 'DANA';
            document.getElementById('account-number').value = '';
            document.getElementById('account-name').value = '';
            document.getElementById('payment-status').checked = true;
            document.getElementById('payment-qr-preview').src = '../images/qr-default.png';
            
            // Tampilkan field yang sesuai
            toggleBankFields();
            
            // Reset state edit
            document.getElementById('payment-popup').removeAttribute('data-edit-id');
            
            // Tampilkan popup
            document.getElementById('payment-popup').style.display = 'flex';
            
            // Reset file
            currentQRFile = null;
        }

        // Fungsi untuk menyembunyikan popup pembayaran
        function hidePaymentPopup() {
            document.getElementById('payment-popup').style.display = 'none';
        }

        // Fungsi untuk toggle field bank/ewallet
        function toggleBankFields() {
            const paymentType = document.getElementById('payment-type').value;
            
            if (paymentType === 'bank') {
                document.getElementById('bank-name-group').style.display = 'block';
                document.getElementById('ewallet-name-group').style.display = 'none';
            } else {
                document.getElementById('bank-name-group').style.display = 'none';
                document.getElementById('ewallet-name-group').style.display = 'block';
            }
        }

        // Event listener untuk upload QR code
        document.getElementById('payment-qr-upload').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                currentQRFile = file;
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('payment-qr-preview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Fungsi untuk memuat metode pembayaran        
        function loadPaymentMethods() {
            console.log('Loading payment methods from API...');
            fetch('../api.php?action=get_payment_methods')
                .then(response => response.json())
                .then(data => {
                    console.log('Payment methods API response:', data); // Debug
                    if (data.success && data.methods) {
                        renderPaymentMethods(data.methods);
                    } else {
                        console.error('Gagal memuat metode pembayaran:', data.message);
                        document.getElementById('payment-methods-list').innerHTML = 
                            '<p style="text-align: center; grid-column: 1 / -1; color: #888;">Gagal memuat metode pembayaran.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading payment methods:', error);
                    document.getElementById('payment-methods-list').innerHTML = 
                        '<p style="text-align: center; grid-column: 1 / -1; color: #888;">Terjadi kesalahan saat memuat metode pembayaran.</p>';
                });
        }
        
        // Fungsi untuk merender metode pembayaran
        function renderPaymentMethods(methods) {
            const container = document.getElementById('payment-methods-list');
            container.innerHTML = '';
            
            console.log('Rendering payment methods:', methods); // Debug
            
            if (!methods || methods.length === 0) {
                container.innerHTML = '<p style="text-align: center; grid-column: 1 / -1; color: #888;">Belum ada metode pembayaran. Klik "Tambah Metode Pembayaran" untuk menambahkan.</p>';
                return;
            }
            
            methods.forEach(method => {
                const isBank = method.type === 'bank';
                const methodName = isBank ? (method.bank_name || 'Bank') : (method.ewallet_name || 'E-Wallet');
                const methodElement = document.createElement('div');
                methodElement.className = 'payment-method';
                
                methodElement.innerHTML = `
                    <div class="payment-header">
                        <div class="payment-icon ${isBank ? 'bank-icon' : 'ewallet-icon'}">
                            ${methodName ? methodName.charAt(0) : 'P'}
                        </div>
                        <div class="payment-name">${methodName || 'Metode Pembayaran'}</div>
                        <span class="status-badge ${method.status === 'active' ? 'status-active' : 'status-inactive'}">
                            ${method.status === 'active' ? 'Aktif' : 'Nonaktif'}
                        </span>
                    </div>
                    
                    <div class="payment-details">
                        <div class="payment-detail-row">
                            <span class="payment-label">Tipe:</span>
                            <span class="payment-value">${isBank ? 'Transfer Bank' : 'Dompet Digital'}</span>
                        </div>
                        <div class="payment-detail-row">
                            <span class="payment-label">Nomor:</span>
                            <span class="payment-value">${method.account_number || '-'}</span>
                        </div>
                        <div class="payment-detail-row">
                            <span class="payment-label">Atas Nama:</span>
                            <span class="payment-value">${method.account_name || '-'}</span>
                        </div>
                    </div>
                    
                    ${method.qr_code ? `
                    <div class="payment-qr">
                        <img src="${method.qr_code}" alt="QR Code" style="max-width: 150px; height: auto;">
                    </div>
                    ` : ''}
                    
                    <div class="payment-actions">
                        <button class="btn btn-primary" onclick="editPaymentMethod('${method.id}')">Edit</button>
                        <button class="btn btn-delete" onclick="deletePaymentMethod('${method.id}')">Hapus</button>
                        <div class="toggle-container">
                            <span class="toggle-label">${method.status === 'active' ? 'Aktif' : 'Nonaktif'}</span>
                            <label class="toggle-switch">
                                <input type="checkbox" ${method.status === 'active' ? 'checked' : ''} 
                                    onchange="togglePaymentStatus('${method.id}', this.checked)">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                `;
                
                container.appendChild(methodElement);
            });
        }

        // Fungsi untuk menyimpan metode pembayaran
        async function savePaymentMethod() {
            const type = document.getElementById('payment-type').value;
            const bankName = type === 'bank' ? document.getElementById('bank-name').value : '';
            const ewalletName = type === 'ewallet' ? document.getElementById('ewallet-name').value : '';
            const accountNumber = document.getElementById('account-number').value;
            const accountName = document.getElementById('account-name').value;
            const status = document.getElementById('payment-status').checked ? 'active' : 'inactive';
            
            // Validasi input
            if ((type === 'bank' && !bankName) || (type === 'ewallet' && !ewalletName) || !accountNumber || !accountName) {
                alert('Harap isi semua field yang diperlukan.');
                return;
            }
            
            // Siapkan data pembayaran
            const paymentData = {
                type,
                bank_name: bankName,
                ewallet_name: ewalletName,
                account_number: accountNumber,
                account_name: accountName,
                status
            };
            
            // Cek jika sedang edit
            const editId = document.getElementById('payment-popup').getAttribute('data-edit-id');
            if (editId) {
                paymentData.id = editId;
            } else {
                // Generate ID baru
                paymentData.id = 'pay_' + Date.now();
            }
            
            // Handle QR code
            if (currentQRFile) {
                try {
                    const base64QR = await fileToBase64(currentQRFile);
                    paymentData.qr_code = base64QR;
                } catch (error) {
                    console.error('Error converting QR code:', error);
                    alert('Gagal mengkonversi QR code. Silakan coba lagi.');
                    return;
                }
            } else if (editId) {
                // Jika edit dan tidak ada file baru, pertahankan QR code yang ada
                const existingMethods = await fetch('../api.php?action=get_payment_methods')
                    .then(response => response.json());
                
                if (existingMethods.success) {
                    const existingMethod = existingMethods.methods.find(m => m.id === editId);
                    if (existingMethod && existingMethod.qr_code) {
                        paymentData.qr_code = existingMethod.qr_code;
                    }
                }
            }
            
            // Simpan ke server
            fetch('../api.php?action=save_payment_method', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(paymentData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Metode pembayaran berhasil disimpan!');
                    hidePaymentPopup();
                    loadPaymentMethods();
                } else {
                    alert('Gagal menyimpan metode pembayaran: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error saving payment method:', error);
                alert('Terjadi kesalahan saat menyimpan metode pembayaran.');
            });
        }

        // Fungsi untuk mengedit metode pembayaran
        function editPaymentMethod(paymentId) {
            fetch('../api.php?action=get_payment_methods')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const method = data.methods.find(m => m.id === paymentId);
                        if (method) {
                            // Isi form dengan data metode pembayaran
                            document.getElementById('payment-popup-title').textContent = 'Edit Metode Pembayaran';
                            document.getElementById('payment-type').value = method.type;
                            
                            if (method.type === 'bank') {
                                document.getElementById('bank-name').value = method.bank_name;
                            } else {
                                document.getElementById('ewallet-name').value = method.ewallet_name;
                            }
                            
                            document.getElementById('account-number').value = method.account_number;
                            document.getElementById('account-name').value = method.account_name;
                            document.getElementById('payment-status').checked = method.status === 'active';
                            
                            // Tampilkan QR code jika ada
                            if (method.qr_code) {
                                document.getElementById('payment-qr-preview').src = method.qr_code;
                            } else {
                                document.getElementById('payment-qr-preview').src = '../images/qr-default.png';
                            }
                            
                            // Tampilkan field yang sesuai
                            toggleBankFields();
                            
                            // Set state edit
                            document.getElementById('payment-popup').setAttribute('data-edit-id', paymentId);
                            
                            // Tampilkan popup
                            document.getElementById('payment-popup').style.display = 'flex';
                            
                            // Reset file
                            currentQRFile = null;
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading payment method:', error);
                    alert('Gagal memuat data metode pembayaran.');
                });
        }

        // Fungsi untuk menghapus metode pembayaran
        function deletePaymentMethod(paymentId) {
            if (confirm('Apakah Anda yakin ingin menghapus metode pembayaran ini?')) {
                fetch('../api.php?action=delete_payment_method', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: paymentId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Metode pembayaran berhasil dihapus!');
                        loadPaymentMethods();
                    } else {
                        alert('Gagal menghapus metode pembayaran: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error deleting payment method:', error);
                    alert('Terjadi kesalahan saat menghapus metode pembayaran.');
                });
            }
        }

        // Fungsi untuk mengubah status metode pembayaran
        function togglePaymentStatus(paymentId, isActive) {
            const status = isActive ? 'active' : 'inactive';
            const statusText = isActive ? 'mengaktifkan' : 'menonaktifkan';
            
            if (confirm(`Apakah Anda yakin ingin ${statusText} metode pembayaran ini?`)) {
                // Update UI langsung (optimistic update)
                updatePaymentStatusUI(paymentId, isActive);
                
                fetch('../api.php?action=toggle_payment_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        id: paymentId, 
                        status: status 
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Metode pembayaran berhasil ${statusText === 'mengaktifkan' ? 'diaktifkan' : 'dinonaktifkan'}!`);
                    } else {
                        alert('Gagal mengubah status metode pembayaran: ' + data.message);
                        // Kembalikan ke state semula jika gagal
                        updatePaymentStatusUI(paymentId, !isActive);
                    }
                })
                .catch(error => {
                    console.error('Error toggling payment status:', error);
                    alert('Terjadi kesalahan saat mengubah status metode pembayaran.');
                    // Kembalikan ke state semula jika error
                    updatePaymentStatusUI(paymentId, !isActive);
                });
            } else {
                // Jika user membatalkan, tidak perlu reload karena UI belum berubah
            }
        }

        // Fungsi baru untuk update UI langsung
        function updatePaymentStatusUI(paymentId, isActive) {
            const paymentElement = document.querySelector(`.payment-method:has([onchange*="${paymentId}"])`);
            if (paymentElement) {
                const toggleLabel = paymentElement.querySelector('.toggle-label');
                const toggleCheckbox = paymentElement.querySelector('input[type="checkbox"]');
                
                if (toggleLabel) {
                    toggleLabel.textContent = isActive ? 'Aktif' : 'Nonaktif';
                }
                if (toggleCheckbox) {
                    toggleCheckbox.checked = isActive;
                }
            }
        }        

        // Logout function
        function logout() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        }

        // Fungsi untuk toggle visibility password
        function togglePasswordVisibility(inputId, toggleElement) {
            const passwordInput = document.getElementById(inputId);
            const icon = toggleElement.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
    </script>   
    <!-- Camera Modal -->
    <div id="camera-modal" class="popup-overlay" style="display: none; z-index: 2000;">
        <div class="popup-content">
            <button class="popup-close" onclick="closeCamera()">&times;</button>
            <h2 class="form-title">Ambil Foto</h2>
            
            <div style="display: flex; flex-direction: column; align-items: center;">
                <video id="camera-video" autoplay playsinline style="width: 100%; max-width: 400px; border-radius: 8px;"></video>
                <canvas id="camera-canvas" style="display: none;"></canvas>
                
                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button class="btn btn-primary" id="capture-btn" onclick="capturePhoto()">Ambil Foto</button>
                    <button class="btn btn-secondary" onclick="switchCamera()">Ganti Kamera</button>
                </div>
                
                <div id="camera-preview" style="display: none; margin-top: 20px; text-align: center;">
                    <img id="camera-preview-img" style="max-width: 100%; border-radius: 8px;">
                    <div style="margin-top: 10px;">
                        <button class="btn btn-primary" onclick="usePhoto()">Gunakan Foto Ini</button>
                        <button class="btn" onclick="retakePhoto()">Ambil Ulang</button>
                    </div>
                </div>
            </div>
        </div>
    </div> 
</body>
</html>

