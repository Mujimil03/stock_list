<?php
require_once __DIR__ . '/db.php';

$item = ['item_name' => '', 'category' => '', 'quantity' => '', 'unit' => ''];
$errors = [];
$pageError = '';
$customCategory = '';

try {
    $categories = get_categories();
} catch (RuntimeException $exception) {
    $categories = [];
    $pageError = $exception->getMessage();
} catch (PDOException $exception) {
    $categories = [];
    error_log('Stock List category load failed: ' . $exception->getMessage());
    $pageError = 'Could not load categories. Please try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$item, $errors] = validate_item($_POST);
    if (($_POST['category'] ?? '') === '__new_category__') {
        $customCategory = trim((string) ($_POST['custom_category'] ?? ''));
    }

    if (!verify_csrf()) {
        $pageError = 'Your form session expired. Please try again.';
    } elseif (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO stock_items (category, item_name, quantity, unit) VALUES (:category, :item_name, :quantity, :unit)');
            $stmt->execute($item);
            set_flash('success', 'Stock item added successfully.');
            header('Location: dashboard.php');
            exit;
        } catch (RuntimeException $exception) {
            $pageError = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Stock List insert failed: ' . $exception->getMessage());
            $pageError = 'Could not save this item. Please try again.';
        }
    }
}

render_header('Add stock item', 'add');
?>
<section class="page-heading"><div><p class="eyebrow">INVENTORY</p><h1>Add stock item</h1><p class="subtitle">Enter the details for a new product.</p></div><a class="button button-secondary" href="dashboard.php">Back to dashboard</a></section>
<?php if ($pageError !== ''): ?><div class="alert error" role="alert"><?= e($pageError) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert error" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
<section class="form-panel">
    <form method="post" action="add_item.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php require __DIR__ . '/item_form_fields.php'; ?>
        <div class="form-actions"><a class="button button-secondary" href="dashboard.php">Cancel</a><button class="button button-primary" type="submit">Save item</button></div>
    </form>
</section>
<?php render_footer(); ?>
