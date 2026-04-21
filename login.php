<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

// Handle Restaurant Selection
if (isset($_GET['select_restaurant'])) {
    $storeId = (int)$_GET['select_restaurant'];
    
    // Only allow selection if the store belongs to the currently logged in Admin.
    $adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
    if ($adminId) {
        $check = $db->prepare("SELECT id FROM restaurants WHERE id = ? AND is_active = 1 AND id IN (SELECT restaurant_id FROM admin_users WHERE id = ?)");
        $check->execute([$storeId, $adminId]);
        if ($check->fetch()) {
            $_SESSION['restaurant_id'] = $storeId;
        }
    }
    header('Location: login.php');
    exit;
}

// Clear restaurant session if 'change' requested
if (isset($_GET['change_restaurant'])) {
    unset($_SESSION['restaurant_id'], $_SESSION['staff_token']);
}

$restaurantId = isset($_SESSION['restaurant_id']) ? $_SESSION['restaurant_id'] : null;

// If a restaurant is selected but becomes inactive, clear it
if ($restaurantId && !isRestaurantActive($restaurantId)) {
    unset($_SESSION['restaurant_id'], $_SESSION['staff_token']);
    $restaurantId = null;
}

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['staff_id'])) {
    if (!isRestaurantActive($restaurantId)) {
        header('Location: login.php?error=deactivated');
        exit;
    }
    $stmt = $db->prepare("SELECT * FROM staff WHERE id = ? AND is_active = 1 AND restaurant_id = ?");
    $stmt->execute([$_POST['staff_id'], $restaurantId]);
    $staff = $stmt->fetch();
    if ($staff) {
        $token = createStaffSession($db, $staff['id']);
        
        $needsShift = (bool)$staff['shift_mandatory'];
        $hasActiveShift = false;
        if ($needsShift) {
            $stmt = $db->prepare("SELECT id FROM shifts WHERE staff_id = ? AND status = 'active' AND restaurant_id = ?");
            $stmt->execute([$staff['id'], $restaurantId]);
            $hasActiveShift = $stmt->fetch() ? true : false;
        }

        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>
<script>
sessionStorage.setItem("pos_token","' . $token . '");
const needsShift = ' . ($needsShift && !$hasActiveShift ? 'true' : 'false') . ';
const staffId = ' . $staff['id'] . ';
if (needsShift) {
    window.location.replace("' . BASE_URL . '/login.php?start_shift=1&staff_id=" + staffId);
} else {
    window.location.replace("' . BASE_URL . '/index.php");
}
</script>
</body></html>';
        exit;
    }
}

// ... helper and session check ...
function createStaffSession($db, $staffId) {
    $token = bin2hex(random_bytes(32));
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';
    // Note: staff_sessions table doesn't have restaurant_id currently, 
    // it's linked via staff_id.
    $db->prepare("INSERT INTO staff_sessions (staff_id, token, ip) VALUES (?, ?, ?)")
       ->execute([$staffId, $token, $ip]);
    $_SESSION['staff_token'] = $token;
    return $token;
}

