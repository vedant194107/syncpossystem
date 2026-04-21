<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$restaurantId = getRestaurantId();

$ordersStmt = $db->prepare("
    SELECT o.*,
           rt.table_number,
           c.name  as customer_name,
           c.phone as customer_phone,
           c.address as customer_address,
           r.name  as rider_name
    FROM orders o
    LEFT JOIN restaurant_tables rt ON o.table_id  = rt.id
    LEFT JOIN customers c          ON o.customer_id = c.id
    LEFT JOIN riders r             ON o.rider_id   = r.id
    WHERE o.restaurant_id = ? AND o.status NOT IN ('settled','cancelled')
    ORDER BY o.created_at ASC
");
$ordersStmt->execute([$restaurantId]);
$orders = $ordersStmt->fetchAll();

$ridersStmt = $db->prepare("SELECT * FROM riders WHERE restaurant_id = ? AND is_active = 1");
$ridersStmt->execute([$restaurantId]);
$riders = $ridersStmt->fetchAll();

$cards = [];
foreach ($orders as $order) {
    $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$order['id']]);
    $orderItems = $itemsStmt->fetchAll();

    $statusInfo = getStatusBadge($order['status']);

    // Build action buttons
    $nextActions = [
        'received'   => ['status'=>'preparing',  'label'=>'Mark Preparing',  'class'=>'btn-orange', 'icon'=>'fa-fire'],
        'preparing'  => ['status'=>'ready',       'label'=>'Food Ready',       'class'=>'btn-blue',   'icon'=>'fa-check-circle'],
        'ready'      => [
            'status' => $order['order_type'] === 'delivery' ? 'dispatched' : 'settled',
            'label'  => $order['order_type'] === 'delivery' ? 'Mark Dispatched' : 'Settle',
            'class'  => $order['order_type'] === 'delivery' ? 'btn-blue' : 'btn-primary',
            'icon'   => $order['order_type'] === 'delivery' ? 'fa-motorcycle' : 'fa-check'
        ],
        'dispatched' => ['status'=>'settled', 'label'=>'Settle Order', 'class'=>'btn-primary', 'icon'=>'fa-check'],
    ];

    $actionBtn = '';
    if (isset($nextActions[$order['status']])) {
        $act = $nextActions[$order['status']];
        $actionBtn = "<button class=\"btn {$act['class']} btn-sm\" onclick=\"updateStatus({$order['id']}, '{$act['status']}', this)\"><i class=\"fas {$act['icon']}\"></i> {$act['label']}</button>";
    }

    $riderDropdown = '';
    if ($order['order_type'] === 'delivery') {
        $opts = "<option value=''>-- Assign Rider --</option>";
        foreach ($riders as $rider) {
            $sel = $order['rider_id'] == $rider['id'] ? 'selected' : '';
            $opts .= "<option value='{$rider['id']}' {$sel}>" . htmlspecialchars($rider['name']) . "</option>";
        }
        $riderDropdown = "<select class='rider-select' onchange='assignRider({$order['id']}, this.value)'>{$opts}</select>";
    }

    $itemsHtml = '';
    foreach ($orderItems as $oi) {
        $itemsHtml .= "<div class='order-item-line'><span>{$oi['quantity']}× " . htmlspecialchars($oi['item_name']) . "</span><span>" . formatCurrency($oi['total_price']) . "</span></div>";
    }

    $customerHtml = '';
    if ($order['customer_name']) {
        $customerHtml .= "<div style='font-size:12px; color:var(--text-mid); margin-bottom:8px;'><i class='fas fa-user' style='color:var(--primary);'></i> " . htmlspecialchars($order['customer_name']);
        if ($order['customer_phone']) {
            $customerHtml .= " · <a href='tel:" . htmlspecialchars($order['customer_phone']) . "' style='color:var(--primary);'>" . htmlspecialchars($order['customer_phone']) . "</a>";
        }
        $customerHtml .= "</div>";
        if ($order['customer_address']) {
            $customerHtml .= "<div style='font-size:11px; color:var(--text-light); margin-bottom:8px;'><i class='fas fa-map-marker-alt'></i> " . htmlspecialchars($order['customer_address']) . "</div>";
        }
    }

    $tableTag = $order['table_number']
        ? "<span class='tag tag-green'><i class='fas fa-chair'></i> " . htmlspecialchars($order['table_number']) . "</span>"
        : '';

    $cards[] = [
        'id'         => $order['id'],
        'status'     => $order['status'],
        'html'       => "
<div class='order-card status-{$order['status']}' data-status='{$order['status']}' id='card-{$order['id']}'>
  <div class='order-card-header'>
    <div><div class='order-number'>" . htmlspecialchars($order['order_number']) . "</div></div>
    <span class='status-badge {$statusInfo['class']}'><i class='fas {$statusInfo['icon']}'></i> {$statusInfo['label']}</span>
    <div class='order-time'><i class='fas fa-clock'></i> " . timeAgo($order['created_at']) . "</div>
  </div>
  <div class='order-card-body'>
    <div class='order-meta'>" . getOrderTypeLabel($order['order_type']) . " {$tableTag}</div>
    {$customerHtml}
    <div class='order-items-list'>{$itemsHtml}</div>
    <div class='order-total-line'><span>Total</span><span>" . formatCurrency($order['total_amount']) . "</span></div>
    {$riderDropdown}
  </div>
  <div class='order-card-footer'>
    {$actionBtn}
    <button class='btn btn-outline btn-sm' onclick='openSettleModal({$order['id']}, \"" . addslashes($order['order_number']) . "\", {$order['total_amount']})'><i class='fas fa-dollar-sign'></i> Settle</button>
    <button class='btn btn-red btn-sm' onclick='cancelOrder({$order['id']})'><i class='fas fa-times'></i></button>
  </div>
</div>"
    ];
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'count'   => count($cards),
    'cards'   => $cards
]);
