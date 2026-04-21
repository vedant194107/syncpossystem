<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$tableId = $_GET['t'] ?? null;
if (!$tableId) { die("Invalid Table ID"); }

// Get table info
$stmt = $db->prepare("SELECT table_number FROM restaurant_tables WHERE id = ?");
$stmt->execute([$tableId]);
$tableNumber = $stmt->fetchColumn() ?: "Unknown";

// Customers now provide a phone number when ordering. The frontend will pass it to the bill.
// We get the phone from the session (set during order creation) to isolate their specific bill.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$customerPhone = $_SESSION['customer_phone'] ?? null;

if (!$customerPhone) {
    // If no phone is in session, we show a friendly message instead of other people's orders.
    $activeOrders = [];
} else {
    // Get active orders for this table AND this specific customer (not settled)
    $stmt = $db->prepare("
        SELECT o.*, c.name as customer_name, c.phone as customer_phone
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        WHERE o.table_id = ? AND c.phone = ? AND o.status != 'settled'
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$tableId, $customerPhone]);
    $activeOrders = $stmt->fetchAll();
}

$totalBill = 0;
$allItems = [];

foreach ($activeOrders as $order) {
    $totalBill += $order['total_amount'];
    $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$order['id']]);
    $items = $stmt->fetchAll();
    foreach ($items as $item) {
        $name = $item['item_name'];
        if (!isset($allItems[$name])) {
            $allItems[$name] = [
                'name' => $name,
                'qty' => 0,
                'total' => 0
            ];
        }
        $allItems[$name]['qty'] += $item['quantity'];
        $allItems[$name]['total'] += $item['total_price'];
    }
}
$allItems = array_values($allItems); // Re-index for the template


$restName = getSetting('restaurant_name', 'SpiceGarden');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bill - <?= htmlspecialchars($restName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/customer.css">
    <style>
        .bill-card {
            background: white; border-radius: 20px; padding: 25px; margin: 20px 15px;
            box-shadow: var(--shadow);
        }
        .bill-header { text-align: center; margin-bottom: 20px; border-bottom: 1px dashed #ddd; padding-bottom: 20px; }
        .bill-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .bill-table th { text-align: left; font-size: 12px; color: var(--text-muted); padding-bottom: 10px; }
        .bill-table td { padding: 8px 0; font-size: 14px; }
        .qr-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px dashed #ddd; }
        
        @media print {
            body { background: white; padding: 0; }
            .customer-header, .no-print { display: none !important; }
            .bill-card { box-shadow: none; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>

    <header class="customer-header">
        <div class="restaurant-info">
            <a href="index.php?t=<?= $tableId ?>" style="text-decoration:none; color:inherit;">
                <i class="fas fa-chevron-left" style="color:var(--primary); margin-right:8px;"></i> Back to Menu
            </a>
        </div>
        <div class="table-badge">Table <?= htmlspecialchars($tableNumber) ?></div>
    </header>

    <div class="bill-card">
        <div class="bill-header">
            <h2 style="font-weight:800; font-size:24px; color:var(--primary);"><?= htmlspecialchars($restName) ?></h2>
            <p style="font-size:12px; color:var(--text-muted);">Current Running Bill</p>
            <div style="font-size:11px; margin-top:5px;">Table: <?= htmlspecialchars($tableNumber) ?> | Date: <?= date('d M Y, h:i A') ?></div>
        </div>

        <?php if (empty($allItems)): ?>
        <div style="text-align:center; padding:40px 0;">
            <i class="fas fa-file-invoice" style="font-size:48px; color:#f1f3f5; margin-bottom:15px;"></i>
            <p style="color:var(--text-muted)">No active orders for this table.</p>
        </div>
        <?php else: ?>
        <table class="bill-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th style="text-align:center;">Qty</th>
                    <th style="text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allItems as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td style="text-align:center;">x<?= $item['qty'] ?></td>
                    <td style="text-align:right;"><?= getSetting('currency_symbol', '$') ?><?= number_format($item['total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="border-top: 2px solid #f1f3f5; padding-top:15px;">
            <div style="display:flex; justify-content:space-between; font-weight:800; font-size:20px;">
                <span>Total Amount</span>
                <span style="color:var(--primary);"><?= getSetting('currency_symbol', '$') ?><?= number_format($totalBill, 2) ?></span>
            </div>
        </div>

        <div class="no-print" style="margin-top:30px;">
            <button class="checkout-btn" onclick="window.print()">
                <i class="fas fa-print" style="margin-right:8px;"></i> Print My Bill
            </button>
        </div>
        <?php endif; ?>

        <div class="qr-footer">
            <p style="font-size:12px; color:var(--text-muted);">Thank you for dining with us!</p>
        </div>
    </div>

</body>
</html>
