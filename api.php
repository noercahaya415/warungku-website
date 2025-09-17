<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Fungsi untuk membaca data dari file JSON
function readData($filename) {
    // Periksa apakah folder data ada dan bisa ditulisi
    $dataDir = 'data';
    if (!is_dir($dataDir)) {
        if (!mkdir($dataDir, 0777, true)) {
            return ['error' => 'Tidak dapat membuat folder data'];
        }
    }
    
    if (!file_exists($filename)) {
        // Jika file tidak ada, kembalikan array kosong
        return [];
    }
    
    $data = file_get_contents($filename);
    if ($data === false) {
        return ['error' => 'Tidak dapat membaca file data'];
    }
    
    return json_decode($data, true) ?: [];
}

// Fungsi untuk menyimpan data ke file JSON
function saveData($filename, $data) {
    $dir = dirname($filename);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0777, true)) {
            return ['error' => 'Tidak dapat membuat folder data'];
        }
    }
    
    $result = file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    if ($result === false) {
        return ['error' => 'Tidak dapat menulis ke file data. Pastikan folder data memiliki izin tulis.'];
    }
    
    return true;
}

// Load data kategori
$kategoriFile = 'data/kategori.json';
$kategoriData = [];

if (file_exists($kategoriFile)) {
    $kategoriJson = file_get_contents($kategoriFile);
    $kategoriData = json_decode($kategoriJson, true);
    
    // Filter hanya kategori yang aktif
    $kategoriData = array_filter($kategoriData, function($kategori) {
        return $kategori['status'] === 'active';
    });
}

// Modifikasi fungsi createBackup
function createBackup($type) {
    $backupDir = 'data/backup';
    if (!is_dir($backupDir)) {
        if (!mkdir($backupDir, 0777, true)) {
            return ['success' => false, 'message' => 'Tidak dapat membuat folder backup'];
        }
    }
    
    $timestamp = date('Y-m-d_His');
    $sourceFile = '';
    $backupFile = '';
    
    if ($type === 'settings') {
        $sourceFile = 'data/shop_settings.json';
        $backupFile = $backupDir . '/settings_backup_' . $timestamp . '.json';
    } elseif ($type === 'categories') {
        $sourceFile = 'data/kategori.json';
        $backupFile = $backupDir . '/categories_backup_' . $timestamp . '.json';    
    } elseif ($type === 'menu') {
        $sourceFile = 'data/menu.json';
        $backupFile = $backupDir . '/menu_backup_' . $timestamp . '.json';
    } elseif ($type === 'orders') {
        $sourceFile = 'data/orders.json';
        $backupFile = $backupDir . '/orders_backup_' . $timestamp . '.json';
    } elseif ($type === 'payment') {        
        $sourceFile = 'data/payment_settings.json';
        $backupFile = $backupDir . '/payment_backup_' . $timestamp . '.json';
    } elseif ($type === 'all') {
        // Backup semua data sekaligus
        $results = [];
        $results[] = createBackup('settings');
        $results[] = createBackup('kategori');
        $results[] = createBackup('menu');
        $results[] = createBackup('orders');        
        $results[] = createBackup('payment'); // Tambahkan ini
        
        $success = true;
        $messages = [];
        foreach ($results as $result) {
            if (!$result['success']) {
                $success = false;
            }
            $messages[] = $result['message'];
        }
        
        return [
            'success' => $success,
            'message' => implode('; ', $messages)
        ];
    } else {
        return ['success' => false, 'message' => 'Tipe backup tidak valid'];
    }
    
    if (!file_exists($sourceFile)) {
        return ['success' => false, 'message' => 'File sumber tidak ditemukan'];
    }
    
    // Membaca data asli
    $data = readData($sourceFile);
    if (isset($data['error'])) {
        return ['success' => false, 'message' => $data['error']];
    }
    
    // Menyimpan backup
    $result = saveData($backupFile, $data);
    if ($result === true) {
        return ['success' => true, 'message' => 'Backup berhasil dibuat', 'filename' => basename($backupFile)];
    } else {
        return ['success' => false, 'message' => 'Gagal membuat backup: ' . $result['error']];
    }
}

