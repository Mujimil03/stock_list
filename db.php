<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'stock_list_db';
    $user = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS') ?: '';
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        error_log('Stock List database connection failed: ' . $exception->getMessage());
        throw new RuntimeException(
            'Could not connect to MySQL. Check that MySQL is running and database stock_list_db exists.',
            0,
            $exception
        );
    }

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function validate_item(array $input): array
{
    $category = trim((string) ($input['category'] ?? ''));
    if ($category === '__new_category__') {
        $category = trim((string) ($input['custom_category'] ?? ''));
    }

    $item = [
        'item_name' => trim((string) ($input['item_name'] ?? '')),
        'category' => $category,
        'quantity' => trim((string) ($input['quantity'] ?? '')),
        'unit' => trim((string) ($input['unit'] ?? '')),
    ];
    $errors = [];

    foreach (['item_name' => 'Item name', 'category' => 'Category', 'unit' => 'Unit'] as $field => $label) {
        if ($item[$field] === '') {
            $errors[$field] = "{$label} is required.";
        } elseif (strlen($item[$field]) > 120) {
            $errors[$field] = "{$label} must be 120 characters or fewer.";
        }
    }

    $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
    if ($quantity === false || $quantity < 0 || $quantity > 4294967295) {
        $errors['quantity'] = 'Quantity must be a whole number from 0 to 4,294,967,295.';
    }

    return [$item, $errors];
}

function get_categories(): array
{
    return db()->query('SELECT DISTINCT category FROM stock_items ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);
}

function render_header(string $title, string $active = ''): void
{
    $safeTitle = e($title);
    $activeDashboard = $active === 'dashboard' ? ' active' : '';
    $activeAdd = $active === 'add' ? ' active' : '';
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$safeTitle} | Stockwise</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark">S</span><span>Stockwise</span></a>
        <div class="side-label">WORKSPACE</div>
        <nav class="side-nav" aria-label="Main navigation">
            <a class="nav-link{$activeDashboard}" href="dashboard.php"><span class="nav-icon">▦</span>Dashboard</a>
            <a class="nav-link{$activeAdd}" href="add_item.php"><span class="nav-icon">＋</span>Add stock</a>
        </nav>
        <div class="sidebar-note"><span class="status-dot"></span>Inventory is up to date</div>
        <div class="sidebar-footer">Simple inventory<br>management</div>
    </aside>
    <main class="main-content">
        <header class="topbar"><div class="mobile-brand"><span class="brand-mark">S</span> Stockwise</div><div class="topbar-right"><span class="avatar">WM</span><span>Warehouse manager</span></div></header>
        <div class="page-content">
HTML;
}

function render_footer(): void
{
    echo '</div></main></div></body></html>';
}

function render_flash(): void
{
    $flash = take_flash();
    if ($flash !== null) {
        $type = $flash['type'] === 'success' ? 'success' : 'error';
        echo '<div class="alert ' . $type . '" role="status">' . e($flash['message']) . '</div>';
    }
}
