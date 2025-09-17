<?php
// Clear cache headers
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Load data from JSON files
$shopSettings = [];
$menuData = [];

// Load shop settings dengan auto-fix
if (file_exists('data/shop_settings.json')) {
    $shopData = file_get_contents('data/shop_settings.json');
    $shopSettings = json_decode($shopData, true) ?: [];
    
    // FIX: Otomatis perbaiki struktur JSON jika berupa array of objects
    if (isset($shopSettings[0]) && is_array($shopSettings[0])) {
        // Simpan data yang diperbaiki ke file JSON
        $fixedData = $shopSettings[0];
        file_put_contents('data/shop_settings.json', json_encode($fixedData, JSON_PRETTY_PRINT));
        
        // Gunakan data yang sudah diperbaiki
        $shopSettings = $fixedData;
    }
}

// Set default values if data is empty and handle location data
if (empty($shopSettings)) {
    $shopSettings = [
        'name' => 'Warung Makan Enak',
        'tagline' => 'Rasa yang selalu dirindukan',
        'logo' => 'https://via.placeholder.com/60',
        'serviceFee' => 5000,
        'taxPercentage' => 10,
        'deliveryFeePerKm' => 5000,
        'freeDeliveryRadius' => 2,
        'phone' => '+628123456789',
        'email' => 'warung@example.com',
        'address' => 'Jl. Contoh No. 123, Jakarta',
        'latitude' => -6.2088,
        'longitude' => 106.8456
    ];
}

// Pastikan struktur location konsisten
if (isset($shopSettings['latitude']) && isset($shopSettings['longitude'])) {
    $shopSettings['location'] = [
        'lat' => floatval($shopSettings['latitude']),
        'lng' => floatval($shopSettings['longitude'])
    ];
} elseif (!isset($shopSettings['location'])) {
    // Default location jika tidak ada
    $shopSettings['location'] = ['lat' => -6.2088, 'lng' => 106.8456];
}

// Load kategori data
$kategoriData = [];
if (file_exists('data/kategori.json')) {
    $kategoriContent = file_get_contents('data/kategori.json');
    $kategoriData = json_decode($kategoriContent, true) ?: [];
    
    // Filter hanya kategori yang aktif
    $kategoriData = array_filter($kategoriData, function($kategori) {
        return $kategori['status'] === 'active';
    });
}

// Load menu data - now expecting an array of items
if (file_exists('data/menu.json')) {
    $menuDataContent = file_get_contents('data/menu.json');
    $menuData = json_decode($menuDataContent, true) ?: [];
}

if (empty($menuData)) {
    // Mengubah struktur menu menjadi array dengan field kategori
    $menuData = [
        [
            'id' => 1,
            'name' => 'Nasi Goreng Spesial',
            'description' => 'Nasi goreng dengan telur, ayam, dan sayuran',
            'price' => 25000,
            'image' => 'https://via.placeholder.com/300x200?text=Nasi+Goreng',
            'category' => 'food',
            'status' => 'active'
        ],
        [
            'id' => 2,
            'name' => 'Mie Ayam',
            'description' => 'Mie dengan ayam cincang dan pangsit',
            'price' => 20000,
            'image' => 'https://via.placeholder.com/300x200?text=Mie+Ayam',
            'category' => 'food',
            'status' => 'active'
        ],
        [
            'id' => 3,
            'name' => 'Es Teh Manis',
            'description' => 'Teh manis dingin dengan es',
            'price' => 5000,
            'image' => 'https://via.placeholder.com/300x200?text=Es+Teh',
            'category' => 'drink',
            'status' => 'active'
        ]
    ];
}

// Fungsi untuk mengelompokkan menu berdasarkan kategori_id
function groupMenuByCategory($menuItems, $categories) {
    $grouped = [];
    
    // Buat array kosong untuk setiap kategori
    foreach ($categories as $category) {
        $grouped[$category['id']] = [
            'category_info' => $category,
            'items' => []
        ];
    }
    
    // Tambahkan item "Uncategorized" untuk menu tanpa kategori
    $grouped['uncategorized'] = [
        'category_info' => [
            'name' => 'Lainnya',
            'logo' => '',
            'status' => 'active'
        ],
        'items' => []
    ];
    
    // Kelompokkan menu items berdasarkan category_id
    foreach ($menuItems as $item) {
        if ($item['status'] !== 'inactive') {
            if (isset($item['category_id']) && isset($grouped[$item['category_id']])) {
                $grouped[$item['category_id']]['items'][] = $item;
            } else {
                $grouped['uncategorized']['items'][] = $item;
            }
        }
    }
    
    // Hapus kategori yang tidak memiliki menu
    foreach ($grouped as $categoryId => $categoryData) {
        if (empty($categoryData['items']) && $categoryId !== 'uncategorized') {
            unset($grouped[$categoryId]);
        }
    }
    
    return $grouped;
}

// Kelompokkan menu berdasarkan kategori
$groupedMenu = groupMenuByCategory($menuData, $kategoriData);

// Get restaurant location from settings - support both old and new format
$restaurantLocation = [
    'lat' => isset($shopSettings['location']['lat']) ? 
             floatval($shopSettings['location']['lat']) : 
             (isset($shopSettings['latitude']) ? floatval($shopSettings['latitude']) : -6.2088),
    'lng' => isset($shopSettings['location']['lng']) ? 
             floatval($shopSettings['location']['lng']) : 
             (isset($shopSettings['longitude']) ? floatval($shopSettings['longitude']) : 106.8456)
];