// Ganti fungsi listBackups dengan yang ini
function listBackups() {
    $backupDir = 'data/backup';
    $backups = [
        'settings' => [],
        'categories' => [], // PERUBAHAN: dari 'orders' ke 'categories'
        'menu' => [],
        'orders' => [],        
        'payment' => []
    ];
    
    if (!is_dir($backupDir)) {
        return $backups;
    }
    
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        if (strpos($file, 'settings_backup_') === 0) {
            $backups['settings'][] = [
                'filename' => $file,
                'created' => filemtime($backupDir . '/' . $file),
                'size' => filesize($backupDir . '/' . $file)
            ];
        } elseif (strpos($file, 'categories_backup_') === 0) {
            $backups['categories'][] = [ // PERUBAHAN: dari 'orders' ke 'categories'
                'filename' => $file,
                'created' => filemtime($backupDir . '/' . $file),
                'size' => filesize($backupDir . '/' . $file)
            ];
        } elseif (strpos($file, 'orders_backup_') === 0) {
            $backups['orders'][] = [
                'filename' => $file,
                'created' => filemtime($backupDir . '/' . $file),
                'size' => filesize($backupDir . '/' . $file)
            ];
        } elseif (strpos($file, 'menu_backup_') === 0) {
            $backups['menu'][] = [
                'filename' => $file,
                'created' => filemtime($backupDir . '/' . $file),
                'size' => filesize($backupDir . '/' . $file)
            ];
        } elseif (strpos($file, 'payment_backup_') === 0) {
            $backups['payment'][] = [
                'filename' => $file,
                'created' => filemtime($backupDir . '/' . $file),
                'size' => filesize($backupDir . '/' . $file)
            ];
        }
    }
    
    // Urutkan berdasarkan tanggal dibuat (terbaru pertama)
    foreach ($backups as $type => $items) {
        usort($backups[$type], function($a, $b) {
            return $b['created'] - $a['created'];
        });
    }
    
    return $backups;
}

// Ganti fungsi restoreBackup dengan yang ini
function restoreBackup($filename) {
    $backupDir = 'data/backup';
    $backupFile = $backupDir . '/' . $filename;
    
    if (!file_exists($backupFile)) {
        return ['success' => false, 'message' => 'File backup tidak ditemukan'];
    }
    
    $targetFile = '';
    if (strpos($filename, 'menu_backup_') === 0) {
        $targetFile = 'data/menu.json';
    } elseif (strpos($filename, 'categories_backup_') === 0) {
        $targetFile = 'data/kategori.json';
    } elseif (strpos($filename, 'orders_backup_') === 0) {
        $targetFile = 'data/orders.json';
    } elseif (strpos($filename, 'settings_backup_') === 0) {
        $targetFile = 'data/shop_settings.json';
    } elseif (strpos($filename, 'payment_backup_') === 0) {
        $targetFile = 'data/payment_settings.json';
    } else {
        return ['success' => false, 'message' => 'File backup tidak valid'];
    }
    
    // Membaca data dari backup
    $backupData = readData($backupFile);
    if (isset($backupData['error'])) {
        return ['success' => false, 'message' => $backupData['error']];
    }
    
    // Menyimpan data ke file asli
    $result = saveData($targetFile, $backupData);
    if ($result === true) {
        return ['success' => true, 'message' => 'Restore berhasil dilakukan'];
    } else {
        return ['success' => false, 'message' => 'Gagal melakukan restore: ' . $result['error']];
    }
}

// Fungsi untuk menghapus backup
function deleteBackup($filename) {
    $backupDir = 'data/backup';
    $backupFile = $backupDir . '/' . $filename;
    
    if (!file_exists($backupFile)) {
        return ['success' => false, 'message' => 'File backup tidak ditemukan'];
    }
    
    if (!unlink($backupFile)) {
        return ['success' => false, 'message' => 'Gagal menghapus backup'];
    }
    
    return ['success' => true, 'message' => 'Backup berhasil dihapus'];
}

// Fungsi untuk mendownload backup
function downloadBackup($filename) {
    $backupDir = 'data/backup';
    $backupFile = $backupDir . '/' . $filename;
    
    if (!file_exists($backupFile)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'File backup tidak ditemukan']);
        return;
    }
    
    // Set headers untuk download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($backupFile) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($backupFile));
    
    // Clear output buffer
    flush();
    
    // Read file and output to browser
    readfile($backupFile);
    exit;
}

