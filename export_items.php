<?php
require_once __DIR__ . '/db.php';

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) && strtoupper((string) $_GET['sort']) === 'DESC' ? 'DESC' : 'ASC';

try {
    $sql = 'SELECT category, item_name, quantity, unit FROM stock_items';
    $conditions = [];
    $params = [];
    if ($query !== '') {
        $conditions[] = 'item_name LIKE :item_name';
        $params['item_name'] = '%' . $query . '%';
    }
    if ($category !== '') {
        $conditions[] = 'category = :category';
        $params['category'] = $category;
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= " ORDER BY category {$sort}, item_name ASC, id ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="stock-list.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Could not open the CSV output stream.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Category', 'Item', 'Quantity', 'Unit'], ',', '"', '');
    foreach ($items as $item) {
        $textFields = [$item['category'], $item['item_name'], $item['unit']];
        foreach ($textFields as &$value) {
            if (preg_match('/^\s*[=+\-@]/u', $value) === 1) {
                $value = "'" . $value;
            }
        }
        unset($value);
        fputcsv($output, [$textFields[0], $textFields[1], (int) $item['quantity'], $textFields[2]], ',', '"', '');
    }
    fclose($output);
} catch (RuntimeException $exception) {
    error_log('Stock List CSV export failed: ' . $exception->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Could not export stock data. Confirm MySQL is running and try again.';
} catch (PDOException $exception) {
    error_log('Stock List CSV query failed: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Could not export stock data. Please try again.';
}