// Load payment methods
$paymentMethods = [];
if (file_exists('data/payment_settings.json')) {
    $paymentData = file_get_contents('data/payment_settings.json');
    $paymentMethods = json_decode($paymentData, true) ?: [];
    
    // Filter hanya metode pembayaran yang aktif
    $paymentMethods = array_filter($paymentMethods, function($method) {
        return $method['status'] === 'active';
    });
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shopSettings['name']); ?> - Order Online</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Styles remain the same as before */
        :root {
            --primary-color: #e74c3c;
            --secondary-color: #f39c12;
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
            line-height: 1.6;
        }
        
        /* Header Styles */
        header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Search Bar Styles */
        .search-container {
            position: relative;
            display: flex;
            align-items: center;
            min-width: 200px;
            right: 12rem;
        }

        .search-input {
            width: 100%;
            padding: 8px 12px 8px 35px; /* Ruang untuk ikon */
            border: 2px solid var(--border-color);
            border-radius: 20px;
            font-size: 0.9rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23666' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: 10px center;
            background-size: 16px;
            transition: border-color 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.2);
        }

        .clear-search-btn {
            position: absolute;
            right: 8px;
            background: none;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            color: #888;
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .clear-search-btn:hover {
            color: #333;
            background: #f0f0f0;
        }

        /* Tambahkan di dalam tag <style> yang sudah ada */
        header h1#warung-name {
            font-size: 1rem; /* atau ukuran lain sesuai keinginan */
            line-height: 1;
            margin: 0;
        }

        .category-title img {
            width: 24px;
            height: 24px;
            object-fit: contain;
            vertical-align: middle;
            margin-right: 8px;
            border-radius: 4px;
        }
        
        /* Floating cart button for mobile */
        .floating-cart-btn {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            z-index: 999;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .floating-cart-btn .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--secondary-color);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Mobile cart popup */
        .mobile-cart-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            z-index: 1000;
            animation: fadeIn 0.3s;
        }

        .mobile-cart-container {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            border-radius: 16px 16px 0 0;
            padding: 1rem;            
            overflow-y: auto;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
            animation: slideUp 0.3s;
        }

        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }

        .mobile-cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0.5rem;
            background: white;
            z-index: 10;
            padding-top: 0.5rem;
        }

        .close-cart {
            font-size: 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
        }

        /* Style untuk dropdown pembayaran */
        .form-control:required:invalid {
            color: #6c757d;
        }

        .form-control option[value=""] {
            color: #6c757d;
        }

        .form-control option {
            color: #333;
        }

        /* Style untuk informasi pembayaran di WhatsApp message */
        .payment-info {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #28a745;
        }

        /* Style untuk instruksi pembayaran */
        .payment-instructions {
            background: #f8f9fa;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }

        .payment-instructions h4 {
            color: #28a745;
            margin-bottom: 10px;
        }

        .payment-info-box {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin: 10px 0;
        }

        .copy-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
        }

        .copy-btn:hover {
            background: #0056b3;
        }

        .qr-code-container {
            text-align: center;
            margin: 15px 0;
        }

        .qr-code-image {
            max-width: 200px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .important-note {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }

        .payment-qr-container {
            margin: 15px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #28a745;
        }

        .payment-qr-container h4 {
            color: #28a745;
            margin-bottom: 10px;
        }

        .qr-code-container {
            text-align: center;
        }

        .qr-code-image {
            max-width: 200px;
            max-height: 200px;
            border: 1px solid #ddd;
            border-radius: 8px;
            cursor: zoom-in;
            margin-bottom: 10px;
        }

        .payment-info-box {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin: 10px 0;
        }

        .download-qr-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
        }

        .download-qr-btn:hover {
            background: #218838;
        }

        .download-qr-btn i {
            margin-right: 5px;
        }

        /* Category Filter Styles */
        .category-filter-container {
            top: 2rem;
            margin: 1.5rem 0;
            position: relative;
        }

        .category-scroll-wrapper {
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: thin;
            -ms-overflow-style: none;
            padding-bottom: 10px;
        }

        .category-scroll-wrapper::-webkit-scrollbar {
            height: 6px;
        }

        .category-scroll-wrapper::-webkit-scrollbar-thumb {
            background-color: #ccc;
            border-radius: 3px;
        }

        .category-filter {
            display: flex;
            gap: 1rem;
            padding: 0.5rem;
            min-width: max-content;
        }

        .category-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 80px;
            padding: 0.75rem 0.5rem;
            background: white;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .category-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .category-btn.active {
            border-color: var(--primary-color);
            background-color: rgba(231, 76, 60, 0.1);
        }

        .category-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
            border-radius: 50%;
            background: var(--light-gray);
            overflow: hidden;
        }

        .category-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .category-icon i {
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        .category-btn span {
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
            color: var(--text-color);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .category-btn {
                min-width: 70px;
                padding: 0.5rem;
            }
            
            .category-icon {
                width: 35px;
                height: 35px;
            }
            
            .category-icon i {
                font-size: 1rem;
            }
            
            .category-btn span {
                font-size: 0.75rem;
            }

            .cart-modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 1rem;
                padding-bottom: 0.5rem;
                border-bottom: 1px solid var(--border-color);
                position: sticky;
                top: 0;
                background: white;
                z-index: 10;
                padding-top: 0.5rem;
            }

            .close-cart {
                font-size: 1.5rem;
                background: none;
                border: none;
                cursor: pointer;
                color: #666;
            }
        }

        /* Untuk tampilan mobile, bisa lebih kecil lagi */
        @media (max-width: 768px) {
            header h1#warung-name {
                font-size: 1.2rem;
            }

            .notification {
                top: 10px;
                right: 10px;
                left: 10px;
                max-width: none;
                z-index: 1001; /* Pastikan lebih tinggi dari mobile cart */
            }
        }
        /* Pastikan di media query untuk desktop tetap none */
        @media (min-width: 769px) {
            .floating-cart-btn {
                display: flex !important;
                bottom: 30px;
                right: 30px;
            }
            
            .mobile-cart-popup {
                display: none !important;
            }

            .cart-modal-content {
                width: 400px;
                height: 90%;
                left: calc(100% - 420px);
                border-radius: 8px 0 0 0;
                top: 80px;
            }
        }
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .floating-cart-btn {
                display: flex;
            }
                        
            .container {
                padding-bottom: 80px; /* Space for floating button */
            }
        }

        .logo {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid white;
        }
        
        .tagline {
            font-style: italic;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .admin-btn {
            background: #fff;
            color: var(--primary-color);
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        
        .admin-btn:hover {
            background: #f0f0f0;
        }
        
        /* Main Layout */
        .container {
            display: flex;
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem;
            gap: 2rem;
        }
        
        /* Menu Section */
        .menu-section {
            flex: 2;
        }
        
        .category {
            margin-bottom: 2rem;
        }
        
        /* Delivery Order Banner */
        .delivery-banner {
            text-align: center;
            margin-bottom: 2rem;
        }

        .delivery-banner span {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 1.2rem;
            display: inline-block;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Responsive untuk banner */
        @media (max-width: 768px) {
            .delivery-banner span {
                font-size: 1rem;
                padding: 10px 20px;
            }
        }

        /* Cara Pesan Styles */
        #cara-pesan-toggle {
            transition: background-color 0.3s;
            padding: 0.5rem;
            border-radius: 4px;
        }

        #cara-pesan-toggle:hover {
            background-color: rgba(231, 76, 60, 0.1);
        }

        #cara-pesan-content {
            border-left: 3px solid var(--secondary-color);
        }
        .category-title {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--secondary-color);
            color: var(--primary-color);
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .menu-item {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .menu-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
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
        
        /* Perbaikan untuk preview di card menu */
        .menu-item img {
            width: auto;
            height: 160px;
            object-fit: cover;
            object-position: center;
        }

        /* Efek hover untuk item menu */
        .menu-item {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        /* Animasi untuk tombol quantity */
        .qty-btn {
            transition: background-color 0.2s ease, transform 0.1s ease;
        }

        .qty-btn:active {
            transform: scale(0.95);
        }

        /* Style untuk placeholder gambar */
        .menu-image-container img[src*="via.placeholder.com"] {
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 12px;
            text-align: center;
        }

        .menu-details {
            padding: 1rem;
        }
        
        .menu-name {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--text-color);
        }
        
        .menu-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            min-height: 40px;
        }
        
        .menu-price {
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .qty-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        
        .qty-btn:hover {
            background: #c0392b;
        }
        
        .qty-input {
            width: 50px;
            text-align: center;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 0.25rem;
            font-weight: bold;
        }     
        
        .cart-container {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .cart-title {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--primary-color);
        }
        
        .cart-items {
            margin-bottom: 1rem;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px dashed var(--border-color);
        }
        
        .cart-item-name {
            flex: 2;
        }
        
        .cart-item-price {
            flex: 1;
            text-align: right;
            font-weight: 500;
        }
        
        .cart-summary {
            margin-top: 1rem;
            border-top: 1px solid var(--border-color);
            padding-top: 1rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 1.1rem;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid var(--border-color);
            color: var(--primary-color);
        }
        
        .customer-form {
            margin-top: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.25rem;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.2);
        }
        
        .map-container {
            height: 200px;
            background: var(--light-gray);
            border-radius: 4px;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
        }
        
        #mini-map {
            width: 100%;
            height: 100%;
            border-radius: 4px;
        }

        #mobile-mini-map {
            width: 100%;
            height: 100%;
            border-radius: 4px;
        }
        
        .distance-info {
            margin-top: 5px;
            font-size: 0.9rem;
            text-align: center;
            padding: 5px;
            background-color: #f8f8f8;
            border-radius: 4px;
        }
        
        .distance-info strong {
            color: var(--primary-color);
        }
        
        .btn-wa {
            background: #25D366;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 1rem;
            transition: background 0.2s;
        }
        
        .btn-wa:hover {
            background: #128C7E;
        }
        
        .btn-wa:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .empty-cart {
            text-align: center;
            padding: 2rem;
            color: #888;
            font-style: italic;
        }

        /* Style untuk cart modal yang responsif */
        .cart-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            z-index: 1000;
            animation: fadeIn 0.3s;
        }
        
        .cart-modal-content {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 85%;
            background: white;
            border-radius: 16px 16px 0 0;
            padding: 1rem;
            overflow-y: auto;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
            animation: slideUp 0.3s;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }         
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .logo-container {
                width: 100%;
                justify-content: space-between;
            }

            .search-container {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: white;
                padding: 0.5rem;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                z-index: 101;
                display: flex; /* Hidden by default on mobile */
            }

            .search-input {
                width: 100%;
                padding: 10px 12px 10px 40px;
                font-size: 1rem;
            }

            /* Show search on mobile when needed */
            header.search-active .search-container {
                display: flex;
            }

            /* Adjust header for mobile search */
            header.search-active {
                flex-direction: column;
                align-items: stretch;
            }

            header.search-active .logo-container {
                margin-bottom: 0.5rem;
            }
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            animation: fadeIn 0.3s;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            animation: slideIn 0.3s;
            position: relative;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            top: 10px;
            right: 15px;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .modal-btn-green {
            background: #27ae60;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            display: block;
            margin: 15px auto 0;
            text-align: center;
            transition: background 0.2s;
        }

        .modal-btn-green:hover {
            background: #219653;
        }

        #adminAccessCode {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        /* Efek hover untuk logo */
        .admin-login-trigger:hover {
            opacity: 0.9;
            transform: scale(1.05);
            transition: transform 0.3s ease;
        }

        /* Loading state */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        #customer-notes {
            resize: vertical;
            min-height: 80px;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #27ae60;
            color: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 1001; /* Diubah dari 1000 menjadi 1001 */
            transform: translateX(100%);
            transition: transform 0.3s ease;
            max-width: 350px;
            word-wrap: break-word;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.error {
            background: #e74c3c;
        }

        .notification i {
            font-size: 1.2rem;
        }

        /* Untuk notifikasi success */
        .notification:not(.error) i {
            color: #fff;
        }

        /* Untuk notifikasi error */
        .notification.error i {
            color: #fff;
        }
        
    </style>