$existingToken = $_SESSION['staff_token'] ?? '';
if ($existingToken && !isset($_GET['start_shift'])) {
    $check = $db->prepare("
        SELECT ss.id FROM staff_sessions ss
        JOIN staff s ON ss.staff_id = s.id
        WHERE ss.token = ? AND s.is_active = 1 LIMIT 1
    ");
    $check->execute([$existingToken]);
    if ($check->fetch()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    unset($_SESSION['staff_token']);
}

// Only show restaurants that the currently logged-in admin owns
$adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
$restaurants = [];
if ($adminId) {
    $stmt = $db->prepare("SELECT r.id, r.name FROM restaurants r JOIN admin_users a ON r.id = a.restaurant_id WHERE r.is_active = 1 AND a.id = ?");
    $stmt->execute([$adminId]);
    $restaurants = $stmt->fetchAll();
}

$staffList = [];
if ($restaurantId) {
    $stmt = $db->prepare("SELECT * FROM staff WHERE is_active = 1 AND restaurant_id = ? ORDER BY name");
    $stmt->execute([$restaurantId]);
    $staffList = $stmt->fetchAll();
}

$restName  = $restaurantId ? getSetting('restaurant_name', 'Restaurant POS') : 'Select Restaurant';
$terminalId = 'POS-' . strtoupper(substr(md5(gethostname()), 0, 8));

$isStartShift = isset($_GET['start_shift']) && isset($_GET['staff_id']);
$shiftStaff = null;
if ($isStartShift && $restaurantId) {
    $stmt = $db->prepare("SELECT id, name, shift_mandatory FROM staff WHERE id = ? AND restaurant_id = ?");
    $stmt->execute([$_GET['staff_id'], $restaurantId]);
    $shiftStaff = $stmt->fetch();
    
    if ($shiftStaff && !$shiftStaff['shift_mandatory']) {
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · <?= htmlspecialchars($restName) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #00c6aa 0%, #a8edde 40%, #dff9f4 60%, #b8f0e8 80%, #00c6aa 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

/* Main white card */
.login-card {
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(20px);
    border-radius: 18px;
    width: 100%;
    max-width: 900px;
    min-height: 480px;
    box-shadow: 0 20px 60px rgba(0,180,140,0.18), 0 4px 24px rgba(0,0,0,0.08);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* Top bar */
.login-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 24px;
    border-bottom: 1px solid #e8f5f2;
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
.login-topbar-title i { color: #00b894; }
.terminal-id {
    font-size: 11px;
    color: #888;
    font-family: monospace;
    background: #f0faf8;
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid #d0ede8;
}

/* Body */
.login-body {
    padding: 28px 28px 20px;
    flex: 1;
}

/* Section header */
.section-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 20px;
}
.section-title { font-size: 18px; font-weight: 700; color: #1a1a1a; }
.section-sub   { font-size: 12px; color: #888; margin-top: 2px; }


/* Staff grid */
.staff-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
}
@media (max-width: 600px) { .staff-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 380px)  { .staff-grid { grid-template-columns: 1fr; } }

/* Staff card */
.staff-card {
    background: #fff;
    border: 1.5px solid #e0f0ec;
    border-radius: 10px;
    padding: 14px 16px;
    cursor: pointer;
    transition: border-color 0.2s, box-shadow 0.2s, transform 0.15s;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 72px;
    position: relative;
    overflow: hidden;
}
.staff-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(0,184,148,0.03), transparent);
    opacity: 0;
    transition: opacity 0.2s;
}
.staff-card:hover {
    border-color: #00b894;
    box-shadow: 0 4px 20px rgba(0,184,148,0.15);
    transform: translateY(-2px);
}
.staff-card:hover::before { opacity: 1; }
.staff-card:active { transform: translateY(0); box-shadow: none; }

.staff-name {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a1a;
}
.staff-role {
    font-size: 11px;
    color: #888;
    margin-top: 3px;
    text-transform: capitalize;
}
.arrow-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(0,184,148,0.08);
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
    flex-shrink: 0;
}
.arrow-btn i { color: #00b894; font-size: 14px; }
.staff-card:hover .arrow-btn { background: #00b894; }
.staff-card:hover .arrow-btn i { color: #fff; }

/* PIN Modal */
.pin-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,0.4);
    display: flex; align-items: center; justify-content: center;
    z-index: 100; opacity: 0; pointer-events: none; transition: opacity 0.2s;
    backdrop-filter: blur(4px);
}
.pin-overlay.open { opacity: 1; pointer-events: auto; }
.pin-box {
    background: #fff;
    border-radius: 16px;
    padding: 28px 32px;
    width: 320px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    text-align: center;
    transform: scale(0.9);
    transition: transform 0.2s;
}
.pin-overlay.open .pin-box { transform: scale(1); }
.pin-avatar {
    width: 64px; height: 64px; border-radius: 50%;
    background: linear-gradient(135deg,#00b894,#00d2a0);
    margin: 0 auto 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; color: #fff; font-weight:700;
}
.pin-name { font-size: 18px; font-weight: 700; color: #1a1a1a; margin-bottom: 4px; }
.pin-label { font-size: 12px; color: #888; margin-bottom: 20px; }
.pin-dots { display: flex; justify-content: center; gap: 10px; margin-bottom: 20px; }
.pin-dot { width: 12px; height: 12px; border-radius: 50%; background: #e0eceb; transition: background 0.15s; }
.pin-dot.filled { background: #00b894; }
.pin-keypad { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
.pin-key {
    background: #f5faf9; border: 1.5px solid #ddeee9; border-radius: 10px;
    padding: 14px 0; font-size: 16px; font-weight: 600; color: #1a1a1a;
    cursor: pointer; transition: background 0.15s, border-color 0.15s;
}
.pin-key:hover { background: #e0f5ef; border-color: #00b894; }
.pin-key.del   { color: #e74c3c; }
.pin-key.login-direct { grid-column: span 3; background: #00b894; color: #fff; border-color: #00b894; margin-top: 4px; }
.pin-key.login-direct:hover { background: #00a381; }
.pin-cancel-link { margin-top: 14px; font-size: 12px; color: #888; cursor: pointer; }
.pin-cancel-link:hover { color: #e74c3c; }
.pin-error { font-size: 12px; color: #e74c3c; min-height: 18px; margin-bottom: 4px; }
.pin-helper-text { margin-top: 20px; font-size: 11px; color: #008f72; background: #e0f5ef; padding: 10px; border-radius: 8px; font-weight: 600; text-align: center; border: 1px dashed #00b894; }

/* Shift screen */
.shift-overlay {
    position: fixed; inset: 0; background: #fff;
    display: flex; align-items: center; justify-content: center;
    z-index: 200;
}
.shift-box {
    text-align: center; max-width: 400px; padding: 40px;
}
.shift-icon {
    font-size: 60px; color: #00b894; margin-bottom: 20px;
}
.btn-shift-start {
    background: #00b894; color: #fff; border: none; padding: 16px 32px;
    border-radius: 12px; font-size: 18px; font-weight: 700; cursor: pointer;
    margin-top: 24px; width: 100%; transition: transform 0.2s;
}
.btn-shift-start:active { transform: scale(0.98); }

/* No staff state */
.no-staff { text-align: center; padding: 40px 20px; color: #888; }
.no-staff i { font-size: 40px; color: #c0ddd8; margin-bottom: 14px; }

/* footer */
.login-footer {
    padding: 12px 24px;
    border-top: 1px solid #edf5f3;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11px;
    color: #aaa;
}
.footer-brand { display: flex; align-items: center; gap: 6px; }
.footer-brand strong { color: #00b894; }

</style>
</head>
<body>

<div class="login-card">
    <!-- Top Bar -->
    <div class="login-topbar">
        <div class="login-topbar-title">
            <i class="fas fa-desktop"></i>
            Login Page
        </div>
        <div class="terminal-id"><?= htmlspecialchars($terminalId) ?></div>
    </div>

    <!-- Body -->
    <div class="login-body">
        <?php if (!$restaurantId): ?>
        <div class="section-header">
            <div>
                <div class="section-title">Select Restaurant</div>
                <div class="section-sub">Choose your restaurant to continue Login</div>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="register.php" class="btn-outline btn-sm" style="text-decoration:none; font-size:12px; color:var(--primary); border:1px solid; padding:6px 12px; border-radius:4px;"><i class="fas fa-plus"></i> Register</a>
                <a href="admin/login.php" class="btn-outline btn-sm" style="text-decoration:none; font-size:12px; color:var(--primary); border:1px solid; padding:6px 12px; border-radius:4px;"><i class="fas fa-user-shield"></i> Admin Login</a>
            </div>
        </div>

        <?php if ($adminId): ?>
            <?php if (empty($restaurants)): ?>
            <div class="no-staff">
                <i class="fas fa-store-slash"></i>
                <p>No restaurants found for your account.</p>
            </div>
            <?php else: ?>
            <div class="staff-grid">
                <?php foreach ($restaurants as $r): ?>
                <div class="staff-card" onclick="window.location.href='?select_restaurant=<?= $r['id'] ?>'">
                    <div>
                        <div class="staff-name"><?= htmlspecialchars($r['name']) ?></div>
                        <div class="staff-role">Click to select</div>
                    </div>
                    <button class="arrow-btn" tabindex="-1">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="max-width:400px; margin: 40px auto; text-align:center;">
                <div style="margin-bottom:20px; color:#666;">
                    <i class="fas fa-lock" style="font-size:40px; color:#ddd; margin-bottom:15px;"></i>
                    <p>You must be logged in as an Admin to select a restaurant.</p>
                </div>
                <a href="admin/login.php" class="btn-shift-start" style="text-decoration:none; display:inline-block; margin-top:0;">Go to Admin Login <i class="fas fa-arrow-right" style="margin-left:8px;"></i></a>
            </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="section-header">
            <div>
                <div class="section-title">Staff login</div>
                <div class="section-sub">Click on your profile to login</div>
            </div>
            <a href="?change_restaurant=1" class="btn-outline btn-sm" style="text-decoration:none; font-size:12px; color:var(--primary); border:1px solid; padding:4px 8px; border-radius:4px;"><i class="fas fa-exchange-alt"></i> Change</a>
        </div>

        <?php if (empty($staffList)): ?>
        <div class="no-staff">
            <i class="fas fa-users-slash"></i>
            <p>No staff members found for this restaurant.</p>
        </div>
        <?php else: ?>
        <div class="staff-grid" id="staffGrid">
            <?php foreach ($staffList as $s): ?>
            <div class="staff-card" onclick="selectStaff(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['name'])) ?>', <?= $s['pin'] ? 'true' : 'false' ?>)">
                <div>
                    <div class="staff-name"><?= htmlspecialchars($s['name']) ?></div>
                    <div style="font-size:10px; color:var(--text-light); margin-top:2px;">ID: #<?= htmlspecialchars($s['login_id'] ?: $s['id']) ?></div>
                    <div class="staff-role"><?= ucfirst($s['role']) ?></div>
                </div>
                <button class="arrow-btn" tabindex="-1">
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="login-footer">
        <div class="footer-brand">
            <i class="fas fa-utensils" style="color:#00b894;"></i>
            <strong><?= htmlspecialchars($restName) ?></strong>
        </div>
        <div style="display:flex; gap:15px; align-items:center;">
             <a href="admin/login.php" style="color:#888; text-decoration:none;"><i class="fas fa-user-shield"></i> Admin Login</a>
             <span><?= date('l, d F Y · h:i A') ?></span>
        </div>
    </div>
</div>

<?php if ($isStartShift && $shiftStaff): ?>
<div class="shift-overlay">
    <div class="shift-box">
        <div class="shift-icon"><i class="fas fa-clock"></i></div>
        <h2 style="font-size:24px; font-weight:800;"><?= htmlspecialchars($shiftStaff['name']) ?></h2>
        <p style="color:#888; margin-top:10px;">Your shift hasn't started yet.</p>
        <button class="btn-shift-start" onclick="startShift(<?= $shiftStaff['id'] ?>, event)">
            <i class="fas fa-play" style="margin-right:8px;"></i> Start Shift Now
        </button>
        <div style="margin-top:20px;">
            <a href="login.php" style="color:#888; text-decoration:none; font-size:14px;">← Back to login</a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- PIN Modal -->
<div class="pin-overlay" id="pinModal">
    <div class="pin-box">
        <div class="pin-avatar" id="pinAvatar">A</div>
        <div class="pin-name"  id="pinName">Staff</div>
        <div class="pin-label">Enter PIN or tap Login</div>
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
            <button class="pin-key del" onclick="pinDelete()"><i class="fas fa-delete-left"></i></button>
            <button class="pin-key" onclick="pinPress(0)">0</button>
            <button class="pin-key" onclick="pinSubmit()">✓</button>
        </div>
        <div class="pin-cancel-link" onclick="closePinModal()">← Cancel</div>
        <p class="pin-helper-text"><i class="fas fa-info-circle"></i> Write any 4 digit numbers to login in id</p>
    </div>
</div>


<!-- Hidden form for login POST -->
<form method="POST" id="loginForm" style="display:none;">
    <input type="hidden" name="staff_id" id="loginStaffId">
</form>

<script>
let selectedStaffId  = null;
let selectedHasPin   = false;
let pinValue         = '';

function selectStaff(id, name, hasPin) {
    selectedStaffId = id;
    selectedHasPin  = hasPin;
    pinValue        = '';
    document.getElementById('pinName').textContent = name;
    document.getElementById('pinAvatar').textContent = name.charAt(0).toUpperCase();
    document.getElementById('pinError').textContent  = '';
    updateDots();
    document.getElementById('pinModal').classList.add('open');
}

function closePinModal() {
    document.getElementById('pinModal').classList.remove('open');
    selectedStaffId = null; pinValue = '';
}

function pinPress(n) {
    if (pinValue.length >= 4) return;
    pinValue += n;
    updateDots();
    document.getElementById('pinError').textContent = '';
    if (pinValue.length === 4) setTimeout(pinSubmit, 180);
}
function pinDelete() { pinValue = pinValue.slice(0,-1); updateDots(); }
function updateDots() {
    document.querySelectorAll('.pin-dot').forEach((d,i) => d.classList.toggle('filled', i < pinValue.length));
}

function loginDirect() {
    // Login without checking PIN (for staff without PIN)
    submitLogin(selectedStaffId);
}

function pinSubmit() {
    if (!selectedHasPin) { loginDirect(); return; }
    if (pinValue.length < 4) {
        document.getElementById('pinError').textContent = 'Enter a 4-digit PIN';
        return;
    }
    // Verify PIN via API
    fetch('<?= BASE_URL ?>/api/verify_pin.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ staff_id: selectedStaffId, pin: pinValue })
    }).then(r=>r.json()).then(d => {
        if (d.success) {
            submitLogin(selectedStaffId);
        } else {
            document.getElementById('pinError').textContent = 'Incorrect PIN. Try again.';
            pinValue = ''; updateDots();
        }
    });
}

function submitLogin(id) {
    document.getElementById('loginStaffId').value = id;
    document.getElementById('loginForm').submit();
}


async function startShift(id, e) {
    const btn = e.target.closest('button');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Starting...';
    
    try {
        const res = await fetch('<?= BASE_URL ?>/api/manage_shift.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ action: 'start', type: 'staff', id: id })
        });
        const d = await res.json();
        if (d.success) {
            window.location.replace("index.php");
        } else {
            alert(d.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-play"></i> Start Shift Now';
        }
    } catch (e) {
        alert('Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-play"></i> Start Shift Now';
    }
}

// Close modal on backdrop click
document.querySelectorAll('.pin-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});
</script>
</body>
</html>
