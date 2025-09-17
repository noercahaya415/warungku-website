<?php
// fix_json.php
$filePath = 'data/shop_settings.json';

if (file_exists($filePath)) {
    $data = file_get_contents($filePath);
    $json = json_decode($data, true);
    
    if (isset($json[0]) && is_array($json[0])) {
        // Perbaiki struktur JSON
        $fixedData = $json[0];
        file_put_contents($filePath, json_encode($fixedData, JSON_PRETTY_PRINT));
        
        echo "JSON structure fixed successfully!<br>";
        echo "New structure: <pre>" . print_r($fixedData, true) . "</pre>";
    } else {
        echo "JSON structure is already correct.";
    }
} else {
    echo "File not found.";
}