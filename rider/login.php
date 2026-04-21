<?php
require_once __DIR__ . '/../config/config.php';
$restaurantId = getRestaurantId();
$db = getDB();

$restName = getSetting('restaurant_name', 'Restaurant', $restaurantId);

// Create rider_sessions table if not exists (just in case)
$db->exec("CREATE TABLE IF NOT EXISTS `rider_sessions` (
    `id`        INT AUTO_INCREMENT PRIMARY KEY,
    `rider_id`  INT NOT NULL,
    `token`     VARCHAR(64) NOT NULL UNIQUE,
    `ip`        VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `last_seen`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`rider_id`) REFERENCES `riders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rider_id'])) {
    $token = $_POST['token'] ?? '';
    if ($token) {
        // Validation happens in JS via API, here we just set the transitional session
        $_SESSION['rider_token'] = $token;
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>
<script>
sessionStorage.setItem("rider_token","' . $token . '");
window.location.replace("index.php");
</script>
</body></html>';
        exit;
    }
}

$ridersStmt = $db->prepare("SELECT * FROM riders WHERE restaurant_id = ? AND is_active = 1 ORDER BY name");
$ridersStmt->execute([$restaurantId]);
$riders = $ridersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rider Login · <?= htmlspecialchars($restName) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #00b894;
    --primary-dark: #00a381;
    --primary-light: #e0f5ef;
    --bg: #f5faf9;
    --card: #ffffff;
    --text: #1a1a1a;
    --text-mid: #666666;
    --text-light: #999999;
    --accent-red: #e74c3c;
    --radius: 16px;
    --shadow: 0 10px 30px rgba(0,184,148,0.1);
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 20px;
}
.login-container {
    width: 100%;
    max-width: 400px;
    background: var(--card);
    border-radius: var(--radius);
    padding: 40px 30px;
    box-shadow: var(--shadow);
    text-align: center;
}
.brand {
    margin-bottom: 30px;
}
.brand i {
    font-size: 50px;
    color: var(--primary);
    margin-bottom: 15px;
}
.brand h2 {
    font-size: 24px;
    font-weight: 800;
}
.brand p {
    color: var(--text-light);
    font-size: 14px;
    margin-top: 5px;
}
.rider-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 15px;
    margin-top: 20px;
}
.rider-card {
    background: #fff;
    border: 2px solid #e0f0ec;
    border-radius: 12px;
    padding: 15px;
    cursor: pointer;
    transition: all 0.2s;
}
.rider-card:hover {
    border-color: var(--primary);
    background: var(--primary-light);
}
.rider-initial {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    font-weight: 700;
}
.rider-name {
    font-size: 14px;
    font-weight: 600;
}

/* PIN Modal */
.pin-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,0.5);
    display: flex; align-items: center; justify-content: center;
    z-index: 100; opacity: 0; pointer-events: none; transition: opacity 0.2s;
    backdrop-filter: blur(4px);
}
.pin-overlay.open { opacity: 1; pointer-events: auto; }
.pin-box {
    background: #fff;
    border-radius: 20px;
    padding: 30px;
    width: 90%;
    max-width: 320px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.2);
    text-align: center;
}
.pin-dots { display: flex; justify-content: center; gap: 12px; margin: 20px 0; }
.pin-dot { width: 14px; height: 14px; border-radius: 50%; background: #e0eceb; transition: background 0.15s; }
.pin-dot.filled { background: var(--primary); }
.pin-keypad { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
.pin-key {
    background: #f8fcfb; border: 1.5px solid #ddeee9; border-radius: 12px;
    padding: 15px 0; font-size: 18px; font-weight: 700; color: #1a1a1a;
    cursor: pointer; transition: all 0.1s;
}
.pin-key:active { background: var(--primary-light); border-color: var(--primary); }
.pin-error { color: var(--accent-red); font-size: 13px; min-height: 20px; margin-bottom: 5px; }
.cancel-btn { margin-top: 15px; color: var(--text-light); font-size: 14px; cursor: pointer; }
</style>
</head>
<body>

<div class="login-container">
    <div class="brand">
        <i class="fas fa-motorcycle"></i>
        <h2>Rider Portal</h2>
        <p><?= htmlspecialchars($restName) ?></p>
    </div>

    <div class="rider-grid">
        <?php foreach ($riders as $r): ?>
        <div class="rider-card" onclick="selectRider(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($r['name'])) ?>')">
            <div class="rider-initial"><?= strtoupper(substr($r['name'],0,1)) ?></div>
            <div class="rider-name"><?= htmlspecialchars($r['name']) ?></div>
            <div style="font-size:10px; color:var(--text-light); margin-top:2px;">ID: #<?= htmlspecialchars($r['login_id'] ?: $r['id']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="pin-overlay" id="pinModal">
    <div class="pin-box">
        <h3 id="pinRiderName">Rider</h3>
        <p style="font-size:13px; color:var(--text-light); margin-top:5px;">Enter your delivery PIN</p>
        <div class="pin-error" id="pinError"></div>
        <div class="pin-dots" id="pinDots">
            <div class="pin-dot"></div>
            <div class="pin-dot"></div>
            <div class="pin-dot"></div>
            <div class="pin-dot"></div>
        </div>
        <div class="pin-keypad">
            <?php foreach ([1,2,3,4,5,6,7,8,9] as $n): ?>
            <button class="pin-key" onclick="pinPress(<?= $n ?>)"><?= $n ?></button>
            <?php endforeach; ?>
            <button class="pin-key" onclick="pinDelete()"><i class="fas fa-backspace"></i></button>
            <button class="pin-key" onclick="pinPress(0)">0</button>
            <button class="pin-key" onclick="pinSubmit()">✓</button>
        </div>
        <div class="cancel-btn" onclick="closeModal()">Cancel</div>
    </div>
</div>

<form method="POST" id="loginForm" style="display:none;">
    <input type="hidden" name="rider_id" id="formRiderId">
    <input type="hidden" name="token" id="formToken">
</form>

<script>
let selId = null;
let pinVal = '';

function selectRider(id, name) {
    selId = id; pinVal = '';
    document.getElementById('pinRiderName').textContent = name;
    document.getElementById('pinError').textContent = '';
    updateDots();
    document.getElementById('pinModal').classList.add('open');
}
function closeModal() { document.getElementById('pinModal').classList.remove('open'); }
function pinPress(n) {
    if(pinVal.length < 4) { pinVal += n; updateDots(); }
    if(pinVal.length === 4) setTimeout(pinSubmit, 200);
}
function pinDelete() { pinVal = pinVal.slice(0,-1); updateDots(); }
function updateDots() {
    document.querySelectorAll('.pin-dot').forEach((d,i) => d.classList.toggle('filled', i < pinVal.length));
}
function pinSubmit() {
    if(pinVal.length < 4) return;
    fetch('<?= BASE_URL ?>/api/rider_verify_pin.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ rider_id: selId, pin: pinVal })
    }).then(r=>r.json()).then(d => {
        if(d.success) {
            document.getElementById('formRiderId').value = selId;
            document.getElementById('formToken').value = d.token;
            document.getElementById('loginForm').submit();
        } else {
            document.getElementById('pinError').textContent = d.message || 'Incorrect PIN';
            pinVal = ''; updateDots();
        }
    });
}
</script>
</body>
</html>
