<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$restaurantId = getRestaurantId();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? '');
    $icon   = trim($_POST['icon'] ?? 'fa-utensils');
    if (empty($name)) { $message = 'error:Name is required.'; }
    elseif ($action === 'add') {
        $db->prepare("INSERT INTO categories (name, icon, restaurant_id) VALUES (?,?,?)")->execute([$name, $icon, $restaurantId]);
        $message = 'Category added!';
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE categories SET name=?,icon=? WHERE id=? AND restaurant_id=?")->execute([$name, $icon, (int)$_POST['cat_id'], $restaurantId]);
        $message = 'Category updated!';
    }
}
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM categories WHERE id=? AND restaurant_id=?")->execute([(int)$_GET['delete'], $restaurantId]);
    $message = 'Category deleted.';
}

$cats = $db->prepare("SELECT c.*, COUNT(m.id) as item_count FROM categories c LEFT JOIN menu_items m ON c.id=m.category_id WHERE c.restaurant_id=? GROUP BY c.id ORDER BY c.sort_order");
$cats->execute([$restaurantId]);
$cats = $cats->fetchAll();

$pageTitle = 'Categories';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-title"><i class="fas fa-tags text-primary"></i> Categories</div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('catModal')"><i class="fas fa-plus"></i> Add Category</button>
    </div>
    <div class="admin-page">
        <?php if ($message && !str_starts_with($message,'error:')): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $message ?></div><?php endif; ?>
        <?php if (str_starts_with($message,'error:')): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= substr($message,6) ?></div><?php endif; ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>Icon</th><th>Name</th><th>Items</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($cats as $c): ?>
                <tr>
                    <td><i class="fas <?= htmlspecialchars($c['icon']) ?>" style="font-size:18px;color:var(--primary);"></i></td>
                    <td class="fw-700"><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= $c['item_count'] ?> items</td>
                    <td><span class="tag <?= $c['is_active'] ? 'tag-green' : 'tag-red' ?>"><?= $c['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-outline btn-sm" onclick='editCat(<?= json_encode($c) ?>)'><i class="fas fa-edit"></i></button>
                            <?php if ($c['item_count'] == 0 && $c['id'] != 1): ?>
                            <a href="?delete=<?= $c['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="catModal">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header">
            <h3 id="catModalTitle">Add Category</h3>
            <button class="modal-close" onclick="closeModal('catModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" id="catAction" value="add">
            <input type="hidden" name="cat_id" id="catId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Category Name *</label>
                    <input type="text" name="name" id="catName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Font Awesome Icon Class</label>
                    <input type="text" name="icon" id="catIcon" class="form-control" placeholder="e.g. fa-coffee, fa-pizza-slice">
                    <div style="font-size:11px;color:var(--text-light);margin-top:4px;">Visit fontawesome.com/icons for icon names</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('catModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));
function editCat(c) {
    document.getElementById('catModalTitle').textContent = 'Edit Category';
    document.getElementById('catAction').value = 'edit';
    document.getElementById('catId').value   = c.id;
    document.getElementById('catName').value = c.name;
    document.getElementById('catIcon').value = c.icon;
    openModal('catModal');
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
