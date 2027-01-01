<?php
require_once __DIR__ . '/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
}
if (!$id || $id < 1) {
    set_flash('error', 'A valid stock item was not specified.');
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$pageError = '';
$customCategory = '';
try {
    $pdo = db();
    $find = $pdo->prepare('SELECT id, category, item_name, quantity, unit FROM stock_items WHERE id = :id');
    $find->execute(['id' => $id]);
    $item = $find->fetch();
    if (!$item) {
        set_flash('error', 'Stock item not found.');
        header('Location: dashboard.php');
        exit;
    }
    $categories = get_categories();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$submitted, $errors] = validate_item($_POST);
        if (($_POST['category'] ?? '') === '__new_category__') {
            $customCategory = trim((string) ($_POST['custom_category'] ?? ''));
        }
        if (!verify_csrf()) {
            $pageError = 'Your form session expired. Please try again.';
        } elseif (!$errors) {
            $update = $pdo->prepare('UPDATE stock_items SET category = :category, item_name = :item_name, quantity = :quantity, unit = :unit WHERE id = :id');
            $submitted['id'] = $id;
            $update->execute($submitted);
            set_flash('success', 'Stock item updated successfully.');
            header('Location: dashboard.php');
            exit;
        }
        $item = array_merge($item, $submitted);
    }
} catch (RuntimeException $exception) {
    $pageError = $exception->getMessage();
    $item = $item ?? ['category' => '', 'item_name' => '', 'quantity' => '', 'unit' => ''];
    $categories = $categories ?? [];
} catch (PDOException $exception) {
    error_log('Stock List update/load failed: ' . $exception->getMessage());
    $pageError = 'Could not load or update this item. Please try again.';
    $item = $item ?? ['category' => '', 'item_name' => '', 'quantity' => '', 'unit' => ''];
    $categories = $categories ?? [];
}

render_header('Edit stock item', 'add');
?>
<section class="page-heading"><div><p class="eyebrow">INVENTORY</p><h1>Edit stock item</h1><p class="subtitle">Update the category, item, quantity or unit.</p></div><a class="button button-secondary" href="dashboard.php">Back to dashboard</a></section>
<?php if ($pageError !== ''): ?><div class="alert error" role="alert"><?= e($pageError) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert error" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
<section class="form-panel">
    <form method="post" action="edit_item.php?id=<?= (int) $id ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php require __DIR__ . '/item_form_fields.php'; ?>
        <div class="form-actions"><a class="button button-secondary" href="dashboard.php">Cancel</a><button class="button button-primary" type="submit">Save changes</button></div>
    </form>
</section>
<?php render_footer(); ?>
