<?php
// check_json.php
if (file_exists('data/shop_settings.json')) {
    $data = file_get_contents('data/shop_settings.json');
    $json = json_decode($data, true);
    
    echo "File exists: YES<br>";
    echo "JSON valid: " . (json_last_error() === JSON_ERROR_NONE ? "YES" : "NO - " . json_last_error_msg()) . "<br>";
    echo "Content: <pre>" . print_r($json, true) . "</pre>";
} else {
    echo "File exists: NO";
    echo "<br>Current directory: " . __DIR__;
    echo "<br>Trying to create file...";
    
    // Coba buat file jika tidak ada
    $defaultData = [
        'name' => 'SOTO BETAWI BANG NAMAD',
        'tagline' => 'LEZAT DAN NIKMAT',
        'owner' => 'Noer Hadi',
        'phone' => '+6285880428160',
        'email' => 'noercahaya415@gmail.com',
        'serviceFee' => 0,
        'taxPercentage' => 10,
        'deliveryFeePerKm' => 0,
        'freeDeliveryRadius' => 0,
        'address' => '',
        'logo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAACAYAAAD@eNT6AAAAAXNSR0TAQr=4c60AAAAAElFTkSuQmCC',
        'latitude' => -6.2088,
        'longitude' => 106.8456
    ];
    
    if (!file_exists('data')) {
        mkdir('data', 0755, true);
    }
    
    file_put_contents('data/shop_settings.json', json_encode($defaultData, JSON_PRETTY_PRINT));
    echo "<br>File created successfully!";
}