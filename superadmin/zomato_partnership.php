<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/zomato_config.php';
require_once __DIR__ . '/includes/auth_check.php';

$db = getDB();

// 1. Calculate Stats
$totalRestaurants = $db->query("SELECT COUNT(*) FROM restaurants")->fetchColumn();
$zomatoIntegrated = $db->query("SELECT COUNT(*) FROM restaurants WHERE zomato_res_id IS NOT NULL AND zomato_res_id != ''")->fetchColumn();

// 30-day order count for Zomato
$thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));
$zomatoOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE order_source = 'zomato' AND created_at >= ?");
$zomatoOrders->execute([$thirtyDaysAgo]);
$zomatoOrderCount = $zomatoOrders->fetchColumn();

// 2. Fetch Zomato Restaurants
$stmt = $db->query("SELECT id, name, zomato_res_id, is_zomato_active FROM restaurants WHERE zomato_res_id IS NOT NULL AND zomato_res_id != ''");
$zomatoList = $stmt->fetchAll();

// 3. Fetch Recent Activity Logs
$logStmt = $db->query("
    SELECT l.*, o.order_number 
    FROM zomato_activity_log l
    LEFT JOIN orders o ON l.order_id = o.id
    ORDER BY l.created_at DESC 
    LIMIT 10
");
$recentLogs = $logStmt->fetchAll();

$pageTitle = 'Zomato Partnership Hub';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
    :root {
        --zomato-red: #cb202d;
        --tech-blue: #3498db;
        --glass-bg: rgba(255, 255, 255, 0.95);
        --card-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }

    .main-content {
        background: #f0f2f5;
        min-height: 100vh;
        padding-bottom: 50px;
    }

    .hub-header {
        background: linear-gradient(135deg, #1e272e, #000);
        color: #fff;
        padding: 60px 30px 100px 30px;
        border-radius: 0 0 40px 40px;
        margin-bottom: -100px;
        position: relative;
        z-index: 1;
    }

    .hub-header h1 {
        font-size: 32px;
        font-weight: 900;
        margin-bottom: 8px;
        letter-spacing: -1px;
    }

    .hub-header p {
        opacity: 0.9;
        font-size: 15px;
        color: #dfe6e9; /* Light grey instead of white to improve legibility */
        margin-bottom: 20px;
    }

    .stats-container {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
        position: relative;
        z-index: 2;
        padding: 0 30px;
    }

    .stat-card {
        background: var(--glass-bg);
        padding: 25px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(255,255,255,0.3);
        transition: transform 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .stat-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #7f8c8d;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 900;
        color: #2c3e50;
        line-height: 1;
    }

    .stat-subtext {
        font-size: 13px;
        opacity: 0.6;
        font-weight: 500;
    }

    .grid-main {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 30px;
        padding: 30px;
        margin-top: 20px;
    }

    .pro-card {
        background: #fff;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(0,0,0,0.03);
        height: 100%;
    }

    .pro-card-header {
        padding: 20px 25px;
        background: #fafafa;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .pro-card-title {
        font-weight: 800;
        font-size: 15px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .code-block {
        background: #2d3436;
        color: #fab1a0;
        padding: 20px;
        border-radius: 12px;
        font-family: 'Fira Code', monospace;
        font-size: 13px;
        line-height: 1.6;
        overflow-x: auto;
        margin: 0;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .endpoint-row {
        padding: 15px 25px;
        border-bottom: 1px solid #f9f9f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .endpoint-label {
        font-weight: 600;
        font-size: 13px;
        color: #636e72;
    }

    .endpoint-value {
        font-family: monospace;
        background: #f1f2f6;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 12px;
        color: #2c3e50;
    }

    .checklist-item {
        display: flex;
        gap: 15px;
        padding: 18px 25px;
        border-bottom: 1px solid #f9f9f9;
        transition: background 0.2s ease;
    }

    .checklist-item:hover {
        background: #fcfcfc;
    }

    .checklist-icon {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .check-done { background: #2ecc71; color: #fff; }
    .check-pending { background: #dfe6e9; color: #b2bec3; }

    .checklist-text h4 { font-size: 14px; font-weight: 700; margin-bottom: 2px; color: #2c3e50; }
    .checklist-text p { font-size: 12px; opacity: 0.6; margin: 0; }

    .btn-simulator {
        background: var(--tech-blue);
        color: #fff;
        border: none;
        padding: 12px 25px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        justify-content: center;
    }

    .btn-simulator:hover {
        background: #2980b9;
        transform: scale(1.02);
    }

    .log-row {
        padding: 12px 25px;
        border-bottom: 1px solid #f9f9f9;
        font-size: 12px;
    }

    .log-status {
        padding: 2px 8px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 10px;
        text-transform: uppercase;
    }

    .status-badge-blue { background: #e3f2fd; color: #1976d2; }
    .status-badge-green { background: #e8f5e9; color: #2e7d32; }

    /* Tags */
    .tag-premium {
        background: #f1f2f6;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        color: #2c3e50;
    }
</style>

<div class="main-content">
    <div class="hub-header">
        <h1>Zomato Partnership Hub</h1>
        <p>Enterprise POS Integration & Multi-Outlet Management</p>
    </div>

    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-label"><i class="fas fa-store"></i> Active Outlets</div>
            <div class="stat-value"><?= $zomatoIntegrated ?> <span class="stat-subtext">/ 50</span></div>
            <div class="progress-bar" style="height:6px; background:#eee; border-radius:3px; margin-top:15px;">
                <div style="width:<?= min(100, ($zomatoIntegrated/50)*100) ?>%; height:100%; background:#27ae60; border-radius:3px;"></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><i class="fas fa-shopping-cart" style="color:var(--zomato-red);"></i> Monthly Orders</div>
            <div class="stat-value"><?= number_format($zomatoOrderCount) ?> <span class="stat-subtext">/ 10k</span></div>
            <div class="progress-bar" style="height:6px; background:#eee; border-radius:3px; margin-top:15px;">
                <div style="width:<?= min(100, ($zomatoOrderCount/10000)*100) ?>%; height:100%; background:var(--zomato-red); border-radius:3px;"></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><i class="fas fa-shield-alt" style="color:#f39c12;"></i> Security Status</div>
            <div class="stat-value" style="color:#f39c12;">Evaluation</div>
            <div class="stat-subtext" style="display:block; margin-top:5px;">VAPT Audit Pending</div>
        </div>
    </div>

    <div class="grid-main">
        <!-- LEFT COLUMN -->
        <div style="display:flex; flex-direction:column; gap:30px;">
            <!-- Integration Parameters -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <div class="pro-card-title"><i class="fas fa-terminal"></i> Connectivity Credentials</div>
                    <span class="tag-premium">v2.0 Stable</span>
                </div>
                <div style="padding: 20px 25px; background: #fffcf0; border-bottom: 1px solid #f9f5e0; font-size: 13px; color: #856404;">
                    <i class="fas fa-exclamation-triangle"></i> Use these values for the <strong>Zomato POS Onboarding Form</strong>.
                </div>
                <div class="pro-card-content" style="padding: 0 25px 25px 25px;">
                    <div class="endpoint-row">
                        <span class="endpoint-label">Test Store ID</span>
                        <span class="endpoint-badge" style="background:#f1f2f6; color:#2c3e50;">TEST_POS_ae9a39d6</span>
                    </div>
                    <div class="endpoint-row">
                        <span class="endpoint-label">Staging Base URL</span>
                        <span class="endpoint-url" style="color:var(--zomato-red); font-weight:700;">https://syncpos.infinityfreeapp.com/</span>
                    </div>
                    <div class="endpoint-row">
                        <span class="endpoint-label">Place Order Callback</span>
                        <span class="endpoint-url">/api/zomato/place_order.php</span>
                    </div>
                    <div class="endpoint-row">
                        <span class="endpoint-label">Status Update Callback</span>
                        <span class="endpoint-url">/api/zomato/update_status.php</span>
                    </div></div>
                <div style="padding:25px;">
                    <div style="font-size:12px; font-weight:700; margin-bottom:10px; color:#636e72;">Authorization Headers</div>
                    <pre class="code-block">{
  "Content-Type": "application/json",
  "api-key": "<?= ZOMATO_API_KEY ?>"
}</pre>
                </div>
            </div>

            <!-- Integrated Outlets -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <div class="pro-card-title"><i class="fas fa-map-marker-alt"></i> Production Outlets</div>
                </div>
                <div class="data-table-wrapper">
                    <table class="data-table" style="margin:0;">
                        <thead>
                            <tr>
                                <th>Outlet Name</th>
                                <th>Zomato ID</th>
                                <th>Connectivity</th>
                                <th style="text-align:right;">Control</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($zomatoList)): ?>
                            <tr><td colspan="4" class="text-center" style="padding:40px; color:#b2bec3;">No outlets synchronized yet.</td></tr>
                            <?php else: ?>
                            <?php foreach ($zomatoList as $z): ?>
                            <tr>
                                <td style="font-weight:700;"><?= htmlspecialchars($z['name']) ?></td>
                                <td><code><?= htmlspecialchars($z['zomato_res_id']) ?></code></td>
                                <td>
                                    <span style="display:inline-flex; align-items:center; gap:6px; font-weight:700; color:<?= $z['is_zomato_active'] ? '#2ecc71' : '#e74c3c' ?>; font-size:12px;">
                                        <span style="width:8px; height:8px; border-radius:50%; background:currentColor;"></span>
                                        <?= $z['is_zomato_active'] ? 'Live' : 'Maintenance' ?>
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <a href="restaurant_details.php?id=<?= $z['id'] ?>" class="btn btn-outline btn-sm" style="border-radius:8px;"><i class="fas fa-external-link-alt"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div style="display:flex; flex-direction:column; gap:30px;">
            <!-- Technical Setup Checklist -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <div class="pro-card-title"><i class="fas fa-clipboard-list"></i> Onboarding Roadmap</div>
                </div>
                <div>
                    <div class="checklist-item">
                        <div class="checklist-icon check-done"><i class="fas fa-check"></i></div>
                        <div class="checklist-text">
                            <h4>Phase 1: API Development</h4>
                            <p>End-to-end Zomato callbacks integrated.</p>
                        </div>
                    </div>
                    <div class="checklist-item">
                        <div class="checklist-icon <?= empty($zomatoList) ? 'check-pending' : 'check-done' ?>"><i class="fas fa-<?= empty($zomatoList) ? 'clock' : 'check' ?>"></i></div>
                        <div class="checklist-text">
                            <h4>Phase 2: Outlet Mapping</h4>
                            <p>Link your POS outlets to Zomato IDs.</p>
                        </div>
                    </div>
                    <div class="checklist-item">
                        <div class="checklist-icon check-done"><i class="fas fa-check"></i></div>
                        <div class="checklist-text">
                            <h4>Phase 3: Public Connectivity</h4>
                            <p>Live: <code>syncpos.infinityfreeapp.com</code></p>
                        </div>
                    </div>
                    <div class="checklist-item">
                        <div class="checklist-icon check-pending"><i class="fas fa-rocket"></i></div>
                        <div class="checklist-text">
                            <h4>Phase 4: Official Registration</h4>
                            <p>Submit Google Form for evaluation.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Technical Simulator -->
            <div class="pro-card" style="background: linear-gradient(135deg, #1e272e, #2d3436); color: #fff;">
                <div style="padding: 25px;">
                    <div style="font-weight:800; font-size:16px; margin-bottom:15px; display:flex; align-items:center; gap:10px;">
                        <i class="fas fa-vial text-primary"></i> Order Simulator
                    </div>
                    <p style="font-size:12px; opacity:0.7; margin-bottom:25px;">
                        Simulate a Zomato order injection to verify your terminal's real-time notifications.
                    </p>
                    
                    <div style="margin-bottom:20px;">
                        <label style="font-size:11px; font-weight:700; text-transform:uppercase; opacity:0.5; display:block; margin-bottom:8px;">Target Restaurant</label>
                        <select id="simulator_res_id" style="width:100%; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:12px; border-radius:12px;">
                            <?php if (empty($zomatoList)): ?>
                                <option value="">-- No Linked Outlets --</option>
                            <?php else: ?>
                                <?php foreach ($zomatoList as $z): ?>
                                    <option value="<?= htmlspecialchars($z['zomato_res_id']) ?>"><?= htmlspecialchars($z['name']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-top:15px;">
                        <button onclick="runZomatoSimulator()" class="btn-simulator" id="sim_btn">
                            <i class="fas fa-bolt"></i> Inject Mock Order
                        </button>
                        <button onclick="runMenuSync()" class="btn-simulator" style="background:var(--zomato-red);" id="sync_btn">
                            <i class="fas fa-sync-alt"></i> Synchronize Menu
                        </button>
                    </div>

                    <div id="sim_result" style="display:none; margin-top:20px; padding:15px; background:rgba(255,255,255,0.05); border-radius:12px; font-size:12px; font-family:monospace; line-height:1.6; min-height:80px; word-break:break-all; white-space:pre-wrap; border: 1px solid rgba(255,255,255,0.1);"></div>
                </div>
            </div>

            <!-- Real-Time Activity Log -->
            <div class="pro-card">
                <div class="pro-card-header">
                    <div class="pro-card-title"><i class="fas fa-history"></i> Zomato Sync Logs</div>
                    <span style="font-size:10px; color:var(--tech-blue); font-weight:700;">LIVE</span>
                </div>
                <div>
                    <?php if (empty($recentLogs)): ?>
                        <div style="padding:30px; text-align:center; color:#b2bec3; font-size:12px;">No activity recorded yet.</div>
                    <?php else: ?>
                        <?php foreach($recentLogs as $log): ?>
                            <div class="log-row">
                                <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                                    <span style="font-weight:700;"><?= $log['order_number'] ?: 'Order Sync' ?></span>
                                    <span class="log-status <?= $log['is_success'] ? 'status-badge-green' : 'status-badge-red' ?>">
                                        <?= $log['status_sent'] ?>
                                    </span>
                                </div>
                                <div style="opacity:0.5; font-size:10px;"><?= date('H:i:s, d M', strtotime($log['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function runMenuSync() {
    const resId = document.getElementById('simulator_res_id').value;
    const btn = document.getElementById('sync_btn');
    const resultBox = document.getElementById('sim_result');
    
    if (!resId) {
        alert("Please select a restaurant first.");
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Pushing Menu...';
    resultBox.style.display = 'block';
    resultBox.style.color = '#fff';
    resultBox.innerHTML = '> Reading local database...<br>> Mapping Categories...';

    try {
        const response = await fetch('../api/zomato/push_menu.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'api-key': '<?= ZOMATO_API_KEY ?>'
            },
            body: JSON.stringify({ "zomato_res_id": resId })
        });

        const text = await response.text();
        let result;
        try {
            result = JSON.parse(text);
        } catch (e) {
            resultBox.style.color = '#e74c3c';
            resultBox.innerHTML = `> FORMAT ERROR<br>> InfinityFree returned non-JSON data.<br>> Raw Output: ${text.substring(0, 100)}...`;
            return;
        }
        
        if (result.success) {
            resultBox.style.color = '#2ecc71';
            resultBox.innerHTML = `> MENU SYNC SUCCESSFUL<br>> ITEMS PUSHED: ${result.item_count}<br>> JOB_ID: ${result.job_id}<br><br>Action: Refreshing Activity Log...`;
            setTimeout(() => location.reload(), 2000);
        } else {
            resultBox.style.color = '#e74c3c';
            resultBox.innerHTML = `> SYNC FAILED<br>> ERROR: ${result.message}`;
        }
    } catch (error) {
        resultBox.style.color = '#e74c3c';
        resultBox.innerHTML = `> NETWORK ERROR<br>> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Synchronize Menu';
    }
}

async function runZomatoSimulator() {
    const resId = document.getElementById('simulator_res_id').value;
    const btn = document.getElementById('sim_btn');
    const resultBox = document.getElementById('sim_result');
    
    if (!resId) {
        alert("Please select a restaurant first.");
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    resultBox.style.display = 'block';
    resultBox.style.color = '#fff';
    resultBox.innerHTML = '> Connecting to Sandbox...';

    const mockOrder = {
        "order_id": "ZOM-" + Math.floor(Math.random() * 1000000),
        "res_id": resId,
        "customer": { "name": "Zomato Test User", "phone": "9988776655" },
        "delivery_address": "Zomato HQ, Gurugram, India",
        "order_total": 599.00,
        "order_total_before_tax": 500.00,
        "total_tax": 99.00,
        "instructions": "Leave at the gate",
        "items": [
            { "name": "Classic Zomato Pizza", "price": 400, "quantity": 1, "customizations": "Extra Cheese" },
            { "name": "Coke Zero (300ml)", "price": 100, "quantity": 1 }
        ]
    };

    try {
        const response = await fetch('../api/zomato/place_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'api-key': '<?= ZOMATO_API_KEY ?>'
            },
            body: JSON.stringify(mockOrder)
        });

        const result = await response.json();
        
        if (result.success) {
            resultBox.style.color = '#2ecc71';
            resultBox.innerHTML = `> INJECTION SUCCESSFUL<br>> ORDER_NO: ${result.order_number}<br>> INTERNAL_ID: ${result.order_id}<br><br>Action: Refreshing terminal...`;
            setTimeout(() => location.reload(), 2000);
        } else {
            resultBox.style.color = '#e74c3c';
            resultBox.innerHTML = `> INJECTION FAILED<br>> ERROR: ${result.message}`;
        }
    } catch (error) {
        resultBox.style.color = '#e74c3c';
        resultBox.innerHTML = `> NETWORK ERROR<br>> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-bolt"></i> Inject Mock Order';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
