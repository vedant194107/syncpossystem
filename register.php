<?php
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Restricted - POS System</title>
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
            background: linear-gradient(135deg, #00c6aa 0%, #a8edde 40%, #dff9f4 60%, #b8f0e8 80%, #00c6aa 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .register-card {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,180,140,0.18);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        .register-header i {
            font-size: 64px;
            color: #d63031;
            margin-bottom: 20px;
        }
        .register-header h1 {
            margin: 0;
            font-size: 24px;
            color: var(--text);
            margin-bottom: 10px;
        }
        .register-header p {
            color: #636e72;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .btn-home {
            display: inline-block;
            padding: 14px 30px;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-home:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <i class="fas fa-lock"></i>
            <h1>Registration Restricted</h1>
            <p>Self-registration is currently disabled. Please contact the System Administrator to register a new restaurant on the platform.</p>
        </div>
        <a href="login.php" class="btn-home">Go to Login Page</a>
    </div>
</body>
</html>
