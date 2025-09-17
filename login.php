<?php
session_start();

// Cek jika pengguna sudah login, redirect ke admin
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location:pages/admin-kuliner.php');
    exit;
}

// Load data users
$users = [];
if (file_exists('data/users.json')) {
    $usersData = file_get_contents('data/users.json');
    $users = json_decode($usersData, true) ?: [];
}

// Proses login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Verifikasi user
    if (isset($users[$username]) && password_verify($password, $users[$username]['password'])) {
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;
        header('Location:pages/admin-kuliner.php');
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}

// Load shop settings untuk konsistensi tema
$shopSettings = [];
if (file_exists('data/shop_settings.json')) {
    $shopData = file_get_contents('data/shop_settings.json');
    $shopSettings = json_decode($shopData, true) ?: [];
}

// Set default values jika data kosong
if (empty($shopSettings)) {
    $shopSettings = [
        'name' => 'Warung Makan Enak',
        'tagline' => 'Rasa yang selalu dirindukan',
        'logo' => 'https://via.placeholder.com/60'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shopSettings['name']); ?> - Admin Login</title>
    <style>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
        }
        
        /* Header Styles */
        header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 1rem;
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
        
        /* Login Container */
        .login-container {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            margin-top: 80px;
        }
        
        .login-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
            color: var(--primary-color);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.2);
        }
        
        .btn-login {
            width: 100%;
            padding: 0.75rem;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .btn-login:hover {
            background-color: #c0392b;
        }
        
        .error-message {
            color: #e74c3c;
            text-align: center;
            margin-top: 1rem;
            padding: 0.5rem;
            background-color: rgba(231, 76, 60, 0.1);
            border-radius: 4px;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
            }
            
            header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .logo-container {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo-container">
            <img id="warung-logo" class="logo" src="<?php echo htmlspecialchars($shopSettings['logo']); ?>" alt="Logo <?php echo htmlspecialchars($shopSettings['name']); ?>">
            <div>
                <h1 id="warung-name"><?php echo htmlspecialchars($shopSettings['name']); ?></h1>
                <p id="warung-tagline" class="tagline"><?php echo htmlspecialchars($shopSettings['tagline']); ?></p>
            </div>
        </div>
        <a href="index.php" class="admin-btn">Kembali ke Beranda</a>
    </header>
    
    <div class="login-container">
        <h2 class="login-title">Admin Login</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required placeholder="Masukkan username">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan password">
            </div>
            
            <button type="submit" class="btn-login">Login</button>
        </form>
    </div>
</body>
</html>