</head>
<body>
    <header>
        <div class="logo-container">
            <img id="warung-logo" class="logo admin-login-trigger" src="<?php echo htmlspecialchars($shopSettings['logo']); ?>" alt="Logo <?php echo htmlspecialchars($shopSettings['name']); ?>" style="cursor: pointer;">
            <div>
                <h1 id="warung-name"><?php echo htmlspecialchars($shopSettings['name']); ?></h1>
                <p id="warung-tagline" class="tagline"><?php echo htmlspecialchars($shopSettings['tagline']); ?></p>
            </div>
        </div>
        <!-- Search Bar -->
        <div class="search-container">
            <input type="text" id="menu-search" class="search-input" placeholder="Cari menu...">
            <button id="clear-search" class="clear-search-btn" style="display: none;">×</button>
        </div>
    </header>

    <div class="category-filter-container">
        <div class="category-scroll-wrapper">
            <div class="category-filter">
                <!-- Tombol Semua Menu -->
                <button class="category-btn active" data-category="all">
                    <div class="category-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <span>Semua Menu</span>
                </button>
                
                <!-- Dynamic Category Buttons -->
                <?php foreach ($kategoriData as $kategori): ?>
                    <button class="category-btn" data-category="<?php echo $kategori['id']; ?>">
                        <?php if (!empty($kategori['logo'])): ?>
                            <div class="category-icon">
                                <img src="<?php echo htmlspecialchars($kategori['logo']); ?>" alt="<?php echo htmlspecialchars($kategori['name']); ?>">
                            </div>
                        <?php else: ?>
                            <div class="category-icon">
                                <i class="fas fa-utensils"></i>
                            </div>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($kategori['name']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="container">
        <section class="menu-section">
            <div class="delivery-banner">
                <span>Online Delivery Order</span>
            </div>
            
            <!-- Cara Pesan Section -->
            <div class="category">                
                <h2 class="category-title" id="cara-pesan-toggle" style="cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                    <span>Cara Pesan</span>
                    <span id="cara-pesan-arrow">▼</span>
                </h2>
                <div id="cara-pesan-content" style="display: none; background: white; padding: 1rem; border-radius: 8px; margin-top: 1rem; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">                 
                    <ol style="margin-left: 1.5rem; margin-top: 0.5rem;">
                        <li>Silakan klik tombol <span style="color: var(--primary-color);">Tambah (+)/Kurang (-)</span> pada masing-masing menu untuk mengatur jumlah pesanan Anda</li>
                        <li>Pesanan Anda akan otomatis muncul di keranjang sebelah kanan</li>
                        <li>Isi data diri dan alamat lengkap, letakkan pin lokasi secara akurat sesuai dengan alamat Anda</li>
                        <li>Tambahkan catatan jika ada permintaan khusus, lalu klik <strong style="color: #25D366;">Pesan via WhatsApp</strong></li>
                    </ol>
                    <p style="margin-top: 1rem; font-style: italic;">Selamat menikmati hidangan lezat kami</p>
                </div>
            </div>
            
            <!-- Dynamic Categories and Menu Items -->
            <?php if (!empty($groupedMenu)): ?>
                <?php foreach ($groupedMenu as $categoryId => $categoryData): ?>
                    <?php if (!empty($categoryData['items'])): ?>
                        <div class="category">
                            <h2 class="category-title">
                                <?php if (!empty($categoryData['category_info']['logo'])): ?>
                                    <img src="<?php echo htmlspecialchars($categoryData['category_info']['logo']); ?>" alt="<?php echo htmlspecialchars($categoryData['category_info']['name']); ?>" style="width: 24px; height: 24px; vertical-align: middle; margin-right: 8px;">
                                <?php endif; ?>
                                <?php echo htmlspecialchars($categoryData['category_info']['name']); ?>
                            </h2>
                            <div class="menu-grid">
                                <?php foreach ($categoryData['items'] as $item): ?>
                                    <div class="menu-item">
                                        <div class="menu-image-container">
                                            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="menu-image">
                                        </div>
                                        <div class="menu-details">
                                            <div class="menu-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                            <div class="menu-description"><?php echo htmlspecialchars($item['description']); ?></div>
                                            <div class="menu-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                                            <div class="quantity-controls">
                                                <button class="qty-btn" onclick="decreaseQuantity(<?php echo $item['id']; ?>)">-</button>
                                                <input type="number" class="qty-input" id="qty-<?php echo $item['id']; ?>" value="0" min="0" readonly>
                                                <button class="qty-btn" onclick="increaseQuantity(<?php echo $item['id']; ?>)">+</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="category">
                    <h2 class="category-title">Menu</h2>
                    <p style="text-align: center; color: #888;">Belum ada menu yang tersedia.</p>
                </div>
            <?php endif; ?>
        </section>   
    </div>

    <!-- Cart Modal (untuk semua perangkat) -->
    <div id="cart-modal" class="cart-modal">
        <div class="cart-modal-content">
            <div class="cart-modal-header">
                <h2><i class="fas fa-shopping-basket"></i> Keranjang Belanja</h2>
                <button class="close-cart" onclick="toggleCart()">&times;</button>
            </div>
            
            <div id="cart-items" class="cart-items">
                <div class="empty-cart">Keranjang masih kosong</div>
            </div>
            
            <div id="cart-summary" class="cart-summary" style="display: none;">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="subtotal">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Biaya Servis:</span>
                    <span id="service-fee">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Ongkir:</span>
                    <span id="delivery-fee">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (<?php echo $shopSettings['taxPercentage'] ?? 10; ?>%):</span>
                    <span id="tax-amount">Rp 0</span>
                </div>
                <div class="summary-row total-row">
                    <span>Total:</span>
                    <span id="total-amount">Rp 0</span>
                </div>
            </div>
            
            <div class="customer-form">
                <div class="form-group">
                    <label for="customer-name">👤 Nama Pemesan</label>
                    <input type="text" id="customer-name" class="form-control" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group">
                    <label for="customer-address">🏠 Alamat</label>
                    <textarea id="customer-address" class="form-control" rows="2" required placeholder="Masukkan alamat lengkap"></textarea>
                </div>
                <div class="form-group">
                    <label for="customer-phone">📞 No. Telepon</label>
                    <input type="tel" id="customer-phone" class="form-control" required placeholder="Contoh: 08123456789">
                </div>
                <div class="form-group">
                    <label for="payment-method">💳 Metode Pembayaran</label>
                    <select id="payment-method" class="form-control" required>
                        <option value="">-- Pilih Metode Pembayaran --</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?php echo htmlspecialchars($method['id']); ?>">
                                <?php 
                                if ($method['type'] === 'bank') {
                                    echo htmlspecialchars($method['bank_name'] . ' - ' . $method['account_name']);
                                } else {
                                    echo htmlspecialchars($method['ewallet_name'] . ' - ' . $method['account_name']);
                                }
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="payment-qr-container" class="payment-qr-container" style="display: none;"></div>
                <div class="form-group">
                    <label>📍 Pin Lokasi Anda</label>
                    <div class="map-container">
                        <div id="mini-map"></div>
                    </div>
                    <div class="distance-info">
                        <strong>Jarak:</strong> <span id="jarak-display">0 km</span>
                        <input type="hidden" id="jarak" name="jarak" value="0">
                        <input type="hidden" id="lokasi-lat" name="lokasi-lat" value="<?php echo $restaurantLocation['lat']; ?>">
                        <input type="hidden" id="lokasi-lng" name="lokasi-lng" value="<?php echo $restaurantLocation['lng']; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="customer-notes">📝 Catatan Tambahan</label>
                    <textarea id="customer-notes" class="form-control" rows="3" placeholder="Masukkan catatan khusus untuk pesanan (opsional)"></textarea>
                </div>
                <button id="order-btn" class="btn-wa" disabled>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.465 3.488"/>
                    </svg>
                    📱 Pesan via WhatsApp
                </button>
            </div>
        </div>
    </div>

    <div id="notification" class="notification"></div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Global variables
        let cart = [];
        let userLocation = null;
        let map, userMarker, restaurantMarker;
        const warungData = <?php echo json_encode($shopSettings); ?>;
        const menuData = <?php echo json_encode($menuData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const restaurantLocation = {
            lat: <?php echo $restaurantLocation['lat']; ?>,
            lng: <?php echo $restaurantLocation['lng']; ?>
        };

        // Flatten menu data for easier access - now it's already an array
        const allMenuItems = [];
        <?php foreach ($groupedMenu as $categoryData): ?>
            <?php foreach ($categoryData['items'] as $item): ?>
                allMenuItems.push(<?php echo json_encode($item); ?>);
            <?php endforeach; ?>
        <?php endforeach; ?>

        // Toggle cara pesan section
        document.getElementById('cara-pesan-toggle').addEventListener('click', function() {
            const content = document.getElementById('cara-pesan-content');
            const arrow = document.getElementById('cara-pesan-arrow');
            
            if (content.style.display === 'none') {
                content.style.display = 'block';
                arrow.textContent = '▲';
            } else {
                content.style.display = 'none';
                arrow.textContent = '▼';
            }
        });

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            updateCartDisplay();
            updateMobileCartDisplay();
            initMap();
            adjustNotificationPosition();            

            // Tambahkan event listener untuk semua tombol kategori
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const categoryId = this.getAttribute('data-category');
                    filterMenuByCategory(categoryId);
                });
            });
            
            // Tambahkan data-category attribute ke setiap menu item
            document.querySelectorAll('.menu-item').forEach(item => {
                const menuName = item.querySelector('.menu-name').textContent;
                const menuItem = allMenuItems.find(m => m.name === menuName);
                
                if (menuItem && menuItem.category_id) {
                    item.setAttribute('data-category', menuItem.category_id);
                } else {
                    item.setAttribute('data-category', 'uncategorized');
                }
            });

            // Event Listener untuk Search Input
            document.getElementById('menu-search').addEventListener('input', function() {
                const searchTerm = this.value;
                const activeCategory = document.querySelector('.category-btn.active').getAttribute('data-category');
                
                // Tampilkan atau sembunyikan tombol clear
                document.getElementById('clear-search').style.display = searchTerm ? 'flex' : 'none';
                
                // Lakukan filter
                filterMenu(searchTerm, activeCategory);
            });

            // Event Listener untuk Clear Search Button
            document.getElementById('clear-search').addEventListener('click', function() {
                const searchInput = document.getElementById('menu-search');
                searchInput.value = '';
                this.style.display = 'none';
                
                // Reset filter ke semua kategori
                const activeCategory = document.querySelector('.category-btn.active').getAttribute('data-category');
                filterMenu('', activeCategory);
            });

            // Event listeners untuk form fields di cart modal
            document.getElementById('customer-name').addEventListener('input', updateCartDisplay);
            document.getElementById('customer-address').addEventListener('input', updateCartDisplay);
            document.getElementById('customer-phone').addEventListener('input', updateCartDisplay);
            document.getElementById('customer-notes').addEventListener('input', updateCartDisplay);
            document.getElementById('payment-method').addEventListener('change', function() {
                updateCartDisplay();
                showPaymentQRCode(this.value, 'payment-qr-container');
            });

            // Add event listeners to form fields
            document.getElementById('mobile-customer-name').addEventListener('input', updateMobileCartDisplay);
            document.getElementById('mobile-customer-address').addEventListener('input', updateMobileCartDisplay);
            document.getElementById('mobile-customer-phone').addEventListener('input', updateMobileCartDisplay);
            document.getElementById('mobile-customer-notes').addEventListener('input', updateMobileCartDisplay);

            // Event listeners
            document.getElementById('order-btn').addEventListener('click', placeOrder);
            
            // Add event listeners for form validation
            document.getElementById('customer-name').addEventListener('input', function() {
                updateCartDisplay();
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap nama Anda, lalu isi Alamat');
                }
            });        
            document.getElementById('customer-address').addEventListener('input', function() {
                updateCartDisplay();
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap alamat Anda, lalu isi no telp Anda');
                }
            });
            document.getElementById('customer-phone').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9+]/g, '');
                updateCartDisplay();
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap no telp Anda, contoh format : 085677776666, lalu atur metode pembayaran Anda');
                } 
            });
            document.getElementById('payment-method').addEventListener('change', updateCartDisplay);
                     
            document.getElementById('customer-notes').addEventListener('input', function() {
                if (this.value.trim()) {
                    showNotification('✓ Isi catatan Anda, lalu klik Pesan jika sudah benar');
                }
            });
            
            // Handler untuk klik logo
            document.getElementById('warung-logo').addEventListener('click', function(e) {
                // Untuk mobile: perlu double tap
                if (window.innerWidth <= 768) {
                    clickCount++;
                    
                    if (clickCount === 2) {
                        showAdminModal();
                        clickCount = 0;
                    }
                    
                    clearTimeout(clickTimer);
                    clickTimer = setTimeout(function() {
                        clickCount = 0;
                    }, 500);
                } 
                // Untuk desktop: klik + tekan Alt
                else if (e.altKey) {
                    showAdminModal();
                }
            });

            // Untuk Mobile: Tambahkan toggle search
            if (window.innerWidth <= 768) {
                // Tambahkan event listener ke logo untuk toggle search di mobile
                document.getElementById('warung-logo').addEventListener('click', function(e) {
                    if (window.innerWidth <= 768) {
                        const header = document.querySelector('header');
                        header.classList.toggle('search-active');
                        if (header.classList.contains('search-active')) {
                            document.getElementById('menu-search').focus();
                        }
                    }
                });
            }

            // Support untuk tekan Enter pada input kode
            document.getElementById('adminAccessCode').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    checkAccessCode();
                }
            });

            // Perbaiki event listener untuk klik di luar modal
            window.addEventListener('click', function(event) {
                const modal = document.getElementById('adminAccessModal');
                if (event.target === modal) {
                    closeAdminModal();
                }
            });

            // Tutup modal jika klik di luar area konten
            window.addEventListener('click', function(event) {
                const modal = document.getElementById('adminAccessModal');
                if (event.target === modal) {
                    modal.style.display = 'none';
                    document.getElementById('accessError').style.display = 'none';
                }
            });

            // Event listener untuk floating cart button
            document.getElementById('floating-cart-btn').addEventListener('click', function() {
                toggleCart();
            });

            // Event listeners untuk form mobile
            document.getElementById('mobile-customer-name').addEventListener('input', function() {
                updateMobileCartDisplay();                               
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap nama Anda, lalu isi Alamat');
                }
            });

            document.getElementById('mobile-customer-address').addEventListener('input', function() {
                updateMobileCartDisplay();                                
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap alamat Anda, lalu isi no telp Anda');
                }
            });

            document.getElementById('mobile-customer-phone').addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9+]/g, '');
                updateMobileCartDisplay();                                
                if (this.value.trim()) {
                    showNotification('✓ Isi lengkap no telp Anda, contoh format : 085677776666, lalu atur pin point lokasi Anda');
                }
            });            
            
            document.getElementById('mobile-customer-notes').addEventListener('input', function() {
                updateMobileCartDisplay();                               
                if (this.value.trim()) {
                    showNotification('✓ Isi catatan Anda, lalu klik Pesan jika sudah benar');
                }
            });

            // Event listener untuk tombol order mobile
            document.getElementById('mobile-order-btn').addEventListener('click', function() {
                placeMobileOrder();
                closeMobileCart();
            });

            // Event listener untuk desktop
            document.getElementById('payment-method').addEventListener('change', function() {
                updateCartDisplay();                
                showNotification('✓ Silakan pilih metode pembayaran yang Anda inginkan, download QR Code jika diperlukan, lalu atur pin point lokasi Anda');
            });

            // Event listener untuk mobile
            document.getElementById('mobile-payment-method').addEventListener('change', function() {
                updateMobileCartDisplay();                
                showNotification('✓ Silakan pilih metode pembayaran yang Anda inginkan, download QR Code jika diperlukan, lalu atur pin point lokasi Anda');
            });

            // Deteksi perubahan ukuran viewport (termasuk saat keyboard muncul/hilang di mobile)
            window.addEventListener('resize', adjustNotificationPosition);
            
            // Juga panggil saat mobile cart dibuka/ditutup
            const mobileCartBtn = document.getElementById('floating-cart-btn');
            const closeCartBtn = document.querySelector('.close-cart');
            
            if (mobileCartBtn) {
                mobileCartBtn.addEventListener('click', function() {
                    setTimeout(adjustNotificationPosition, 300); // Tunggu animasi selesai
                });
            }
            
            if (closeCartBtn) {
                closeCartBtn.addEventListener('click', function() {
                    setTimeout(adjustNotificationPosition, 300); // Tunggu animasi selesai
                });
            }

            // Override fungsi showNotification untuk menyesuaikan posisi
            const originalShowNotification = showNotification;
            showNotification = function(message, isError = false) {
                originalShowNotification(message, isError);
                adjustNotificationPosition();
            };
        });

        // Modifikasi fungsi filter kategori agar kompatibel dengan pencarian
        function filterMenuByCategory(categoryId) {
            const searchTerm = document.getElementById('menu-search').value;
            filterMenu(searchTerm, categoryId);

            // Update active state pada tombol kategori
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`.category-btn[data-category="${categoryId}"]`).classList.add('active');

            // Scroll ke atas daftar menu
            document.querySelector('.menu-section').scrollIntoView({ behavior: 'smooth' });
        }

        // Fungsi untuk toggle cart
        function toggleCart() {
            const cartModal = document.getElementById('cart-modal');
            if (cartModal.style.display === 'block') {
                cartModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            } else {
                cartModal.style.display = 'block';
                document.body.style.overflow = 'hidden';
                
                // Inisialisasi map jika cart dibuka
                if (!map) {
                    initMap();
                }
                
                // Update cart display
                updateCartDisplay();
            }
        }

        // Initialize map
        function initMap() {
            // Initialize map with restaurant location
            map = L.map('mini-map').setView([restaurantLocation.lat, restaurantLocation.lng], 14);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Marker restoran
            restaurantMarker = L.marker([restaurantLocation.lat, restaurantLocation.lng])
                .addTo(map)
                .bindPopup(`<b>${warungData.name}</b><br>${warungData.address}`)
                .openPopup();

            // Marker pengguna (bisa digeser)
            userMarker = L.marker([restaurantLocation.lat, restaurantLocation.lng], {
                draggable: true
            }).addTo(map);
            
            // Event saat marker digeser
            userMarker.on('dragend', function(e) {
                updateLocation(userMarker.getLatLng());
                showNotification('✓ Silakan geser pin point sesuai lokasi Anda, Gunakan Zoom supaya lebih akurat, lalu isi catatan');
            });
        }

        // Fungsi deteksi lokasi pengguna
        function locateUser() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const userLoc = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
                        userMarker.setLatLng(userLoc);
                        map.setView(userLoc, 15);
                        updateLocation(userLoc);
                        showNotification('✓ Lokasi Anda berhasil dideteksi');
                    },
                    (error) => {
                        console.log("Pengguna menolak akses lokasi");
                        updateLocation(restaurantLocation);
                        showNotification('⚠️ Izinkan akses lokasi untuk perhitungan ongkir yang akurat', true);
                    }
                );
            }
        }

        // Fungsi update lokasi
        function updateLocation(pos) {
            document.getElementById('lokasi-lat').value = pos.lat;
            document.getElementById('lokasi-lng').value = pos.lng;
            userLocation = { lat: pos.lat, lng: pos.lng };
            calculateDistance(pos);
        }

        // Fungsi hitung jarak
        function calculateDistance(userPos) {
            const R = 6371; // Radius bumi dalam km
            const dLat = (userPos.lat - restaurantLocation.lat) * Math.PI / 180;
            const dLon = (userPos.lng - restaurantLocation.lng) * Math.PI / 180;
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(restaurantLocation.lat * Math.PI / 180) * 
                Math.cos(userPos.lat * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c;
            
            // Pembulatan ke atas ke 1 desimal
            const roundedDistance = Math.ceil(distance * 10) / 10;
            document.getElementById('jarak-display').textContent = `${roundedDistance} km`;
            document.getElementById('jarak').value = roundedDistance;
            
            // Perhitungan ongkir
            const freeDeliveryRadius = warungData.freeDeliveryRadius;
            const deliveryFeePerKm = warungData.deliveryFeePerKm;
            let deliveryFee = 0;
            
            if (roundedDistance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(roundedDistance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }
            
            // Update delivery fee di UI
            document.getElementById('delivery-fee').textContent = `Rp ${deliveryFee.toLocaleString('id-ID')}`;
            
            // Update cart display
            updateCartDisplay();            
        }

        // Kode akses (bisa diubah sesuai keinginan)
        const ADMIN_ACCESS_CODE = "warungku123";
        let clickCount = 0;
        let clickTimer;        

        // Tampilkan modal admin
        function showAdminModal() {
            document.getElementById('adminAccessModal').style.display = 'block';
            document.getElementById('adminAccessCode').focus();
        }

        // Fungsi untuk menutup modal admin
        function closeAdminModal() {
            document.getElementById('adminAccessModal').style.display = 'none';
            document.getElementById('accessError').style.display = 'none';
            document.getElementById('adminAccessCode').value = '';
        }        

        // Cek kode akses
        function checkAccessCode() {
            const inputCode = document.getElementById('adminAccessCode').value;
            const errorElement = document.getElementById('accessError');
            
            if (inputCode === ADMIN_ACCESS_CODE) {
                window.location.href = 'login.php';
            } else {
                errorElement.style.display = 'block';
                // Clear password field after a delay
                setTimeout(function() {
                    document.getElementById('adminAccessCode').value = '';
                }, 1000);
            }
        }        

        // Increase quantity of an item
        function increaseQuantity(itemId) {
            const input = document.getElementById(`qty-${itemId}`);
            const currentValue = parseInt(input.value) || 0;
            input.value = currentValue + 1;
            
            const item = allMenuItems.find(i => i.id === itemId);
            if (item) {
                addToCart(item);
                updateFloatingCartCount();
                // Notifikasi sudah dipindah ke addToCart()
            }
        }

        // Decrease quantity of an item
        function decreaseQuantity(itemId) {
            const input = document.getElementById(`qty-${itemId}`);
            const currentValue = parseInt(input.value) || 0;
            if (currentValue > 0) {
                input.value = currentValue - 1;
                
                const item = allMenuItems.find(i => i.id === itemId);
                if (item) {
                    removeFromCart(item.id);
                    updateFloatingCartCount();
                    // Notifikasi sudah dipindah ke removeFromCart()
                }
            }
        }

        // Add item to cart
        function addToCart(item) {
            const existingItem = cart.find(i => i.id === item.id);
            
            if (existingItem) {
                existingItem.quantity += 1;
                showNotification(`✓ ${item.name} ditambahkan (Total: ${existingItem.quantity})`);
            } else {
                cart.push({
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    quantity: 1
                });
                showNotification(`✓ ${item.name} ditambahkan ke keranjang`);
            }
            
            // Animasi icon keranjang (bonus)
            const cartIcon = document.querySelector('.cart-title i');
            if (cartIcon) {
                cartIcon.classList.add('cart-has-items');
                setTimeout(() => {
                    cartIcon.classList.remove('cart-has-items');
                }, 500);
            }
            
            updateCartDisplay();
            updateMobileCartDisplay();
        }

        // Remove item from cart
        function removeFromCart(itemId) {
            const itemIndex = cart.findIndex(i => i.id === itemId);
            const item = allMenuItems.find(i => i.id === itemId);
            
            if (itemIndex !== -1 && item) {
                if (cart[itemIndex].quantity > 1) {
                    cart[itemIndex].quantity -= 1;
                    showNotification(`✗ ${item.name} dikurangi (Sisa: ${cart[itemIndex].quantity})`, false);
                } else {
                    const removedItem = cart.splice(itemIndex, 1)[0];
                    showNotification(`✗ ${removedItem.name} dihapus dari keranjang`, false);
                }
            }
            
            updateCartDisplay();
            updateMobileCartDisplay();
        }

        // Fungsi untuk update cart display
        function updateCartDisplay() {
            const cartItemsContainer = document.getElementById('cart-items');
            const cartSummary = document.getElementById('cart-summary');
            const orderButton = document.getElementById('order-btn');
            const paymentMethod = document.getElementById('payment-method').value;

            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<div class="empty-cart">Keranjang masih kosong</div>';
                cartSummary.style.display = 'none';
                orderButton.disabled = true;
                return;
            }
            
            // Update cart items
            cartItemsContainer.innerHTML = '';
            cart.forEach(item => {
                const itemElement = document.createElement('div');
                itemElement.className = 'cart-item';
                itemElement.innerHTML = `
                    <div class="cart-item-name">${item.name} (x${item.quantity})</div>
                    <div class="cart-item-price">Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</div>
                `;
                cartItemsContainer.appendChild(itemElement);
            });
            
            // Calculate totals
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const serviceFee = warungData.serviceFee || 0;
            const taxPercentage = warungData.taxPercentage || 0;
            const taxAmount = Math.round(subtotal * (taxPercentage / 100));
            
            // Get delivery fee
            const distance = parseFloat(document.getElementById('jarak').value) || 0;
            const freeDeliveryRadius = warungData.freeDeliveryRadius || 0;
            const deliveryFeePerKm = warungData.deliveryFeePerKm || 0;
            let deliveryFee = 0;
            
            if (distance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(distance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }           
            
            const total = subtotal + serviceFee + deliveryFee + taxAmount;
            
            // Update summary
            document.getElementById('subtotal').textContent = `Rp ${subtotal.toLocaleString('id-ID')}`;
            document.getElementById('service-fee').textContent = `Rp ${serviceFee.toLocaleString('id-ID')}`;
            document.getElementById('delivery-fee').textContent = `Rp ${deliveryFee.toLocaleString('id-ID')}`;
            document.getElementById('tax-amount').textContent = `Rp ${taxAmount.toLocaleString('id-ID')}`;
            document.getElementById('total-amount').textContent = `Rp ${total.toLocaleString('id-ID')}`;
            
            cartSummary.style.display = 'block';
            
            // Enable/disable order button based on form completion
            const name = document.getElementById('customer-name').value.trim();
            const address = document.getElementById('customer-address').value.trim();
            const phone = document.getElementById('customer-phone').value.trim();
            
            orderButton.disabled = !(name && address && phone && cart.length > 0 && paymentMethod);
        }
        
        // Di fungsi placeOrder():
        function placeOrder() {
            const name = document.getElementById('customer-name').value.trim();
            const address = document.getElementById('customer-address').value.trim();
            const phone = document.getElementById('customer-phone').value.trim();
            const distance = document.getElementById('jarak').value;
            const notes = document.getElementById('customer-notes').value.trim();
            const paymentMethodId = document.getElementById('payment-method').value; // Dapatkan ID metode pembayaran
            
            if (!name || !address || !phone || !paymentMethodId) {
                showNotification('Harap isi semua data pemesan dan pilih metode pembayaran', true);
                return;
            }
            
            if (cart.length === 0) {
                showNotification('Keranjang masih kosong', true);
                return;
            }
            
            // Cari metode pembayaran yang dipilih dari data PHP
            const selectedPaymentMethod = <?php echo json_encode($paymentMethods); ?>.find(method => method.id === paymentMethodId);
            
            if (!selectedPaymentMethod) {
                showNotification('Metode pembayaran tidak valid', true);
                return;
            }
            
            // Calculate totals
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const serviceFee = warungData.serviceFee || 0;
            const taxPercentage = warungData.taxPercentage || 0;
            const taxAmount = Math.round(subtotal * (taxPercentage / 100));
            
            // Get delivery fee
            const freeDeliveryRadius = warungData.freeDeliveryRadius || 2;
            const deliveryFeePerKm = warungData.deliveryFeePerKm || 5000;
            let deliveryFee = 0;
            
            if (distance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(distance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }
            
            const total = subtotal + serviceFee + deliveryFee + taxAmount;
            
            // Simpan data pesanan ke server
            try {
                const orderData = {
                    customer: {
                        name: name,
                        address: address,
                        phone: phone,
                        location: userLocation ? { lat: userLocation.lat, lng: userLocation.lng } : null,
                        notes: notes
                    },
                    items: cart,
                    order_details: {
                        subtotal: subtotal,
                        service_fee: serviceFee,
                        delivery_fee: deliveryFee,
                        tax_amount: taxAmount,
                        total: total,
                        distance: parseFloat(distance)
                    },
                    payment_method: selectedPaymentMethod, // Tambahkan metode pembayaran
                    timestamp: new Date().toISOString(),
                    status: 'pending'
                };
                
                // Kirim data ke API
                fetch('api.php?action=save_order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        order: orderData
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Format pesan WhatsApp setelah berhasil menyimpan
                        formatWhatsAppMessage(orderData);
                        showNotification('Pesanan berhasil dibuat! Silakan lanjutkan di WhatsApp.');
                        cart = [];
                        updateCartDisplay();
                        updateMobileCartDisplay();
                        updateFloatingCartCount();

                        // Reset quantity inputs
                        allMenuItems.forEach(item => {
                            document.getElementById(`qty-${item.id}`).value = 0;
                        });
                                                
                    } else {
                        showNotification('Gagal menyimpan pesanan: ' + data.message, true);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan saat menyimpan pesanan', true);
                });
            } catch (error) {
                console.error('Error menyimpan pesanan:', error);
                showNotification('Terjadi kesalahan saat menyimpan pesanan', true);
            }
        }

        function formatWhatsAppMessage(orderData) {
            let message = `Halo, saya ingin memesan dari ${warungData.name}%0A%0A`;            
            message += `*Waktu Pemesanan:* ${new Date().toLocaleString('id-ID', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })}%0A%0A`;
            message += `*Nama:* ${orderData.customer.name}%0A`;
            message += `*Alamat:* ${orderData.customer.address}%0A`;
            message += `*No. Telepon:* ${orderData.customer.phone}%0A`;   
            
            // Tambahkan link Google Maps jika lokasi tersedia
            if (orderData.customer.location) {
                const mapsLink = `https://maps.google.com/?q=${orderData.customer.location.lat},${orderData.customer.location.lng}`;
                message += `*Lokasi:* ${mapsLink}%0A`;
            }         

            message += `*Jarak dari toko:* ${orderData.order_details.distance} km%0A%0A`;
            message += `*Detail Pesanan:*%0A`;
            
            orderData.items.forEach(item => {
                message += `- ${item.name} (x${item.quantity}) - Rp ${(item.price * item.quantity).toLocaleString('id-ID')}%0A`;
            });
            
            message += `%0A`;
            message += `Subtotal: Rp ${orderData.order_details.subtotal.toLocaleString('id-ID')}%0A`;
            message += `Biaya Servis: Rp ${orderData.order_details.service_fee.toLocaleString('id-ID')}%0A`;
            message += `Ongkir: Rp ${orderData.order_details.delivery_fee.toLocaleString('id-ID')}%0A`;
            message += `Pajak (${warungData.taxPercentage || 10}%): Rp ${orderData.order_details.tax_amount.toLocaleString('id-ID')}%0A`;
            message += `*Total: Rp ${orderData.order_details.total.toLocaleString('id-ID')}*%0A%0A`;
            
            // INSTRUKSI PEMBAYARAN YANG LENGKAP
            if (orderData.payment_method) {
                const pm = orderData.payment_method;
                message += `[PEMBAYARAN] *INSTRUKSI PEMBAYARAN* [PEMBAYARAN]%0A%0A`;
                message += `*Metode Pembayaran:* ${pm.type === 'bank' ? pm.bank_name : pm.ewallet_name}%0A%0A`;
                
                if (pm.type === 'bank') {
                    message += `*No. Rekening:*%0A`;
                    message += `${pm.account_number}%0A`;
                    message += `(Tekan dan tahan nomor rekening di atas untuk menyalin)%0A%0A`;
                    message += `*Atas Nama:* ${pm.account_name}%0A%0A`;
                    
                    message += `*Cara Transfer:*%0A`;
                    message += `1. Buka aplikasi mobile banking%0A`;
                    message += `2. Pilih transfer ke bank ${pm.bank_name}%0A`;
                    message += `3. Masukkan/salin no. rekening di atas%0A`;
                    message += `4. Masukkan nominal Rp ${orderData.order_details.total.toLocaleString('id-ID')}%0A`;
                    message += `5. Konfirmasi transfer%0A`;
                    message += `Mohon pastikan nomor Rekening dan Nama yang tertera dalam Account tujuan sudah benar. Kami tidak bertanggung jawab atas kesalahan pengiriman dana oleh konsumen%0A%0A`;
                    
                } else {
                    // Untuk e-wallet
                    const isHpBased = ['dana', 'gopay', 'ovo', 'linkaja'].includes(pm.ewallet_name.toLowerCase());
                    
                    message += `*${isHpBased ? 'No. HP' : 'ID/Akun'}:*%0A`;
                    message += `${pm.account_number}%0A`;
                    message += `(Tekan dan tahan nomor account di atas untuk menyalin)%0A%0A`;
                    message += `*Atas Nama:* ${pm.account_name}%0A%0A`;
                    
                    message += `*Cara Pembayaran:*%0A`;
                    message += `1. Buka aplikasi ${pm.ewallet_name}%0A`;
                    message += `2. Pilih transfer/uang%0A`;
                    message += `3. ${isHpBased ? 'Masukkan/salin no. HP di atas' : 'Masukkan ID/akun di atas'}%0A`;
                    message += `4. Masukkan nominal Rp ${orderData.order_details.total.toLocaleString('id-ID')}%0A`;
                    message += `5. Konfirmasi pembayaran%0A`;
                    message += `Mohon pastikan no HP/Account dan Nama yang tertera dalam Account tujuan sudah benar. Kami tidak bertanggung jawab atas kesalahan pengiriman dana oleh konsumen%0A%0A`;
                }
                
                if (pm.qr_code) {
                    message += `(QR Code) *QR Code tersedia pada halaman pemesanan*%0A`;
                    message += `Pilih sesuai dengan pilihan pembayaran ketika melakukan pemesanan%0A`;
                    message += `Download atau screenshot QR Code tersebut%0A`;
                    message += `Scan Image QR code untuk pembayaran cepat%0A%0A`;
                }
                
                message += `**PENTING**:%0A`;
                message += `• Order akan diproses setelah pembayaran diterima%0A`;
                message += `• Untuk mempercepat proses, harap kirim bukti transfer%0A`;               
                message += `• Pastikan nominal transfer sesuai%0A`;
                message += `• Simpan bukti transfer Anda%0A%0A`;
                
                message += `*Setelah transfer, balas chat ini dengan:*%0A`;
                message += `"Bukti transfer sudah dikirim"%0A`;
                message += `lalu kirim screenshot bukti transfer Anda%0A%0A`;
            }
            
            if (orderData.customer.notes) {
                message += `*Catatan Khusus:* ${orderData.customer.notes}%0A%0A`;
            }
            
            message += `Terima kasih! Kami tunggu pembayaran Anda.`;
            
            // Buka WhatsApp
            const phoneNumber = warungData.phone || '+628123456789';
            const whatsappUrl = `https://wa.me/${phoneNumber.replace('+', '')}?text=${message}`;
            window.open(whatsappUrl, '_blank');            
        }

        // Show notification
        function showNotification(message, isError = false) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = isError ? 'notification error' : 'notification';
            notification.classList.add('show');
            
            // Hide after 3 seconds
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }
        
        function openMobileCart() {
            document.getElementById('mobile-cart-popup').style.display = 'block';
            initMobileMap()
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        function closeMobileCart() {
            document.getElementById('mobile-cart-popup').style.display = 'none';
            document.body.style.overflow = 'auto'; // Enable scrolling again
        }

        // Update floating cart count
        function updateFloatingCartCount() {
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.getElementById('floating-cart-count').textContent = totalItems;
            
            // Show/hide floating button based on cart items
            if (totalItems > 0) {
                document.getElementById('floating-cart-btn').style.display = 'flex';
            } else {
                document.getElementById('floating-cart-btn').style.display = 'none';
            }
        }

        // Fungsi khusus untuk update tampilan mobile
        function updateMobileCartDisplay() {
            const cartItemsContainer = document.getElementById('mobile-cart-items');
            const cartSummary = document.getElementById('mobile-cart-summary');
            const orderButton = document.getElementById('mobile-order-btn');
            const paymentMethod = document.getElementById('mobile-payment-method').value;

            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<div class="empty-cart">Keranjang masih kosong</div>';
                cartSummary.style.display = 'none';
                orderButton.disabled = true;
                return;
            }
            
            // Update cart items
            cartItemsContainer.innerHTML = '';
            cart.forEach(item => {
                const itemElement = document.createElement('div');
                itemElement.className = 'cart-item';
                itemElement.innerHTML = `
                    <div class="cart-item-name">${item.name} (x${item.quantity})</div>
                    <div class="cart-item-price">Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</div>
                `;
                cartItemsContainer.appendChild(itemElement);
            });
            
            // Calculate totals (sama seperti desktop)
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const serviceFee = warungData.serviceFee || 0;
            const taxPercentage = warungData.taxPercentage || 0;
            const taxAmount = Math.round(subtotal * (taxPercentage / 100));
            
            const distance = parseFloat(document.getElementById('mobile-jarak').value) || 0;
            const freeDeliveryRadius = warungData.freeDeliveryRadius || 0;
            const deliveryFeePerKm = warungData.deliveryFeePerKm || 0;
            let deliveryFee = 0;
            
            if (distance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(distance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }
            
            const total = subtotal + serviceFee + deliveryFee + taxAmount;
            
            // Update summary untuk mobile
            document.getElementById('mobile-subtotal').textContent = `Rp ${subtotal.toLocaleString('id-ID')}`;
            document.getElementById('mobile-service-fee').textContent = `Rp ${serviceFee.toLocaleString('id-ID')}`;
            document.getElementById('mobile-delivery-fee').textContent = `Rp ${deliveryFee.toLocaleString('id-ID')}`;
            document.getElementById('mobile-tax-amount').textContent = `Rp ${taxAmount.toLocaleString('id-ID')}`;
            document.getElementById('mobile-total-amount').textContent = `Rp ${total.toLocaleString('id-ID')}`;
            
            cartSummary.style.display = 'block';
            
            // Enable/disable order button
            const name = document.getElementById('mobile-customer-name').value.trim();
            const address = document.getElementById('mobile-customer-address').value.trim();
            const phone = document.getElementById('mobile-customer-phone').value.trim();
            
            orderButton.disabled = !(name && address && phone && cart.length > 0 && paymentMethod);
        }
        
        // Fungsi hitung jarak untuk mobile cart
        function calculateMobileDistance(userPos) {
            const R = 6371; // Radius bumi dalam km
            const dLat = (userPos.lat - restaurantLocation.lat) * Math.PI / 180;
            const dLon = (userPos.lng - restaurantLocation.lng) * Math.PI / 180;
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(restaurantLocation.lat * Math.PI / 180) * 
                Math.cos(userPos.lat * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c;
            
            // Pembulatan ke atas ke 1 desimal
            const roundedDistance = Math.ceil(distance * 10) / 10;
            document.getElementById('mobile-jarak-display').textContent = `${roundedDistance} km`;
            document.getElementById('mobile-jarak').value = roundedDistance;
            
            // Perhitungan ongkir
            const freeDeliveryRadius = warungData.freeDeliveryRadius || 0;
            const deliveryFeePerKm = warungData.deliveryFeePerKm || 0;
            let deliveryFee = 0;
            
            if (roundedDistance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(roundedDistance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }
            
            // Update delivery fee di UI mobile
            document.getElementById('mobile-delivery-fee').textContent = `Rp ${deliveryFee.toLocaleString('id-ID')}`;
            
            // Update cart display mobile
            updateMobileCartDisplay();
        }

        function initMobileMap() {
            if (document.getElementById('mobile-mini-map')) {
                const mobileMap = L.map('mobile-mini-map').setView([restaurantLocation.lat, restaurantLocation.lng], 14);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(mobileMap);

                // Marker restoran
                L.marker([restaurantLocation.lat, restaurantLocation.lng])
                    .addTo(mobileMap)
                    .bindPopup(`<b>${warungData.name}</b><br>${warungData.address}`)
                    .openPopup();

                // Marker pengguna - simpan ke variabel
                const mobileUserMarker = L.marker([restaurantLocation.lat, restaurantLocation.lng], {
                    draggable: true
                }).addTo(mobileMap);
                
                // Event saat marker digeser - PERBAIKAN: simpan lokasi
                mobileUserMarker.on('dragend', function(e) {
                    const pos = mobileUserMarker.getLatLng();
                    
                    // Simpan ke hidden fields dan variabel global
                    document.getElementById('mobile-lokasi-lat').value = pos.lat;
                    document.getElementById('mobile-lokasi-lng').value = pos.lng;
                    userLocation = { lat: pos.lat, lng: pos.lng }; // Update global variable
                    
                    calculateMobileDistance(pos);                    
                });
                
                // Hitung jarak awal
                calculateMobileDistance({
                    lat: restaurantLocation.lat,
                    lng: restaurantLocation.lng
                });
            }
        }

        function placeMobileOrder() {
            const name = document.getElementById('mobile-customer-name').value.trim();
            const address = document.getElementById('mobile-customer-address').value.trim();
            const phone = document.getElementById('mobile-customer-phone').value.trim();
            const distance = document.getElementById('mobile-jarak').value;
            const notes = document.getElementById('mobile-customer-notes').value.trim();
            const paymentMethodId = document.getElementById('mobile-payment-method').value; // Dapatkan ID metode pembayaran
            
            // DAPATKAN LOKASI DARI MOBILE FORM
            const lat = parseFloat(document.getElementById('mobile-lokasi-lat').value);
            const lng = parseFloat(document.getElementById('mobile-lokasi-lng').value);
            const mobileUserLocation = { lat, lng };
            
            if (!name || !address || !phone || !paymentMethodId) {
                showNotification('Harap isi semua data pemesan dan pilih metode pembayaran', true);
                return;
            }
            
            if (cart.length === 0) {
                showNotification('Keranjang masih kosong', true);
                return;
            }
            
            // Cari metode pembayaran yang dipilih dari data PHP
            const selectedPaymentMethod = <?php echo json_encode($paymentMethods); ?>.find(method => method.id === paymentMethodId);
            
            if (!selectedPaymentMethod) {
                showNotification('Metode pembayaran tidak valid', true);
                return;
            }
            
            const selectedPayment = document.getElementById('payment-method').value;
            if (selectedPayment) {
                showPaymentQRCode(selectedPayment, 'payment-qr-desktop');
            }
            
            const selectedMobilePayment = document.getElementById('mobile-payment-method').value;
            if (selectedMobilePayment) {
                showPaymentQRCode(selectedMobilePayment, 'payment-qr-mobile');
            }
            
            // Calculate totals
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const serviceFee = warungData.serviceFee || 0;
            const taxPercentage = warungData.taxPercentage || 0;
            const taxAmount = Math.round(subtotal * (taxPercentage / 100));
            
            // Get delivery fee
            const freeDeliveryRadius = warungData.freeDeliveryRadius || 2;
            const deliveryFeePerKm = warungData.deliveryFeePerKm || 5000;
            let deliveryFee = 0;
            
            if (distance > freeDeliveryRadius) {
                const kmLebih = Math.ceil(distance - freeDeliveryRadius);
                deliveryFee = kmLebih * deliveryFeePerKm;
            }
            
            const total = subtotal + serviceFee + deliveryFee + taxAmount;
            
            // Simpan data pesanan ke server
            try {
                const orderData = {
                    customer: {
                        name: name,
                        address: address,
                        phone: phone,
                        location: mobileUserLocation,
                        notes: notes
                    },
                    items: cart,
                    order_details: {
                        subtotal: subtotal,
                        service_fee: serviceFee,
                        delivery_fee: deliveryFee,
                        tax_amount: taxAmount,
                        total: total,
                        distance: parseFloat(distance)
                    },
                    payment_method: selectedPaymentMethod, // Tambahkan metode pembayaran
                    timestamp: new Date().toLocaleString('id-ID', { 
                        weekday: 'long', 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }),
                    status: 'pending'
                };
                
                // Kirim data ke API
                fetch('api.php?action=save_order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        order: orderData
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Format pesan WhatsApp setelah berhasil menyimpan
                        formatWhatsAppMessage(orderData);
                        showNotification('Pesanan berhasil dibuat! Silakan lanjutkan di WhatsApp.');
                        
                        // Reset cart setelah berhasil order
                        cart = [];
                        updateCartDisplay();
                        updateMobileCartDisplay();
                        updateFloatingCartCount();
                        
                        // Reset quantity inputs
                        allMenuItems.forEach(item => {
                            document.getElementById(`qty-${item.id}`).value = 0;
                        });
                    } else {
                        showNotification('Gagal menyimpan pesanan: ' + data.message, true);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan saat menyimpan pesanan', true);
                });
            } catch (error) {
                console.error('Error menyimpan pesanan:', error);
                showNotification('Terjadi kesalahan saat menyimpan pesanan', true);
            }
        }
        
        // Fungsi untuk copy teks ke clipboard
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showNotification('✓ Berhasil disalin ke clipboard');
            }).catch(err => {
                console.error('Gagal menyalin teks: ', err);
                showNotification('❌ Gagal menyalin teks', true);
            });
        }

        // Contoh penggunaan di HTML (opsional untuk tampilan yang lebih interaktif)
        // <span id="account-number">082128037436</span>
        // <button class="copy-btn" onclick="copyToClipboard('082128037436')">Salin</button>
        
        // Fungsi untuk mendapatkan detail payment method berdasarkan ID
        function getPaymentMethodDetails(paymentMethodId) {
            const paymentMethods = <?php echo json_encode($paymentMethods); ?>;
            return paymentMethods.find(method => method.id === paymentMethodId);
        }

        // Fungsi untuk menampilkan QR code pembayaran
        function showPaymentQRCode(paymentMethodId, containerId) {
            const paymentMethod = getPaymentMethodDetails(paymentMethodId);
            const qrContainer = document.getElementById(containerId);
            
            if (!paymentMethod || !paymentMethod.qr_code) {
                qrContainer.style.display = 'none';
                return;
            }
            
            // Tampilkan QR code
            qrContainer.innerHTML = `
                <div class="payment-qr-section">
                    <h4>QR Code Pembayaran</h4>
                    <div class="qr-code-container">
                        <img src="${paymentMethod.qr_code}" alt="QR Code ${paymentMethod.type === 'bank' ? paymentMethod.bank_name : paymentMethod.ewallet_name}" class="qr-code-image" onclick="zoomQRCode(this)">
                        <div class="payment-info-box">
                            <p><strong>${paymentMethod.type === 'bank' ? 'No. Rekening' : 'No. Account'}:</strong> ${paymentMethod.account_number}</p>
                            <p><strong>Atas Nama:</strong> ${paymentMethod.account_name}</p>
                            <button class="copy-btn" onclick="copyToClipboard('${paymentMethod.account_number}')">Salin</button>
                        </div>
                        <button class="download-qr-btn" onclick="downloadQRCode('${paymentMethod.qr_code}', '${paymentMethod.account_number}', '${paymentMethod.account_name}', '${paymentMethod.type === 'bank' ? paymentMethod.bank_name : paymentMethod.ewallet_name}')">
                            <i class="fas fa-download"></i> Download QR Code
                        </button>
                    </div>
                </div>
            `;
            qrContainer.style.display = 'block';
        }

        // Fungsi untuk zoom QR code
        function zoomQRCode(imgElement) {
            // Buat modal untuk zoom
            const modal = document.createElement('div');
            modal.style.position = 'fixed';
            modal.style.top = '0';
            modal.style.left = '0';
            modal.style.width = '100%';
            modal.style.height = '100%';
            modal.style.backgroundColor = 'rgba(0,0,0,0.8)';
            modal.style.display = 'flex';
            modal.style.justifyContent = 'center';
            modal.style.alignItems = 'center';
            modal.style.zIndex = '10000';
            modal.onclick = function() {
                document.body.removeChild(modal);
            };
            
            const zoomedImg = document.createElement('img');
            zoomedImg.src = imgElement.src;
            zoomedImg.style.maxWidth = '90%';
            zoomedImg.style.maxHeight = '90%';
            zoomedImg.style.objectFit = 'contain';
            
            modal.appendChild(zoomedImg);
            document.body.appendChild(modal);
        }

        // Fungsi untuk download QR code
        function downloadQRCode(qrUrl, accountNumber, accountName, providerName) {
            // Buat canvas untuk menggabungkan QR code dengan teks
            const img = new Image();
            img.crossOrigin = 'Anonymous';
            img.onload = function() {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                
                // Ukuran canvas (QR code + ruang untuk teks)
                canvas.width = img.width;
                canvas.height = img.height + 100; // Tambahan ruang untuk teks
                
                // Background putih
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                
                // Gambar QR code
                ctx.drawImage(img, 0, 0, img.width, img.height);
                
                // Tambahkan teks informasi
                ctx.fillStyle = 'black';
                ctx.font = '16px Arial';
                ctx.textAlign = 'center';
                ctx.fillText(`${providerName} - ${accountNumber}`, canvas.width / 2, img.height + 30);
                ctx.fillText(`A/N: ${accountName}`, canvas.width / 2, img.height + 60);
                
                // Konversi ke data URL dan download
                const dataUrl = canvas.toDataURL('image/png');
                const link = document.createElement('a');
                link.download = `QR-Payment-${providerName}.png`;
                link.href = dataUrl;
                link.click();
            };
            img.src = qrUrl;
            showNotification('✓ Berhasil download QR Code');
        }

        // Fungsi untuk mengatur posisi notifikasi pada tampilan mobile
        function adjustNotificationPosition() {
            const notification = document.getElementById('notification');
            const mobileCartPopup = document.getElementById('mobile-cart-popup');
            
            // Jika notifikasi dan mobile cart sedang ditampilkan
            if (notification && mobileCartPopup && mobileCartPopup.style.display === 'block') {
                // Cek apakah perangkat adalah mobile
                if (window.innerWidth <= 768) {
                    // Atur posisi notifikasi lebih rendah (di atas keyboard)
                    notification.style.top = 'auto';
                    notification.style.bottom = '300px';
                } else {
                    // Kembalikan ke posisi semula untuk desktop
                    notification.style.top = '20px';
                    notification.style.bottom = 'auto';
                }
            } else {
                // Kembalikan ke posisi semula
                notification.style.top = '20px';
                notification.style.bottom = 'auto';
            }
        }

        function filterMenu(searchTerm = '', categoryId = 'all') {
            const menuItems = document.querySelectorAll('.menu-item');
            let hasVisibleItems = false;

            menuItems.forEach(item => {
                const itemName = item.querySelector('.menu-name').textContent.toLowerCase();
                const itemDescription = item.querySelector('.menu-description').textContent.toLowerCase();
                const itemCategory = item.getAttribute('data-category');

                const matchesSearch = searchTerm === '' || 
                    itemName.includes(searchTerm.toLowerCase()) || 
                    itemDescription.includes(searchTerm.toLowerCase());
                const matchesCategory = categoryId === 'all' || itemCategory === categoryId;

                if (matchesSearch && matchesCategory) {
                    item.style.display = 'block';
                    item.style.animation = 'fadeIn 0.3s forwards';
                    hasVisibleItems = true;
                } else {
                    item.style.display = 'none';
                }
            });

            // Jika tidak ada item yang cocok
            if (!hasVisibleItems && searchTerm !== '') {
                showNotification('Menu tidak ditemukan', true);
            }
        }
        
    </script>

    <!-- Modal untuk akses admin -->
    <div id="adminAccessModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAdminModal()">&times;</span>
            <h2>Akses Admin</h2>
            <p>Masukkan kode akses untuk masuk ke halaman admin:</p>
            <input type="password" id="adminAccessCode" class="form-control" placeholder="Masukkan kode akses">
            <p id="accessError" style="color: red; display: none;">Kode akses salah!</p>
            <button onclick="checkAccessCode()" class="btn-wa" style="margin-top: 10px; width: 100%;">Masuk</button>
        </div>
    </div>

    <!-- Floating cart button for mobile -->
    <div id="floating-cart-btn" class="floating-cart-btn">
        <i class="fas fa-shopping-basket"></i>
        <span id="floating-cart-count" class="cart-count">0</span>
    </div>

    <!-- Mobile cart popup -->
    <div id="mobile-cart-popup" class="mobile-cart-popup">
        <div class="mobile-cart-container">
            <div class="mobile-cart-header">
                <h2>Keranjang Belanja</h2>
                <button class="close-cart" onclick="closeMobileCart()">&times;</button>
            </div>
            
            <div id="mobile-cart-items" class="cart-items">
                <div class="empty-cart">Keranjang masih kosong</div>
            </div>
            
            <div id="mobile-cart-summary" class="cart-summary" style="display: none;">
                <!-- Sama seperti cart-summary di desktop -->
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="mobile-subtotal">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Biaya Servis:</span>
                    <span id="mobile-service-fee">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Ongkir:</span>
                    <span id="mobile-delivery-fee">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (<?php echo $shopSettings['taxPercentage'] ?? 10; ?>%):</span>
                    <span id="mobile-tax-amount">Rp 0</span>
                </div>
                <div class="summary-row total-row">
                    <span>Total:</span>
                    <span id="mobile-total-amount">Rp 0</span>
                </div>
            </div>
            
            <div class="customer-form">
                <!-- Sama seperti form di desktop -->
                <div class="form-group">
                    <label for="mobile-customer-name">👤 Nama Pemesan</label>
                    <input type="text" id="mobile-customer-name" class="form-control" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group">
                    <label for="mobile-customer-address">🏠 Alamat</label>
                    <textarea id="mobile-customer-address" class="form-control" rows="2" required placeholder="Masukkan alamat lengkap"></textarea>
                </div>
                <div class="form-group">
                    <label for="mobile-customer-phone">📞 No. Telepon</label>
                    <input type="tel" id="mobile-customer-phone" class="form-control" required placeholder="Contoh: 08123456789">
                </div>
                <div class="form-group">
                    <label for="mobile-payment-method">💳 Metode Pembayaran</label>
                    <select id="mobile-payment-method" class="form-control" required>
                        <option value="">-- Pilih Metode Pembayaran --</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?php echo htmlspecialchars($method['id']); ?>">
                                <?php 
                                if ($method['type'] === 'bank') {
                                    echo htmlspecialchars($method['bank_name'] . ' - ' . $method['account_name']);
                                } else {
                                    echo htmlspecialchars($method['ewallet_name'] . ' - ' . $method['account_name']);
                                }
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="payment-qr-mobile" class="payment-qr-container" style="display: none;"></div>                
                <div class="form-group">
                    <span>Silakan geser pin point sesuai lokasi Anda, Gunakan Zoom supaya lebih akurat, lalu atur metode pembayaran Anda</span>                                    
                    <label>📍 Pin Lokasi Anda</label>
                    <div class="map-container">
                        <div id="mobile-mini-map"></div>
                    </div>
                    <div class="distance-info">
                        <strong>Jarak:</strong> <span id="mobile-jarak-display">0 km</span>
                        <input type="hidden" id="mobile-jarak" name="mobile-jarak" value="0">
                    </div>
                    <!-- Dalam mobile-cart-container, tambahkan setelah distance-info -->
                    <input type="hidden" id="mobile-lokasi-lat" name="mobile-lokasi-lat" value="<?php echo $restaurantLocation['lat']; ?>">
                    <input type="hidden" id="mobile-lokasi-lng" name="mobile-lokasi-lng" value="<?php echo $restaurantLocation['lng']; ?>">
                </div>                
                <div class="form-group">
                    <label for="mobile-customer-notes">📝 Catatan Tambahan</label>
                    <textarea id="mobile-customer-notes" class="form-control" rows="3" placeholder="Masukkan catatan khusus untuk pesanan (opsional)"></textarea>
                </div>
                <button id="mobile-order-btn" class="btn-wa" disabled>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.465 3.488"/>
                    </svg>
                    📱 Pesan via WhatsApp
                </button>
            </div>
        </div>
    </div>

</body>
</html>