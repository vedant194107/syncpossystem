<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'deactivated') {
    $error = 'This restaurant account has been deactivated. Please contact Super Admin.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $db->prepare("
            SELECT a.*, r.is_active as restaurant_active 
            FROM admin_users a 
            LEFT JOIN restaurants r ON a.restaurant_id = r.id 
            WHERE a.username = ?
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['restaurant_id'] && !$user['restaurant_active']) {
                $error = 'This restaurant account has been deactivated. Please contact Super Admin.';
            } else {
                // Success
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_role'] = $user['role'];
                $_SESSION['restaurant_id'] = $user['restaurant_id'];
                
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Professional POS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a381;
            --bg: #f5f6fa;
            --text: #2d3436;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-card {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header i {
            font-size: 48px;
            color: var(--primary);
            margin-bottom: 10px;
        }
        .login-header h1 {
            margin: 0;
            font-size: 24px;
            color: var(--text);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #636e72;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #dfe6e9;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: var(--primary);
            outline: none;
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-login:hover {
            background: var(--primary-dark);
        }
        .error-msg {
            background: #ffeaa7;
            color: #d63031;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .demo-credentials {
            margin-top: 25px;
            background: #e0f5ef;
            border: 1px dashed var(--primary);
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            color: #008f72;
            text-align: left;
            display: inline-block;
        }
        .demo-credentials i { margin-right: 6px; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-user-shield"></i>
            <h1>Admin Portal</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username</label>
                <div style="position:relative;">
                    <i class="fas fa-user" style="position:absolute; left:12px; top:15px; color:#b2bec3;"></i>
                    <input type="text" name="username" class="form-control" style="padding-left:40px;" required placeholder="Enter username">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="position:relative;">
                    <i class="fas fa-lock" style="position:absolute; left:12px; top:15px; color:#b2bec3;"></i>
                    <input type="password" name="password" class="form-control" style="padding-left:40px;" required placeholder="Enter password">
                </div>
            </div>
            <button type="submit" class="btn-login">Login to Dashboard</button>
        </form>

        <div style="text-align:center; margin-top:20px;">
            <a href="../register.php" style="color:var(--primary); text-decoration:none; font-size:14px; font-weight:600;">Register Your Restaurant</a><br><br>
            <a href="../login.php" style="color:#636e72; text-decoration:none; font-size:14px;">← Back to Staff Login</a><br>
            
            <div class="demo-credentials">
                <i class="fas fa-info-circle"></i> <strong>Demo Credentials</strong><br>
                <div style="margin-top:5px; color:#2d3436;">
                    Username: <strong>admin</strong><br>
                    Password: <strong>admin123</strong>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
