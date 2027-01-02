<?php
// XAMPP defaults: MySQL on localhost, username root, blank password.
$host = '127.0.0.1';
$dbname = 'food_preorder';
$dbUser = 'root';
$dbPass = '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // Create the database on first run, then connect to it.
    $server = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, $options);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $dbUser, $dbPass, $options);

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (
        item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(150) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(80) NOT NULL DEFAULT 'Other',
        stock INT UNSIGNED NOT NULL DEFAULT 0,
        available TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        pickup_time DATETIME NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        status ENUM('pending','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
        CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ) ENGINE=InnoDB");

    // Add payment method support to existing installations.
    $orderColumns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('payment_method', $orderColumns, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(60) NOT NULL DEFAULT 'Pay at counter' AFTER total");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        item_id INT UNSIGNED NULL,
        item_name VARCHAR(150) NOT NULL,
        quantity INT UNSIGNED NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
        CONSTRAINT fk_order_items_menu FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    // Upgrade an older version of the project database without deleting its data.
    $orderItemColumns = $pdo->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('item_name', $orderItemColumns, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN item_name VARCHAR(150) NOT NULL DEFAULT '' AFTER item_id");
        $pdo->exec("UPDATE order_items oi JOIN menu_items mi ON mi.item_id=oi.item_id SET oi.item_name=mi.item_name");
    }
    if (!in_array('unit_price', $orderItemColumns, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN unit_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER quantity");
        $pdo->exec("UPDATE order_items SET unit_price=CASE WHEN quantity>0 THEN subtotal/quantity ELSE 0 END");
    }
    if (!in_array('order_item_id', $orderItemColumns, true)) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN order_item_id INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE FIRST");
    }

    // Upgrade older menu tables so the menu pages can read every required field.
    $menuColumns = $pdo->query("SHOW COLUMNS FROM menu_items")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('category', $menuColumns, true)) {
        $pdo->exec("ALTER TABLE menu_items ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'Other'");
    }
    if (!in_array('stock', $menuColumns, true)) {
        $pdo->exec("ALTER TABLE menu_items ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 20");
    }
    if (!in_array('available', $menuColumns, true)) {
        $pdo->exec("ALTER TABLE menu_items ADD COLUMN available TINYINT(1) NOT NULL DEFAULT 1");
    }

    // Insert starter food and drink items when the database has no menu records.
    if ((int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn() === 0) {
        $seed = $pdo->prepare('INSERT INTO menu_items (item_name, price, category, stock, available) VALUES (?, ?, ?, ?, 1)');
        foreach ([
            ['Iced Lemon Tea',3.00,'Drinks',30], ['Mineral Water',1.50,'Drinks',40],
            ['Chicken Rice',8.50,'Rice',25], ['Fried Rice',7.00,'Rice',20],
            ['Chicken Burger',9.50,'Western',18], ['Spaghetti Bolognese',12.00,'Western',15]
        ] as $item) $seed->execute($item);
    }

    // First-run administrator account. Change this password after logging in.
    $adminEmail = 'admin@foodpreorder.local';
    $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $check->execute([$adminEmail]);
    if (!$check->fetch()) {
        $insert = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'admin')");
        $insert->execute(['Administrator', $adminEmail, password_hash('Admin123!', PASSWORD_DEFAULT)]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database setup/connection failed. Start Apache and MySQL in XAMPP and check config/db.php. Details: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function menu_image_url(string $itemName): string {
    $images = [
        'iced lemon tea' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=900&q=85',
        'mineral water' => 'https://images.unsplash.com/photo-1534616042650-80f5c9b61f09?auto=format&fit=crop&w=900&q=85',
        'chicken rice' => 'https://images.deliveryhero.io/image/fd-my/LH/i3gq-listing.jpg?height=900&width=900',
        'fried rice' => 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?auto=format&fit=crop&w=900&q=85',
        'spaghetti bolognese' => 'https://images.unsplash.com/photo-1551892374-ecf8754cf8b0?auto=format&fit=crop&w=900&q=85',
        'chicken burger' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=85',
    ];
    return $images[strtolower(trim($itemName))] ?? 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=900&q=85';
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token'] ?? '') . '">'; }
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(419); exit('Your form session expired. Please go back and try again.');
    }
}
