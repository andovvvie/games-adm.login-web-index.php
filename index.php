<?php
// Enable error reporting untuk debugging (hapus di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session dengan error handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// File untuk menyimpan data user
$users_file = 'users.json';

// Data admin default
$admin_user = [
    'username' => 'games-adm',
    'password' => '12345678',
    'email' => 'admin@system.com',
    'phone' => '081234567890',
    'role' => 'admin'
];

// Fungsi untuk membaca data users
function getUsers() {
    global $users_file, $admin_user;
    
    try {
        if (file_exists($users_file)) {
            $content = file_get_contents($users_file);
            if ($content !== false) {
                $users = json_decode($content, true);
                if (!is_array($users)) {
                    $users = [];
                }
            } else {
                $users = [];
            }
        } else {
            $users = [];
        }
    } catch (Exception $e) {
        $users = [];
    }
    
    // Pastikan admin user selalu ada
    $users['games-adm'] = $admin_user;
    return $users;
}

// Fungsi untuk menyimpan data users
function saveUsers($users) {
    global $users_file;
    
    try {
        $json_data = json_encode($users, JSON_PRETTY_PRINT);
        if ($json_data !== false) {
            return file_put_contents($users_file, $json_data) !== false;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

// Fungsi validasi input
function validateInput($data) {
    if (!is_string($data)) {
        return '';
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

$error_message = '';
$success_message = '';
$show_register = false;

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . basename($_SERVER['PHP_SELF']));
    exit();
}

// Handle logout dari portfolio
if (isset($_GET['logout_portfolio'])) {
    unset($_SESSION['portfolio_access']);
    header('Location: ' . basename($_SERVER['PHP_SELF']));
    exit();
}

// Handle register form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = validateInput($_POST['reg_username'] ?? '');
    $email = validateInput($_POST['reg_email'] ?? '');
    $phone = validateInput($_POST['reg_phone'] ?? '');
    $password = validateInput($_POST['reg_password'] ?? '');
    $confirm_password = validateInput($_POST['reg_confirm_password'] ?? '');
    
    $users = getUsers();
    
    // Validasi
    if (empty($username) || empty($email) || empty($phone) || empty($password)) {
        $error_message = 'Semua field harus diisi!';
        $show_register = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid!';
        $show_register = true;
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
        $error_message = 'Format nomor telepon tidak valid!';
        $show_register = true;
    } elseif (strlen($password) < 6) {
        $error_message = 'Password minimal 6 karakter!';
        $show_register = true;
    } elseif ($password !== $confirm_password) {
        $error_message = 'Konfirmasi password tidak cocok!';
        $show_register = true;
    } elseif (isset($users[$username])) {
        $error_message = 'Username sudah terdaftar!';
        $show_register = true;
    } else {
        // Hash password untuk keamanan
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Simpan user baru
        $users[$username] = [
            'username' => $username,
            'password' => $hashed_password,
            'email' => $email,
            'phone' => $phone,
            'role' => 'user',
            'registered_at' => date('Y-m-d H:i:s')
        ];
        
        if (saveUsers($users)) {
            $success_message = 'Registrasi berhasil! Silakan login dengan akun baru Anda.';
            $show_register = false;
        } else {
            $error_message = 'Gagal menyimpan data. Periksa permission folder.';
            $show_register = true;
        }
    }
}

// Handle show register form
if (isset($_GET['register'])) {
    $show_register = true;
}

// Proses login pertama (Dashboard)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_dashboard'])) {
    $username = validateInput($_POST['username'] ?? '');
    $password = validateInput($_POST['password'] ?? '');
    
    $users = getUsers();
    
    if (empty($username) || empty($password)) {
        $error_message = 'Username dan password harus diisi!';
    } elseif (isset($users[$username])) {
        $user = $users[$username];
        $is_valid = false;
        
        // Cek password untuk admin (plain text untuk backward compatibility)
        if ($username === 'games-adm' && $user['password'] === $password) {
            $is_valid = true;
        }
        // Cek password untuk user biasa (hashed)
        elseif ($username !== 'games-adm' && password_verify($password, $user['password'])) {
            $is_valid = true;
        }
        
        if ($is_valid) {
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['user_data'] = $user;
            $_SESSION['login_time'] = time();
            $success_message = 'Login dashboard berhasil! Selamat datang, ' . htmlspecialchars($username);
        } else {
            $error_message = 'Password salah!';
        }
    } else {
        $error_message = 'Username tidak ditemukan!';
    }
}

// Proses login kedua (Portfolio)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_portfolio'])) {
    $username = validateInput($_POST['portfolio_username'] ?? '');
    $password = validateInput($_POST['portfolio_password'] ?? '');
    
    $users = getUsers();
    
    if (empty($username) || empty($password)) {
        $error_message = 'Username dan password portfolio harus diisi!';
    } elseif (isset($users[$username])) {
        $user = $users[$username];
        $is_valid = false;
        
        // Cek password untuk admin (plain text)
        if ($username === 'games-adm' && $user['password'] === $password) {
            $is_valid = true;
        }
        // Cek password untuk user biasa (hashed)
        elseif ($username !== 'games-adm' && password_verify($password, $user['password'])) {
            $is_valid = true;
        }
        
        if ($is_valid) {
            $_SESSION['portfolio_access'] = true;
            $_SESSION['portfolio_username'] = $username;
            $_SESSION['portfolio_login_time'] = time();
            $success_message = 'Akses portfolio berhasil!';
        } else {
            $error_message = 'Password portfolio salah!';
        }
    } else {
        $error_message = 'Username portfolio tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dual Login System - Dashboard & Portfolio</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap");
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        
        :root {
            --bg-color: #1f242d;
            --second-bg-color: #323946;
            --text-color: #fff;
            --main-color: #0ef;
            --register-color: #ff6b35;
        }
        
        body {
            background: var(--bg-color);
            color: var(--text-color);
            min-height: 100vh;
        }

        /* LOGIN PAGE STYLES */
        .login-page {
            min-height: 100vh;
            background: linear-gradient(135deg, 
                rgba(46, 125, 50, 0.3) 0%, 
                rgba(27, 94, 32, 0.4) 50%, 
                rgba(1, 87, 155, 0.3) 100%);
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
            pointer-events: none;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 4s ease-in-out infinite;
        }

        .particle:nth-child(1) { width: 4px; height: 4px; left: 20%; top: 20%; animation-delay: 0s; }
        .particle:nth-child(2) { width: 6px; height: 6px; left: 80%; top: 30%; animation-delay: 1s; }
        .particle:nth-child(3) { width: 3px; height: 3px; left: 60%; top: 70%; animation-delay: 2s; }
        .particle:nth-child(4) { width: 5px; height: 5px; left: 10%; top: 80%; animation-delay: 1.5s; }
        .particle:nth-child(5) { width: 4px; height: 4px; left: 90%; top: 60%; animation-delay: 0.5s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) translateX(0px); opacity: 0.3; }
            25% { transform: translateY(-20px) translateX(10px); opacity: 0.7; }
            50% { transform: translateY(-10px) translateX(-5px); opacity: 1; }
            75% { transform: translateY(-30px) translateX(15px); opacity: 0.5; }
        }

        .login-container {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
            z-index: 10;
            position: relative;
            animation: slideIn 0.8s ease-out;
        }

        .register-container {
            max-width: 450px;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px) scale(0.9); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .login-header h2 {
            color: #ffffff;
            font-size: 28px;
            font-weight: 300;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            letter-spacing: 1px;
        }

        .welcome-text {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            font-weight: 300;
            margin-bottom: 30px;
        }

        .input-group {
            position: relative;
            margin: 20px 0;
        }

        .input-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .login-container input {
            width: 100%;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            color: #ffffff;
            font-size: 15px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .login-container input::placeholder {
            color: rgba(255, 255, 255, 0.7);
            font-weight: 300;
        }

        .login-container input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.5);
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .login-btn, .register-btn {
            width: 100%;
            padding: 15px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            color: white;
            font-weight: 500;
            font-size: 16px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            backdrop-filter: blur(10px);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .login-btn {
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.8) 0%, rgba(27, 94, 32, 0.9) 100%);
        }

        .login-btn:hover {
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.9) 0%, rgba(27, 94, 32, 1) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 125, 50, 0.3);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .register-btn {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.8) 0%, rgba(255, 87, 34, 0.9) 100%);
        }

        .register-btn:hover {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.9) 0%, rgba(255, 87, 34, 1) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 107, 53, 0.3);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .switch-form {
            margin-top: 20px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .switch-form a {
            color: var(--main-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .switch-form a:hover {
            color: white;
            text-shadow: 0 0 10px var(--main-color);
        }

        .footer-text {
            margin-top: 25px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
            font-weight: 300;
        }

        /* Alert messages */
        .alert {
            margin: 15px 0;
            padding: 12px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            animation: slideDown 0.5s ease-out;
        }

        .alert-error {
            background: rgba(244, 67, 54, 0.15);
            border: 1px solid rgba(244, 67, 54, 0.3);
            color: #ffffff;
        }

        .alert-success {
            background: rgba(76, 175, 80, 0.15);
            border: 1px solid rgba(76, 175, 80, 0.3);
            color: #ffffff;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* DASHBOARD STYLES */
        .dashboard {
            padding: 40px 20px;
            min-height: 100vh;
            background: var(--bg-color);
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .dashboard-header h1 {
            font-size: 3rem;
            color: var(--main-color);
            margin-bottom: 10px;
        }

        .user-info {
            background: var(--second-bg-color);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px solid rgba(14, 239, 255, 0.2);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .dashboard-card {
            background: var(--second-bg-color);
            padding: 30px;
            border-radius: 15px;
            border: 2px solid rgba(14, 239, 255, 0.2);
            transition: all 0.3s ease;
            text-align: center;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            border-color: var(--main-color);
            box-shadow: 0 10px 30px rgba(14, 239, 255, 0.2);
        }

        .dashboard-card i {
            font-size: 4rem;
            color: var(--main-color);
            margin-bottom: 20px;
        }

        .dashboard-card h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: var(--text-color);
        }

        .dashboard-card p {
            font-size: 1.4rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .dashboard-btn {
            display: inline-block;
            padding: 12px 25px;
            background: var(--main-color);
            color: var(--bg-color);
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            margin: 5px;
        }

        .dashboard-btn:hover {
            background: transparent;
            color: var(--main-color);
            border: 2px solid var(--main-color);
        }

        .logout-btn {
            background: rgba(244, 67, 54, 0.8);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            position: fixed;
            top: 20px;
            right: 20px;
            transition: all 0.3s ease;
            z-index: 100;
        }

        .logout-btn:hover {
            background: rgba(244, 67, 54, 1);
            transform: translateY(-2px);
        }

        /* PORTFOLIO MODAL */
        .portfolio-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1000;
            overflow-y: auto;
        }

        .portfolio-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
        }

        .close-portfolio {
            position: fixed;
            top: 20px;
            right: 30px;
            font-size: 3rem;
            color: var(--main-color);
            cursor: pointer;
            z-index: 1001;
            background: rgba(31, 36, 45, 0.9);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-portfolio:hover {
            color: white;
            background: var(--main-color);
        }

        /* PORTFOLIO STYLES */
        .portfolio-section {
            margin: 40px 0;
            padding: 40px;
            background: var(--second-bg-color);
            border-radius: 15px;
        }

        .portfolio-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .portfolio-header h2 {
            font-size: 3rem;
            color: var(--main-color);
            margin-bottom: 10px;
        }

        .biodata-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .biodata-item {
            background: rgba(14, 239, 255, 0.1);
            padding: 20px;
            border-radius: 10px;
            border: 1px solid rgba(14, 239, 255, 0.2);
            transition: all 0.3s ease;
        }

        .biodata-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(14, 239, 255, 0.2);
        }

        .biodata-item h4 {
            color: var(--main-color);
            font-size: 1.4rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .biodata-item p {
            font-size: 1.2rem;
            color: var(--text-color);
        }

        .hobby-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .hobby-box {
            background: var(--bg-color);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid rgba(14, 239, 255, 0.2);
            transition: all 0.3s ease;
        }

        .hobby-box:hover {
            border-color: var(--main-color);
            transform: scale(1.02);
        }

        .hobby-box i {
            font-size: 4rem;
            color: var(--main-color);
            margin-bottom: 15px;
        }

        .hobby-box h3 {
            font-size: 1.6rem;
            margin-bottom: 10px;
        }

        .hobby-box p {
            font-size: 1.2rem;
            line-height: 1.5;
            color: rgba(255, 255, 255, 0.8);
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .login-container, .register-container { 
                width: 90%; 
                max-width: 90%; 
                padding: 30px; 
            }
            .dashboard { padding: 20px; }
            .dashboard-grid { grid-template-columns: 1fr; }
            .biodata-grid { grid-template-columns: 1fr; }
            .hobby-container { grid-template-columns: 1fr; }
            .portfolio-content { padding: 10px; }
            .portfolio-section { padding: 20px; }
            .input-row { grid-template-columns: 1fr; }
            .dashboard-header h1 { font-size: 2rem; }
            .logout-btn { position: relative; margin: 10px; }
        }
    </style>
</head>
<body>
    <?php if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true): ?>
        <!-- LOGIN/REGISTER PAGE -->
        <div class="login-page">
            <div class="particles">
                <div class="particle"></div>
                <div class="particle"></div>
                <div class="particle"></div>
                <div class="particle"></div>
                <div class="particle"></div>
            </div>

            <?php if (!$show_register): ?>
                <!-- LOGIN FORM -->
                <div class="login-container">
                    <div class="login-header">
                        <h2>Dashboard Login</h2>
                        <p class="welcome-text">Akses Dashboard Utama</p>
                    </div>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="input-group">
                            <input type="text" name="username" placeholder="Username" required 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                        
                        <div class="input-group">
                            <input type="password" name="password" placeholder="Password" required>
                        </div>
                        
                        <button type="submit" name="login_dashboard" class="login-btn">Masuk Dashboard</button>
                    </form>
                    
                    <div class="switch-form">
                        Belum punya akun? <a href="?register=1">Daftar Sekarang</a>
                    </div>
                    
                    <p class="footer-text">Sistem Login Bertingkat</p>
                </div>

            <?php else: ?>
                <!-- REGISTER FORM -->
                <div class="login-container register-container">
                    <div class="login-header">
                        <h2>Registrasi User</h2>
                        <p class="welcome-text">Buat Akun Baru</p>
                    </div>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="input-group">
                            <input type="text" name="reg_username" placeholder="Username" required 
                                   value="<?php echo htmlspecialchars($_POST['reg_username'] ?? ''); ?>">
                        </div>
                        
                        <div class="input-group">
                            <input type="email" name="reg_email" placeholder="Email" required 
                                   value="<?php echo htmlspecialchars($_POST['reg_email'] ?? ''); ?>">
                        </div>
                        
                        <div class="input-group">
                            <input type="tel" name="reg_phone" placeholder="Nomor Telepon" required 
                                   value="<?php echo htmlspecialchars($_POST['reg_phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="input-row">
                            <div class="input-group">
                                <input type="password" name="reg_password" placeholder="Password" required>
                            </div>
                            <div class="input-group">
                                <input type="password" name="reg_confirm_password" placeholder="Konfirmasi Password" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="register" class="register-btn">Daftar Akun</button>
                    </form>
                    
                    <div class="switch-form">
                        Sudah punya akun? <a href="<?php echo basename($_SERVER['PHP_SELF']); ?>">Login Sekarang</a>
                    </div>
                    
                    <p class="footer-text">Sistem Login Bertingkat</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- DASHBOARD UTAMA -->
        <div class="dashboard">
            <button onclick="window.location.href='?logout=1'" class="logout-btn">
                <i class='bx bx-log-out'></i> Logout
            </button>

            <div class="dashboard-header">
                <h1>Dashboard Utama</h1>
                <div class="user-info">
                    <p style="font-size: 1.4rem; color: rgba(255,255,255,0.8);">
                        Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong>
                        <?php if (isset($_SESSION['user_data']['role'])): ?>
                            <span style="background: var(--main-color); color: var(--bg-color); padding: 5px 15px; border-radius: 15px; font-size: 0.8em; margin-left: 10px;">
                                <?php echo ucfirst($_SESSION['user_data']['role']); ?>
                            </span>
                        <?php endif; ?>
                    </p>
                    <?php if (isset($_SESSION['user_data'])): ?>
                        <p style="font-size: 1.1rem; color: rgba(255,255,255,0.6); margin-top: 10px;">
                            Email: <?php echo htmlspecialchars($_SESSION['user_data']['email'] ?? 'N/A'); ?> | 
                            Telepon: <?php echo htmlspecialchars($_SESSION['user_data']['phone'] ?? 'N/A'); ?>
                        </p>
                    <?php endif; ?>
                    <p style="font-size: 1.2rem; color: rgba(255,255,255,0.6);">
                        Login: <?php echo isset($_SESSION['login_time']) ? date('d/m/Y H:i:s', $_SESSION['login_time']) : date('d/m/Y H:i:s'); ?>
                    </p>
                </div>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error" style="max-width: 600px; margin: 20px auto;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success" style="max-width: 600px; margin: 20px auto;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- Card 1: Portfolio Access -->
                <div class="dashboard-card">
                    <i class='bx bx-user-circle'></i>
                    <h3>Akses Portfolio</h3>
                    <p>Masuk ke halaman portfolio untuk melihat biodata dan informasi lengkap</p>
                    
                    <?php if (!isset($_SESSION['portfolio_access']) || $_SESSION['portfolio_access'] !== true): ?>
                        <!-- Form Login Portfolio -->
                        <form method="POST" action="" style="margin-top: 20px;">
                            <div style="margin-bottom: 15px;">
                                <input type="text" name="portfolio_username" placeholder="Username Portfolio" required
                                       style="width: 100%; padding: 12px; border-radius: 25px; border: 2px solid rgba(14, 239, 255, 0.3); background: rgba(14, 239, 255, 0.1); color: white; text-align: center;">
                            </div>
                            <div style="margin-bottom: 20px;">
                                <input type="password" name="portfolio_password" placeholder="Password Portfolio" required
                                       style="width: 100%; padding: 12px; border-radius: 25px; border: 2px solid rgba(14, 239, 255, 0.3); background: rgba(14, 239, 255, 0.1); color: white; text-align: center;">
                            </div>
                            <button type="submit" name="login_portfolio" class="dashboard-btn">Akses Portfolio</button>
                        </form>
                    <?php else: ?>
                        <button class="dashboard-btn" onclick="openPortfolio()">Lihat Portfolio</button>
                        <a href="?logout_portfolio=1" class="dashboard-btn" 
                                style="background: rgba(244, 67, 54, 0.8); margin-left: 10px;">Logout Portfolio</a>
                    <?php endif; ?>
                </div>

                <!-- Card 2: System Information -->
                <div class="dashboard-card">
                    <i class='bx bx-info-circle'></i>
                    <h3>Informasi Sistem</h3>
                    <p>Sistem login bertingkat dengan dua level akses terpisah</p>
                    <div style="text-align: left; margin-top: 20px;">
                        <p style="font-size: 1.1rem; margin-bottom: 8px;">
                            <strong>Level 1:</strong> Dashboard Utama
                        </p>
                        <p style="font-size: 1.1rem; margin-bottom: 8px;">
                            <strong>Level 2:</strong> Portfolio Access
                        </p>
                        <p style="font-size: 1.1rem;">
                            <strong>Status:</strong> 
                            <span style="color: var(--main-color);">
                                <?php echo (isset($_SESSION['portfolio_access']) && $_SESSION['portfolio_access'] === true) ? 'Full Access' : 'Basic Access'; ?>
                            </span>
                        </p>
                    </div>
                </div>

                <!-- Card 3: User Statistics -->
                <div class="dashboard-card">
                    <i class='bx bx-bar-chart-alt-2'></i>
                    <h3>Statistik User</h3>
                    <p>Informasi pengguna yang terdaftar dalam sistem</p>
                    <?php
                    $users = getUsers();
                    $total_users = count($users);
                    $admin_count = 0;
                    $user_count = 0;
                    foreach ($users as $user) {
                        if (isset($user['role']) && $user['role'] === 'admin') {
                            $admin_count++;
                        } else {
                            $user_count++;
                        }
                    }
                    ?>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px;">
                        <div style="background: rgba(14, 239, 255, 0.1); padding: 15px; border-radius: 10px;">
                            <h4 style="color: var(--main-color); margin-bottom: 5px;">Total User</h4>
                            <p style="font-size: 1.8rem; font-weight: bold;"><?php echo $total_users; ?></p>
                        </div>
                        <div style="background: rgba(14, 239, 255, 0.1); padding: 15px; border-radius: 10px;">
                            <h4 style="color: var(--main-color); margin-bottom: 5px;">Admin</h4>
                            <p style="font-size: 1.8rem; font-weight: bold;"><?php echo $admin_count; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Security Info -->
                <div class="dashboard-card">
                    <i class='bx bx-shield-check'></i>
                    <h3>Keamanan</h3>
                    <p>Sistem menggunakan enkripsi password dan validasi berlapis</p>
                    <div style="text-align: left; margin-top: 20px;">
                        <p style="font-size: 1.1rem; margin-bottom: 8px;">
                            ✓ Password Hashing (PHP password_hash)
                        </p>
                        <p style="font-size: 1.1rem; margin-bottom: 8px;">
                            ✓ Input Sanitization & Validation
                        </p>
                        <p style="font-size: 1.1rem; margin-bottom: 8px;">
                            ✓ Session Management
                        </p>
                        <p style="font-size: 1.1rem;">
                            ✓ Dual Authentication System
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- PORTFOLIO MODAL -->
        <div id="portfolioModal" class="portfolio-modal">
            <div class="portfolio-content">
                <span class="close-portfolio" onclick="closePortfolio()">&times;</span>
                
                <!-- Portfolio Header -->
                <div class="portfolio-section">
                    <div class="portfolio-header">
                        <h2>Portfolio & Biodata</h2>
                        <p style="font-size: 1.4rem; color: rgba(255, 255, 255, 0.8);">
                            Informasi lengkap pengguna sistem
                        </p>
                    </div>
                </div>

                <!-- Biodata Section -->
                <div class="portfolio-section">
                    <h3 style="font-size: 2.5rem; color: var(--main-color); margin-bottom: 30px; text-align: center;">
                        <i class='bx bx-id-card'></i> Biodata Lengkap
                    </h3>
                    
                    <div class="biodata-grid">
                        <div class="biodata-item">
                            <h4><i class='bx bx-user'></i> Nama Lengkap</h4>
                            <p><?php echo htmlspecialchars($_SESSION['username'] ?? 'N/A'); ?></p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-envelope'></i> Email</h4>
                            <p><?php echo htmlspecialchars($_SESSION['user_data']['email'] ?? 'admin@system.com'); ?></p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-phone'></i> Telepon</h4>
                            <p><?php echo htmlspecialchars($_SESSION['user_data']['phone'] ?? '081234567890'); ?></p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-briefcase'></i> Role</h4>
                            <p><?php echo ucfirst($_SESSION['user_data']['role'] ?? 'admin'); ?></p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-calendar'></i> Terdaftar Sejak</h4>
                            <p>
                                <?php 
                                if (isset($_SESSION['user_data']['registered_at'])) {
                                    echo date('d F Y, H:i', strtotime($_SESSION['user_data']['registered_at']));
                                } else {
                                    echo 'Administrator Account';
                                }
                                ?>
                            </p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-time'></i> Last Login</h4>
                            <p><?php echo isset($_SESSION['login_time']) ? date('d F Y, H:i:s', $_SESSION['login_time']) : date('d F Y, H:i:s'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Hobbies & Interests Section -->
                <div class="portfolio-section">
                    <h3 style="font-size: 2.5rem; color: var(--main-color); margin-bottom: 30px; text-align: center;">
                        <i class='bx bx-heart'></i> Minat & Hobi
                    </h3>
                    
                    <div class="hobby-container">
                        <div class="hobby-box">
                            <i class='bx bx-code-alt'></i>
                            <h3>Programming</h3>
                            <p>Mengembangkan aplikasi web dan mobile dengan berbagai teknologi modern</p>
                        </div>
                        
                        <div class="hobby-box">
                            <i class='bx bx-game'></i>
                            <h3>Gaming</h3>
                            <p>Bermain game strategy dan RPG untuk relaksasi dan mengasah logika</p>
                        </div>
                        
                        <div class="hobby-box">
                            <i class='bx bx-book'></i>
                            <h3>Reading</h3>
                            <p>Membaca buku teknologi, science fiction, dan pengembangan diri</p>
                        </div>
                        
                        <div class="hobby-box">
                            <i class='bx bx-music'></i>
                            <h3>Music</h3>
                            <p>Mendengarkan dan memproduksi musik elektronik serta jazz</p>
                        </div>
                        
                        <div class="hobby-box">
                            <i class='bx bx-camera'></i>
                            <h3>Photography</h3>
                            <p>Fotografi landscape dan street photography untuk dokumentasi</p>
                        </div>
                        
                        <div class="hobby-box">
                            <i class='bx bx-dumbbell'></i>
                            <h3>Fitness</h3>
                            <p>Olahraga rutin dan menjaga kesehatan tubuh dan mental</p>
                        </div>
                    </div>
                </div>

                <!-- Skills Section -->
                <div class="portfolio-section">
                    <h3 style="font-size: 2.5rem; color: var(--main-color); margin-bottom: 30px; text-align: center;">
                        <i class='bx bx-cog'></i> Keahlian Teknis
                    </h3>
                    
                    <div class="biodata-grid">
                        <div class="biodata-item">
                            <h4><i class='bx bx-code'></i> Frontend</h4>
                            <p>HTML, CSS, JavaScript, React, Vue.js</p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-server'></i> Backend</h4>
                            <p>PHP, Node.js, Python, MySQL, PostgreSQL</p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-mobile'></i> Mobile</h4>
                            <p>React Native, Flutter, Android Studio</p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-cloud'></i> Cloud & DevOps</h4>
                            <p>AWS, Docker, Git, CI/CD Pipeline</p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-palette'></i> Design</h4>
                            <p>Adobe Creative Suite, Figma, UI/UX Design</p>
                        </div>
                        
                        <div class="biodata-item">
                            <h4><i class='bx bx-data'></i> Database</h4>
                            <p>MySQL, PostgreSQL, MongoDB, Redis</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function openPortfolio() {
            const modal = document.getElementById('portfolioModal');
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        }

        function closePortfolio() {
            const modal = document.getElementById('portfolioModal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Close modal when clicking outside
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('portfolioModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closePortfolio();
                    }
                });
            }

            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('portfolioModal');
                    if (modal && modal.style.display === 'block') {
                        closePortfolio();
                    }
                }
            });

            // Auto-hide success/error messages after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    if (alert) {
                        alert.style.transition = 'opacity 0.5s ease';
                        alert.style.opacity = '0';
                        setTimeout(function() {
                            if (alert.parentNode) {
                                alert.parentNode.removeChild(alert);
                            }
                        }, 500);
                    }
                });
            }, 5000);

            // Auto-open portfolio if login successful
            <?php if (isset($_SESSION['portfolio_access']) && $_SESSION['portfolio_access'] === true && !empty($success_message) && strpos($success_message, 'portfolio') !== false): ?>
            setTimeout(function() {
                openPortfolio();
            }, 2000);
            <?php endif; ?>
        });
    </script>
</body>
</html>