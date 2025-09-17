<?php
// Reset password to default
$users = [
    "admin" => [
        "password" => password_hash("admin123", PASSWORD_DEFAULT),
        "last_updated" => date('Y-m-d H:i:s')
    ]
];

if (file_put_contents('data/users.json', json_encode($users, JSON_PRETTY_PRINT))) {
    echo "Password berhasil direset ke 'admin123'. <a href='login.php'>Login di sini</a>";
} else {
    echo "Gagal mereset password. Pastikan folder data memiliki izin write.";
}
?>