[file name]: save_order.php
[file content begin]
<?php
// Set header untuk response JSON
header('Content-Type: application/json');

// Pastikan request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Baca data dari input
$json_data = file_get_contents('php://input');
$order_data = json_decode($json_data, true);

// Validasi data
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

// Pastikan folder data ada
if (!file_exists('data')) {
    mkdir('data', 0777, true);
}

// File untuk menyimpan pesanan
$orders_file = 'data/orders.json';

// Baca data pesanan yang sudah ada
$existing_orders = [];
if (file_exists($orders_file)) {
    $orders_content = file_get_contents($orders_file);
    $existing_orders = json_decode($orders_content, true) ?: [];
}

// Generate ID unik untuk pesanan baru
$order_id = time() . '_' . uniqid();
$order_data['id'] = $order_id;
$order_data['status'] = 'pending'; // Status awal pesanan
$order_data['created_at'] = date('Y-m-d H:i:s');

// Tambahkan pesanan baru ke array
$existing_orders[$order_id] = $order_data;

// Simpan ke file
$json_data = json_encode($existing_orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if (file_put_contents($orders_file, $json_data)) {
    echo json_encode(['success' => true, 'message' => 'Order saved successfully', 'order_id' => $order_id]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save order']);
}
[file content end]