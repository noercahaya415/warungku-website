<?php
// Test membaca data pesanan
$ordersFile = 'data/shop_settings.json';
if (file_exists($ordersFile)) {
    $orders = json_decode(file_get_contents($ordersFile), true);
    echo "<pre>";
    print_r($orders);
    echo "</pre>";
} else {
    echo "File orders.json belum ada atau kosong";
}

echo "Selamat datang di " . $shopSettings['name'];
?>