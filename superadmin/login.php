<?php
require_once __DIR__ . '/../config/config.php';

if (isset($_SESSION['superadmin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    // Hardcoded SuperAdmin credentials for demonstration
    // In a real app, these would be in a separate table or forced via config
    if ($user === 'superadmin' && $pass === 'super123') {
        $_SESSION['superadmin_logged_in'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin Login | Secure Access</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a381;
            --bg-gradient: linear-gradient(135deg, #00c6aa 0%, #a8edde 40%, #dff9f4 60%, #b8f0e8 80%, #00c6aa 100%);
            --text-main: #1a1a1a;
            --text-light: #888;
            --border: #e8f5f2;
        }

        * { margin:0; padding:0; box-sizing: border-box; }

        body { 
            font-family: 'Inter', sans-serif; 
            background: var(--bg-gradient); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            min-height: 100vh; 
            padding: 20px;
        }

        .login-card {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(20px);
            border-radius: 18px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 60px rgba(0,180,140,0.18), 0 4px 24px rgba(0,0,0,0.08);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: cardFadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes cardFadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 24px;
            border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.7);
        }
        .login-topbar-title {
            font-size: 13px;
            font-weight: 600;
            color: #555;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .login-topbar-title i { color: var(--primary); }

        .login-body {
            padding: 40px;
        }

        .brand-section {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-icon { 
            width: 64px; height: 64px;
            background: linear-gradient(135deg, var(--primary), #00d2a0); 
            border-radius: 16px; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 28px; color: #fff; 
            margin: 0 auto 16px;
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.2);
        }

        .title { font-size: 24px; font-weight: 800; color: var(--text-main); margin-bottom: 4px; letter-spacing: -0.5px; }
        .subtitle { color: var(--text-light); font-size: 14px; font-weight: 500; }

        .form-group { margin-bottom: 20px; }
        .form-label { font-size: 12px; font-weight: 700; color: #666; margin-bottom: 8px; display: block; }

        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 14px; top: 15px; color: #b0caca; font-size: 14px; }
        
        .form-control { 
            background: #fff; 
            border: 1.5px solid #e0f0ec; 
            color: var(--text-main); 
            width: 100%; 
            padding: 12px 12px 12px 42px; 
            border-radius: 10px; 
            font-family: inherit; 
            font-size: 15px; 
            font-weight: 500;
            transition: 0.2s; 
        }
        
        .form-control:focus { 
            outline: none; 
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.08);
        }

        .form-control::placeholder { color: #b0caca; }

        .btn-login { 
            background: var(--primary); 
            color: #fff; 
            border: none; 
            width: 100%; 
            padding: 14px; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 15px; 
            cursor: pointer; 
            transition: 0.2s; 
            margin-top: 10px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }

        .btn-login:hover { 
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.2);
        }

        .status-alert { 
            background: #fff5f5; 
            color: #e74c3c; 
            padding: 14px; 
            border-radius: 10px; 
            font-size: 13px; 
            text-align: center; 
            margin-bottom: 24px; 
            border: 1px solid #fed7d7;
            font-weight: 600;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }

        .login-footer {
            padding: 14px 24px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            color: #aaa;
            background: rgba(255,255,255,0.5);
        }
        .footer-brand { display: flex; align-items: center; gap: 6px; }
        .footer-brand strong { color: var(--primary); }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-topbar">
            <div class="login-topbar-title">
                <i class="fas fa-shield-halved"></i>
                Super Control Portal
            </div>
            <div style="font-size:11px; color:#aaa; font-family:monospace;">VER: 2.0.4</div>
        </div>

        <div class="login-body">
            <div class="brand-section">
                <div class="brand-icon"><i class="fas fa-fingerprint"></i></div>
                <h1 class="title">Welcome Back</h1>
                <p class="subtitle">Enter Super Admin Credentials</p>
            </div>

            <?php if ($error): ?>
                <div class="status-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user-shield"></i>
                        <input type="text" name="username" class="form-control" placeholder="Superadmin ID" required autocomplete="off" autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Master Key</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <span>Unlock Dashboard</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>
        </div>

        <div class="login-footer">
            <div class="footer-brand">
                <i class="fas fa-shield-alt"></i>
                <span>Secure Access · <strong>Platform HQ</strong></span>
            </div>
        </div>
    </div>
</body>
</html>
