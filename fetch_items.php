<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));
    $sort = strtoupper((string) ($_GET['sort'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

    $sql = 'SELECT id, category, item_name, quantity, unit FROM stock_items';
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
    echo json_encode(['items' => $stmt->fetchAll()], JSON_THROW_ON_ERROR);
} catch (RuntimeException $exception) {
    http_response_code(503);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (PDOException $exception) {
    error_log('Stock List fetch failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load stock items. Please try again.']);
} catch (JsonException $exception) {
    error_log('Stock List JSON encoding failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not format the stock list response.']);
}
