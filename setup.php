<?php
/**
 * Database Setup Script
 * Run this once to create the database and tables.
 * Visit: http://localhost/Restaurant%20pos%20system/setup.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sql = file_get_contents(__DIR__ . '/restaurant_pos.sql');
    $pdo->exec($sql);

    // Create uploads directory
    $uploadDir = __DIR__ . '/assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    echo '<style>body{font-family:Inter,sans-serif;max-width:600px;margin:60px auto;padding:20px;background:#f0f4f8;}
    .card{background:#fff;border-radius:12px;padding:30px;box-shadow:0 4px 16px rgba(0,0,0,.1);}
    h1{color:#26ae61;} .btn{display:inline-block;background:#26ae61;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:600;margin-top:16px;}
    .success{background:#e8f8f0;border-left:4px solid #26ae61;padding:12px 16px;border-radius:6px;color:#1e7e34;margin:10px 0;}
    </style>';
    echo '<div class="card">';
    echo '<h1>✅ Setup Complete!</h1>';
    echo '<div class="success">✔ Database <strong>restaurant_pos</strong> created successfully</div>';
    echo '<div class="success">✔ All tables created with seed data</div>';
    echo '<div class="success">✔ Uploads directory ready</div>';
    echo '<p style="color:#718096;margin-top:16px;">You can now delete this setup.php file for security.</p>';
    echo '<a href="/Restaurant pos system/" class="btn">🚀 Open POS System</a>';
    echo '</div>';

} catch (PDOException $e) {
    echo '<style>body{font-family:Inter,sans-serif;max-width:600px;margin:60px auto;padding:20px;} .error{background:#fdecea;border-left:4px solid #e74c3c;padding:12px 16px;border-radius:6px;}</style>';
    echo '<div class="error"><strong>Setup Failed:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '<p>Make sure XAMPP MySQL is running and the root user has no password (default XAMPP setup).</p>';
}