// Tangani permintaan berdasarkan action
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_shop_settings':
        $settings = readData('data/shop_settings.json');
        echo json_encode($settings);
        break;
        
    case 'save_shop_settings':
        $input = json_decode(file_get_contents('php://input'), true);
        $result = saveData('data/shop_settings.json', $input);
        if ($result === true) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode($result);
        }
        break;
    
    case 'get_categories':
    $categories = readData('data/kategori.json');
    echo json_encode($categories);
    break;

    case 'save_category':
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Baca data kategori
        $categories = [];
        $kategoriFile = 'data/kategori.json';
        
        if (file_exists($kategoriFile)) {
            $categoriesData = file_get_contents($kategoriFile);
            $categories = json_decode($categoriesData, true) ?: [];
        }
        
        // Pastikan $categories adalah array
        if (!is_array($categories)) {
            $categories = [];
        }
        
        if (isset($input['id'])) {
            // Edit kategori yang sudah ada
            $found = false;
            foreach ($categories as $key => $category) {
                if ($category['id'] == $input['id']) {
                    $categories[$key] = $input;
                    $found = true;
                    break;
                }
            }
            
            // Jika tidak ditemukan, tambahkan sebagai baru
            if (!$found) {
                $categories[] = $input;
            }
        } else {
            // Tambah kategori baru - generate ID
            $newId = 1;
            if (!empty($categories)) {
                $ids = array_column($categories, 'id');
                if (!empty($ids)) {
                    $newId = max($ids) + 1;
                }
            }
            $input['id'] = $newId;
            $categories[] = $input;
        }
        
        // Simpan ke file
        if (file_put_contents($kategoriFile, json_encode($categories, JSON_PRETTY_PRINT))) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan kategori']);
        }
        break;

    case 'delete_category':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            echo json_encode(['success' => false, 'message' => 'ID kategori tidak valid']);
            break;
        }
        
        $categories = readData('data/kategori.json');
        
        // Filter untuk menghapus kategori dengan ID yang sesuai
        $filteredCategories = array_filter($categories, function($category) use ($input) {
            return $category['id'] !== $input['id'];
        });
        
        // Simpan data yang sudah difilter
        $result = saveData('data/kategori.json', array_values($filteredCategories));
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus kategori: ' . $result['error']]);
        }
        break;

    case 'toggle_category_status':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id']) || !isset($input['status'])) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
            break;
        }
        
        $categories = readData('data/kategori.json');
        
        $found = false;
        foreach ($categories as $key => $category) {
            if ($category['id'] == $input['id']) {
                $categories[$key]['status'] = $input['status'];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
            break;
        }
        
        $result = saveData('data/kategori.json', $categories);
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Status kategori berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update status: ' . $result['error']]);
        }
        break;    
    
        case 'get_menu':
            $category = $_GET['category'] ?? '';
            $menu = [];
            if (file_exists('data/menu.json')) {
                $menuData = file_get_contents('data/menu.json');
                $menu = json_decode($menuData, true) ?: [];
            }
        
            // Filter by category
            if (!empty($category)) {
                $menu = array_filter($menu, function($item) use ($category) {
                    return isset($item['category_id']) && $item['category_id'] == $category;
                });
            }
        
            echo json_encode(array_values($menu));
            break;
        
    case 'save_menu':
        $input = json_decode(file_get_contents('php://input'), true);
        $menu = readData('data/menu.json');
        
        // Pastikan menu adalah array
        if (empty($menu) || !is_array($menu)) {
            $menu = [];
        }
        
        // Jika menu masih dalam format lama dengan kategori, konversi ke array biasa
        if (isset($menu['food']) || isset($menu['drink']) || isset($menu['snack'])) {
            $newMenu = [];
            foreach (['food', 'drink', 'snack'] as $cat) {
                if (isset($menu[$cat]) && is_array($menu[$cat])) {
                    foreach ($menu[$cat] as $item) {
                        $item['category'] = $cat;
                        $newMenu[] = $item;
                    }
                }
            }
            $menu = $newMenu;
        }
        
        // Generate ID baru jika menu baru
        if (empty($input['id'])) {
            $newId = 1;
            if (!empty($menu)) {
                $ids = array_column($menu, 'id');
                if (!empty($ids)) {
                    $newId = max($ids) + 1;
                }
            }
            $input['id'] = $newId;
            
            // Tambahkan menu baru
            $menu[] = $input;
        } else {
            // Update menu yang sudah ada
            $found = false;
            foreach ($menu as $key => $item) {
                if ($item['id'] == $input['id']) {
                    $menu[$key] = $input;
                    $found = true;
                    break;
                }
            }
            
            // Jika tidak ditemukan, tambahkan sebagai menu baru
            if (!$found) {
                $menu[] = $input;
            }
        }
        
        $result = saveData('data/menu.json', $menu);
        if ($result === true) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode($result);
        }
        break;
        
    case 'delete_menu_item':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['id'])) {
            echo json_encode(['success' => false, 'message' => 'ID menu tidak valid']);
            break;
        }
        
        $menu = readData('data/menu.json');
        
        // Filter untuk menghapus item dengan ID yang sesuai
        $filteredMenu = array_filter($menu, function($item) use ($input) {
            return $item['id'] !== $input['id'];
        });
        
        // Simpan data yang sudah difilter
        $result = saveData('data/menu.json', array_values($filteredMenu));
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Menu item berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus menu item: ' . $result['error']]);
        }
        break;
        
    case 'save_order':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['order'])) {
            echo json_encode(['success' => false, 'message' => 'Data order tidak valid']);
            break;
        }
        
        $orderData = $input['order'];
        
        // Validasi data order
        if (empty($orderData['customer']) || empty($orderData['items']) || empty($orderData['order_details'])) {
            echo json_encode(['success' => false, 'message' => 'Data order tidak lengkap']);
            break;
        }
        
        // Baca data orders yang sudah ada
        $orders = readData('data/orders.json');
        if (isset($orders['error'])) {
            echo json_encode(['success' => false, 'message' => $orders['error']]);
            break;
        }
        
        // Pastikan $orders adalah array
        if (!is_array($orders)) {
            $orders = [];
        }
        
        // Generate ID unik untuk order
        $orderId = 'ORD_' . date('YmdHis') . '_' . uniqid();
        $orderData['id'] = $orderId;
        $orderData['created_at'] = date('Y-m-d H:i:s');
        $orderData['status'] = 'pending'; // Status default
        
        // Tambahkan order baru
        $orders[] = $orderData;
        
        // Simpan ke file
        $result = saveData('data/orders.json', $orders);
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Order berhasil disimpan', 'order_id' => $orderId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan order: ' . $result['error']]);
        }
        break;
    
    case 'get_orders_by_status':
        $status = $_GET['status'] ?? 'all';
        $orders = readData('data/orders.json');
        
        if (isset($orders['error'])) {
            echo json_encode(['success' => false, 'message' => $orders['error']]);
            break;
        }
        
        // Filter berdasarkan status jika bukan 'all'
        if ($status !== 'all') {
            $filteredOrders = array_filter($orders, function($order) use ($status) {
                return ($order['status'] ?? 'pending') === $status;
            });
            echo json_encode(['success' => true, 'orders' => array_values($filteredOrders)]);
        } else {
            echo json_encode(['success' => true, 'orders' => $orders]);
        }
        break;

    case 'update_order_status':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['order_id']) || !isset($input['status'])) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
            break;
        }
        
        $orders = readData('data/orders.json');
        if (isset($orders['error'])) {
            echo json_encode(['success' => false, 'message' => $orders['error']]);
            break;
        }
        
        $found = false;
        foreach ($orders as $key => $order) {
            if ($order['id'] === $input['order_id']) {
                $orders[$key]['status'] = $input['status'];
                $orders[$key]['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan']);
            break;
        }
        
        $result = saveData('data/orders.json', $orders);
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Status order berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update status: ' . $result['error']]);
        }
        break;
    
    case 'get_all_orders':
        $orders = readData('data/orders.json');
        if (isset($orders['error'])) {
            echo json_encode(['success' => false, 'message' => $orders['error']]);
        } else {
            // Pastikan $orders adalah array
            if (!is_array($orders)) {
                $orders = [];
            }
            echo json_encode(['success' => true, 'orders' => $orders]);
        }
        break;

    case 'delete_order':
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['order_id'])) {
            echo json_encode(['success' => false, 'message' => 'Order ID tidak valid']);
            break;
        }
        
        $orders = readData('data/orders.json');
        if (isset($orders['error'])) {
            echo json_encode(['success' => false, 'message' => $orders['error']]);
            break;
        }
        
        // Filter untuk menghapus order dengan ID yang sesuai
        $filteredOrders = array_filter($orders, function($order) use ($input) {
            return $order['id'] !== $input['order_id'];
        });
        
        // Simpan data yang sudah difilter
        $result = saveData('data/orders.json', array_values($filteredOrders));
        if ($result === true) {
            echo json_encode(['success' => true, 'message' => 'Order berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus order: ' . $result['error']]);
        }
        break;
    
    case 'create_backup':
        $backupType = $_GET['type'] ?? '';
        $result = createBackup($backupType);
        echo json_encode($result);
        break;

    case 'list_backups':
        $backups = listBackups();
        echo json_encode($backups);
        break;

    case 'restore_backup':
        $input = json_decode(file_get_contents('php://input'), true);
        $filename = $input['filename'] ?? '';
        $result = restoreBackup($filename);
        echo json_encode($result);
        break;

    case 'delete_backup':
        $input = json_decode(file_get_contents('php://input'), true);
        $filename = $input['filename'] ?? '';
        $result = deleteBackup($filename);
        echo json_encode($result);
        break;
    
    case 'download_backup':
        $filename = $_GET['filename'] ?? '';
        downloadBackup($filename);
        break;

        case 'get_payment_methods':
            $paymentFile = 'data/payment_settings.json';
            $paymentMethods = [];
            
            if (file_exists($paymentFile)) {
                $paymentData = file_get_contents($paymentFile);
                $paymentMethods = json_decode($paymentData, true) ?: [];
                
                // Debug: log data yang dibaca
                error_log("Payment methods data: " . print_r($paymentMethods, true));
            } else {
                // Jika file tidak ada, buat file kosong
                file_put_contents($paymentFile, json_encode([]));
            }
            
            echo json_encode(['success' => true, 'methods' => $paymentMethods]);
            break;
    
        case 'save_payment_method':
            $input = json_decode(file_get_contents('php://input'), true);
            $paymentFile = 'data/payment_settings.json'; // Perbaiki path
            
            // Load existing payment methods
            $paymentMethods = [];
            if (file_exists($paymentFile)) {
                $paymentData = file_get_contents($paymentFile);
                $paymentMethods = json_decode($paymentData, true) ?: [];
            }
            
            // Check if editing existing method
            if (isset($input['id'])) {
                $found = false;
                foreach ($paymentMethods as &$method) {
                    if ($method['id'] === $input['id']) {
                        // Update existing method
                        $method = array_merge($method, $input);
                        $found = true;
                        break;
                    }
                }
                
                // If not found, add as new
                if (!$found) {
                    $paymentMethods[] = $input;
                }
            } else {
                // Add new method
                $input['id'] = 'pay_' . time();
                $paymentMethods[] = $input;
            }
            
            // Save to file
            if (file_put_contents($paymentFile, json_encode($paymentMethods, JSON_PRETTY_PRINT))) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menyimpan metode pembayaran.']);
            }
            break;
    
        case 'delete_payment_method':
            $input = json_decode(file_get_contents('php://input'), true);
            $paymentFile = 'data/payment_settings.json'; // Perbaiki path
            
            if (!isset($input['id'])) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
                break;
            }
            
            // Load existing payment methods
            $paymentMethods = [];
            if (file_exists($paymentFile)) {
                $paymentData = file_get_contents($paymentFile);
                $paymentMethods = json_decode($paymentData, true) ?: [];
            }
            
            // Filter out the method to delete
            $newMethods = array_filter($paymentMethods, function($method) use ($input) {
                return $method['id'] !== $input['id'];
            });
            
            // Reindex array
            $newMethods = array_values($newMethods);
            
            // Save to file
            if (file_put_contents($paymentFile, json_encode($newMethods, JSON_PRETTY_PRINT))) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menghapus metode pembayaran.']);
            }
            break;
    
    case 'toggle_payment_status':
        $input = json_decode(file_get_contents('php://input'), true);
        $paymentFile = 'data/payment_settings.json';
        
        if (!isset($input['id']) || !isset($input['status'])) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
            break;
        }
        
        // Load existing payment methods
        $paymentMethods = [];
        if (file_exists($paymentFile)) {
            $paymentData = file_get_contents($paymentFile);
            $paymentMethods = json_decode($paymentData, true) ?: [];
        }
        
        // Find and update the method
        $updated = false;
        foreach ($paymentMethods as &$method) {
            if ($method['id'] === $input['id']) {
                $method['status'] = $input['status'];
                $updated = true;
                break;
            }
        }
        
        if ($updated) {
            // Save to file
            if (file_put_contents($paymentFile, json_encode($paymentMethods, JSON_PRETTY_PRINT))) {
                echo json_encode(['success' => true, 'message' => 'Status berhasil diubah']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal mengubah status.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Metode pembayaran tidak ditemukan.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action tidak dikenali']);
        break;       
    
}
?>