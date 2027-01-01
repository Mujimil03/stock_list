<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}
if (!verify_csrf()) {
    set_flash('error', 'Your form session expired. The item was not deleted.');
    header('Location: dashboard.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'A valid stock item was not specified.');
    header('Location: dashboard.php');
    exit;
}

try {
    $stmt = db()->prepare('DELETE FROM stock_items WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $deleted = $stmt->rowCount() > 0;
    set_flash($deleted ? 'success' : 'error', $deleted ? 'Stock item deleted.' : 'Stock item not found.');
} catch (RuntimeException $exception) {
    set_flash('error', $exception->getMessage());
} catch (PDOException $exception) {
    error_log('Stock List delete failed: ' . $exception->getMessage());
    set_flash('error', 'Could not delete the stock item. Please try again.');
}

header('Location: dashboard.php');
exit;
