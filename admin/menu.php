<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

$message = '';
$error   = '';

$restaurantId = getRestaurantId();

// Handle POST (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name    = trim($_POST['name'] ?? '');
    $catId   = (int)($_POST['category_id'] ?? 0);
    $price   = (float)($_POST['price'] ?? 0);
    $desc    = trim($_POST['description'] ?? '');
    $isVeg   = isset($_POST['is_veg']) ? 1 : 0;
    $isAvail = isset($_POST['is_available']) ? 1 : 0;

    if (empty($name) || $catId === 0 || $price <= 0) {
        $error = 'Name, category, and a valid price are required.';
    } else {
        // Handle image upload
        $imageName = $_POST['current_image'] ?? '';
        if (!empty($_FILES['image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $imageName = uniqid('item_') . '.' . $ext;
                $uploadDir = __DIR__ . '/../assets/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                    $imageName = $_POST['current_image'] ?? '';
                }
            }
        }

        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO menu_items (category_id, name, description, price, image, is_veg, is_available, restaurant_id) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$catId,$name,$desc,$price,$imageName,$isVeg,$isAvail,$restaurantId]);
            $message = 'Menu item added successfully!';
        } elseif ($action === 'edit') {
            $id = (int)$_POST['item_id'];
            $stmt = $db->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,image=?,is_veg=?,is_available=? WHERE id=? AND restaurant_id=?");
            $stmt->execute([$catId,$name,$desc,$price,$imageName,$isVeg,$isAvail,$id,$restaurantId]);
            $message = 'Menu item updated!';
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM menu_items WHERE id=? AND restaurant_id=?")->execute([(int)$_GET['delete'], $restaurantId]);
    $message = 'Item deleted.';
}

// Toggle availability
if (isset($_GET['toggle'])) {
    $item = $db->prepare("SELECT is_available FROM menu_items WHERE id=? AND restaurant_id=?");
    $item->execute([(int)$_GET['toggle'], $restaurantId]);
    $curr = $item->fetchColumn();
    $db->prepare("UPDATE menu_items SET is_available=? WHERE id=? AND restaurant_id=?")->execute([$curr ? 0 : 1, (int)$_GET['toggle'], $restaurantId]);
    header('Location: menu.php'); exit;
}

$categories = $db->prepare("SELECT * FROM categories WHERE is_active=1 AND restaurant_id=? ORDER BY name");
$categories->execute([$restaurantId]);
$categories = $categories->fetchAll();

$items = $db->prepare("
    SELECT m.*, c.name as cat_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.id
    WHERE m.restaurant_id=?
    ORDER BY c.name, m.name
");
$items->execute([$restaurantId]);
$items = $items->fetchAll();

// Get item for editing
$editItem = null;
if (isset($_GET['edit'])) {
    $e = $db->prepare("SELECT * FROM menu_items WHERE id=?");
    $e->execute([(int)$_GET['edit']]);
    $editItem = $e->fetch();
}

$pageTitle = 'Menu Management';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="fas fa-book-open text-primary"></i> Menu Management</div>
            <div class="topbar-subtitle"><?= count($items) ?> items · <?= count($categories) ?> categories</div>
        </div>
        <div class="topbar-spacer"></div>
        <button class="btn btn-primary" onclick="openModal('itemModal')">
            <i class="fas fa-plus"></i> Add Item
        </button>
    </div>
    <div class="admin-page">
        <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $message ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= $error ?></div><?php endif; ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Type</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <?php if ($item['image'] && file_exists(__DIR__ . '/../assets/uploads/' . $item['image'])): ?>
                        <img src="<?= BASE_URL ?>/assets/uploads/<?= htmlspecialchars($item['image']) ?>" style="width:45px;height:45px;object-fit:cover;border-radius:8px;">
                        <?php else: ?>
                        <div style="width:45px;height:45px;border-radius:8px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;font-size:20px;">
                            <?= $item['is_veg'] ? '🥬' : '🍖' ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($item['name']) ?></div>
                        <?php if ($item['description']): ?><div style="font-size:11px;color:var(--text-light);"><?= htmlspecialchars(substr($item['description'],0,50)) ?>...</div><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($item['cat_name']) ?></td>
                    <td class="fw-700 text-primary"><?= formatCurrency($item['price']) ?></td>
                    <td><span class="veg-dot <?= $item['is_veg'] ? 'veg' : 'non-veg' ?>"></span></td>
                    <td>
                        <span class="tag <?= $item['is_available'] ? 'tag-green' : 'tag-red' ?>">
                            <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="?edit=<?= $item['id'] ?>" class="btn btn-outline btn-sm" onclick="editItem(<?= htmlspecialchars(json_encode($item)) ?>); return false;"><i class="fas fa-edit"></i></a>
                            <a href="?toggle=<?= $item['id'] ?>" class="btn btn-sm <?= $item['is_available'] ? 'btn-orange' : 'btn-blue' ?>"><i class="fas <?= $item['is_available'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i></a>
                            <a href="?delete=<?= $item['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this item?')"><i class="fas fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="itemModal">
    <div class="modal-box" style="max-width:560px;">
        <div class="modal-header">
            <h3 id="itemModalTitle">Add Menu Item</h3>
            <button class="modal-close" onclick="closeModal('itemModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="item_id" id="formItemId">
            <input type="hidden" name="current_image" id="formCurrentImage">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Item Name *</label>
                        <input type="text" name="name" id="fName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category_id" id="fCat" class="form-control form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $c): ?>
                            <?php if ($c['id'] == 1) continue; ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Price (₹) *</label>
                        <input type="number" name="price" id="fPrice" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="is_veg" id="fVeg" class="form-control form-select">
                            <option value="1">🥬 Vegetarian</option>
                            <option value="0">🍖 Non-Vegetarian</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="fDesc" class="form-control" rows="2" style="height:60px;resize:none;"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Item Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImg(this)">
                    <img id="imgPreview" class="img-preview mt-8">
                </div>
                <div class="form-group" style="display:flex; gap:16px; align-items:center;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" name="is_available" id="fAvail" checked> Available on Menu
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('itemModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Item</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('open'); }));

function editItem(item) {
    document.getElementById('itemModalTitle').textContent = 'Edit Menu Item';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formItemId').value = item.id;
    document.getElementById('formCurrentImage').value = item.image || '';
    document.getElementById('fName').value  = item.name;
    document.getElementById('fCat').value   = item.category_id;
    document.getElementById('fPrice').value = item.price;
    document.getElementById('fVeg').value   = item.is_veg;
    document.getElementById('fDesc').value  = item.description || '';
    document.getElementById('fAvail').checked= item.is_available == 1;
    if (item.image) {
        document.getElementById('imgPreview').src = '<?= BASE_URL ?>/assets/uploads/' + item.image;
        document.getElementById('imgPreview').style.display = 'block';
    }
    openModal('itemModal');
}

function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('imgPreview').src = e.target.result;
            document.getElementById('imgPreview').style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Open modal if edit param in URL
<?php if ($editItem): ?>
window.onload = () => editItem(<?= json_encode($editItem) ?>);
<?php endif; ?>
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
