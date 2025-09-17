<?php
// File: get_customer_data.php

// Path ke file orders.json
$ordersFile = 'data/orders.json';

// Baca dan decode file JSON
$ordersData = json_decode(file_get_contents($ordersFile), true);

// Periksa jika data berhasil di-load
if ($ordersData && is_array($ordersData) && count($ordersData) > 0) {
    // Ambil data konsumen pertama
    $firstCustomer = $ordersData[0]['customer'];
    
    // Ekstrak koordinat
    $latitude = $firstCustomer['location']['lat'];
    $longitude = $firstCustomer['location']['lng'];
    
    // Tampilkan data konsumen
    echo "<h2>Data Konsumen Pertama dari orders.json</h2>";
    echo "<pre>";
    echo "Nama: " . $firstCustomer['name'] . "\n";
    echo "Alamat: " . $firstCustomer['address'] . "\n";
    echo "Telepon: " . $firstCustomer['phone'] . "\n";
    echo "Latitude: " . $latitude . "\n";
    echo "Longitude: " . $longitude . "\n";
    echo "Catatan: " . $firstCustomer['notes'] . "\n";
    echo "</pre>";
    
    // Tampilkan dalam format JSON untuk memudahkan penggunaan di JavaScript
    echo "<h2>Data dalam Format JSON</h2>";
    echo "<pre id='json-data'>";
    echo json_encode($firstCustomer, JSON_PRETTY_PRINT);
    echo "</pre>";
    
    // Script untuk copy ke clipboard
    echo "
    <script>
    function copyToClipboard() {
        const jsonText = document.getElementById('json-data').innerText;
        navigator.clipboard.writeText(jsonText).then(() => {
            alert('Data JSON berhasil disalin ke clipboard!');
        }).catch(err => {
            console.error('Gagal menyalin teks: ', err);
        });
    }
    </script>
    <button onclick=\"copyToClipboard()\">Salin Data JSON</button>
    ";
} else {
    echo "Error: Tidak dapat membaca data dari orders.json atau file kosong.";
}
?>