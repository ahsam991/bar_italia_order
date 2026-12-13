<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function create_tables(): void {
    $pdo = db();
    $sqlite = db_driver() === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [
        "CREATE TABLE IF NOT EXISTS users (
            id $id, user_code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL DEFAULT '',
            role VARCHAR(20) NOT NULL DEFAULT 'staff', is_active TINYINT NOT NULL DEFAULT 1,
            created_at DATETIME NULL, last_login_at DATETIME NULL)$engine",
        "CREATE TABLE IF NOT EXISTS categories (
            id $id, name VARCHAR(100) NOT NULL, sort_order INT NOT NULL DEFAULT 0)$engine",
        "CREATE TABLE IF NOT EXISTS menu_items (
            id $id, category_id INT NOT NULL, name VARCHAR(160) NOT NULL,
            variant VARCHAR(120) NOT NULL DEFAULT '', description VARCHAR(255) NOT NULL DEFAULT '',
            price DECIMAL(10,2) NOT NULL DEFAULT 0, is_available TINYINT NOT NULL DEFAULT 1,
            is_popular TINYINT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0)$engine",
        "CREATE TABLE IF NOT EXISTS orders (
            id $id, order_code VARCHAR(30) NOT NULL DEFAULT '', table_no VARCHAR(30) NOT NULL,
            guest_count INT NOT NULL DEFAULT 1, user_id INT NULL, user_code VARCHAR(30) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'new', note VARCHAR(500) NOT NULL DEFAULT '',
            allergy_note VARCHAR(500) NOT NULL DEFAULT '',
            subtotal DECIMAL(10,2) NOT NULL DEFAULT 0, total DECIMAL(10,2) NOT NULL DEFAULT 0,
            created_at DATETIME NULL, updated_at DATETIME NULL, served_at DATETIME NULL, paid_at DATETIME NULL)$engine",
        "CREATE TABLE IF NOT EXISTS order_items (
            id $id, order_id INT NOT NULL, menu_item_id INT NULL, category_name VARCHAR(100) NOT NULL DEFAULT '',
            name VARCHAR(160) NOT NULL, variant VARCHAR(120) NOT NULL DEFAULT '',
            unit_price DECIMAL(10,2) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 1,
            line_total DECIMAL(10,2) NOT NULL DEFAULT 0, note VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NULL)$engine",
        "CREATE TABLE IF NOT EXISTS order_events (
            id $id, order_id INT NOT NULL, user_code VARCHAR(30) NOT NULL DEFAULT '',
            event VARCHAR(60) NOT NULL, detail VARCHAR(500) NOT NULL DEFAULT '', created_at DATETIME NULL)$engine",
    ];
    foreach ($sql as $s) $pdo->exec($s);
    // Helpful indexes (ignore if they already exist)
    foreach ([
        "CREATE INDEX idx_orders_status ON orders(status)",
        "CREATE INDEX idx_orders_created ON orders(created_at)",
        "CREATE INDEX idx_orders_table ON orders(table_no)",
        "CREATE INDEX idx_items_order ON order_items(order_id)",
        "CREATE INDEX idx_menu_cat ON menu_items(category_id)",
    ] as $ix) { try { $pdo->exec($ix); } catch (Throwable $e) {} }
}

function seed_menu(bool $force = false): int {
    $pdo = db();
    $count = (int)$pdo->query("SELECT COUNT(*) c FROM menu_items")->fetch()['c'];
    if ($count > 0 && !$force) return $count;
    if ($force) { $pdo->exec("DELETE FROM menu_items"); $pdo->exec("DELETE FROM categories"); }
    $menu = require __DIR__ . '/menu_data.php';
    $catSt = $pdo->prepare("INSERT INTO categories (name, sort_order) VALUES (?,?)");
    $itemSt = $pdo->prepare("INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES (?,?,?,?,?,1,?,?)");
    $ci = 0; $total = 0;
    foreach ($menu as $cat => $items) {
        $ci++;
        $catSt->execute([$cat, $ci]);
        $catId = (int)$pdo->lastInsertId();
        $si = 0;
        foreach ($items as $it) {
            $si++;
            [$name, $variant, $price, $desc, $pop] = $it;
            $itemSt->execute([$catId, $name, $variant, $desc, $price, $pop, $si]);
            $total++;
        }
    }
    return $total;
}

function seed_users(): void {
    $pdo = db();
    $st = $pdo->prepare("INSERT INTO users (user_code,name,role,is_active,created_at) VALUES (?,?,?,1,?)");
    $exists = $pdo->prepare("SELECT id FROM users WHERE user_code=?");
    foreach ([['ADMIN','Admin','admin'],['MD-001','Md','staff']] as [$code,$name,$role]) {
        $exists->execute([$code]);
        if (!$exists->fetch()) $st->execute([$code,$name,$role,now_sql()]);
    }
}

function run_install(bool $forceMenu = false): array {
    create_tables();
    $items = seed_menu($forceMenu);
    seed_users();
    return ['menu_items' => $items];
}
