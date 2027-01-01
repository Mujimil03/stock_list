<?php
require_once __DIR__ . '/db.php';

$query = trim((string) ($_GET['q'] ?? ''));
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$sort = strtoupper((string) ($_GET['sort'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
$exportQuery = http_build_query(['q' => $query, 'category' => $selectedCategory, 'sort' => $sort]);
$items = [];
$categories = [];
$pageError = '';

try {
    $pdo = db();
    $categories = get_categories();
    $sql = 'SELECT id, category, item_name, quantity, unit, created_at FROM stock_items';
    $conditions = [];
    $params = [];
    if ($query !== '') {
        $conditions[] = 'item_name LIKE :item_name';
        $params['item_name'] = '%' . $query . '%';
    }
    if ($selectedCategory !== '') {
        $conditions[] = 'category = :category';
        $params['category'] = $selectedCategory;
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= " ORDER BY category {$sort}, item_name ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
} catch (RuntimeException $exception) {
    $pageError = $exception->getMessage();
} catch (PDOException $exception) {
    error_log('Stock List dashboard query failed: ' . $exception->getMessage());
    $pageError = 'Could not load stock data. Confirm the database table has been created and try again.';
}

render_header('Dashboard', 'dashboard');
?>
<section class="page-heading">
    <div><p class="eyebrow">OVERVIEW</p><h1>Stock list</h1><p class="subtitle">Manage products, quantities and units.</p></div>
    <a class="button button-primary" href="add_item.php"><span class="button-plus">＋</span> Add stock item</a>
</section>
<?php render_flash(); ?>
<?php if ($pageError !== ''): ?><div class="alert error" role="alert"><?= e($pageError) ?></div><?php endif; ?>
<section class="panel stock-panel">
    <div class="panel-heading">
        <div><h2>Stock items</h2><p class="panel-subtitle">Changes are saved to your inventory database.</p></div>
        <div class="stock-filters">
            <label class="sr-only" for="search">Search item name</label>
            <div class="search-wrap"><span class="search-icon">⌕</span><input id="search" type="search" value="<?= e($query) ?>" placeholder="Search item name"></div>
            <label class="sr-only" for="category-filter">Filter by category</label>
            <select id="category-filter">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?><option value="<?= e($category) ?>" <?= $selectedCategory === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?>
            </select>
            <label class="sr-only" for="category-sort">Sort by category</label>
            <select id="category-sort" aria-label="Sort by category"><option value="ASC" <?= $sort === 'ASC' ? 'selected' : '' ?>>Category A–Z</option><option value="DESC" <?= $sort === 'DESC' ? 'selected' : '' ?>>Category Z–A</option></select>
            <a id="download-stock" class="button button-secondary table-tool-button" href="export_items.php?<?= e($exportQuery) ?>">Download CSV</a>
            <button id="share-stock" class="button button-secondary table-tool-button" type="button">Share</button>
        </div>
    </div>
    <p id="share-status" class="share-status" role="status" aria-live="polite"></p>
    <div class="table-wrap">
        <table class="stock-table" data-csrf="<?= e(csrf_token()) ?>">
            <thead><tr><th scope="col">Category</th><th scope="col">Item</th><th scope="col">Quantity</th><th scope="col">Unit</th></tr></thead>
            <tbody id="stock-rows">
                <?php if (!$items): ?>
                    <tr><td class="empty-state" colspan="4">No stock items found. Add an item to get started.</td></tr>
                <?php else: ?>
                    <?php $lastCategory = null; foreach ($items as $item): ?>
                        <?php $newCategory = $lastCategory !== $item['category']; ?>
                        <tr class="<?= (int) $item['quantity'] === 0 ? 'zero-quantity' : '' ?><?= $newCategory && $lastCategory !== null ? ' category-start' : '' ?>" data-id="<?= (int) $item['id'] ?>">
                            <td><?= e($item['category']) ?></td>
                            <td><div class="item-cell"><strong><?= e($item['item_name']) ?></strong><div class="row-actions"><a class="action-link" href="edit_item.php?id=<?= (int) $item['id'] ?>">Edit</a><form method="post" action="delete_item.php" class="inline-form" data-confirm="Delete <?= e($item['item_name']) ?>? This action cannot be undone."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="action-link action-delete" type="submit">Delete</button></form></div></div></td>
                            <td class="center-cell"><?= (int) $item['quantity'] ?></td>
                            <td class="center-cell"><?= e($item['unit']) ?></td>
                        </tr>
                        <?php $lastCategory = $item['category']; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer"><span id="item-count"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> shown</span><span class="low-legend"><span class="legend-dot"></span>Zero quantity is highlighted</span></div>
</section>
<?php render_footer(); ?>
