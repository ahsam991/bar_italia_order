<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : $_POST;
}
function clean_table($v): string { return mb_substr(trim((string)$v), 0, 30); }

function action_login(): void {
    start_session();
    csrf_check();
    // Simple throttle
    $now = time();
    $_SESSION['login_tries'] = array_values(array_filter($_SESSION['login_tries'] ?? [], fn($t) => $t > $now - 600));
    if (count($_SESSION['login_tries']) >= 15) json_out(['ok'=>false,'error'=>'Too many tries. Wait 10 minutes.'], 429);
    $_SESSION['login_tries'][] = $now;

    $code = strtoupper(trim((string)($_POST['user_code'] ?? '')));
    $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100);
    $pin  = (string)($_POST['pin'] ?? '');
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-_]{1,19}$/', $code)) {
        json_out(['ok'=>false,'error'=>'Enter a User ID like MD-001 (letters, numbers, dash).'], 422);
    }
    $st = db()->prepare("SELECT * FROM users WHERE user_code=?");
    $st->execute([$code]);
    $user = $st->fetch();

    if (!$user) {
        if ($code === 'ADMIN') json_out(['ok'=>false,'error'=>'Admin account missing. Run install.php first.'], 422);
        // First time with this User ID: create the staff account automatically.
        db()->prepare("INSERT INTO users (user_code,name,role,is_active,created_at) VALUES (?,?, 'staff',1,?)")
            ->execute([$code, $name !== '' ? $name : $code, now_sql()]);
        $st->execute([$code]); $user = $st->fetch();
    }
    if (!(int)$user['is_active']) json_out(['ok'=>false,'error'=>'This User ID is switched off. Ask Admin.'], 403);
    if ($user['role'] === 'admin') {
        $adminPin = env('ADMIN_PIN', '');
        if ($adminPin === '' || !hash_equals($adminPin, $pin)) {
            json_out(['ok'=>false,'error'=>'Admin PIN is wrong. Check ADMIN_PIN in your .env file.'], 403);
        }
    }
    if ($name !== '' && $user['role'] !== 'admin' && $user['name'] === $user['user_code']) {
        db()->prepare("UPDATE users SET name=? WHERE id=?")->execute([$name, $user['id']]);
        $user['name'] = $name;
    }
    db()->prepare("UPDATE users SET last_login_at=? WHERE id=?")->execute([now_sql(), $user['id']]);
    session_regenerate_id(true);
    $_SESSION['user'] = ['id'=>(int)$user['id'],'user_code'=>$user['user_code'],'name'=>$user['name'],'role'=>$user['role']];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    json_out(['ok'=>true,'user'=>$_SESSION['user']]);
}

function validate_cart_items(array $items): array {
    if (!$items) json_out(['ok'=>false,'error'=>'Add at least one item.'], 422);
    if (count($items) > 100) json_out(['ok'=>false,'error'=>'Too many lines in one order.'], 422);
    $ids = [];
    foreach ($items as $it) $ids[] = (int)($it['id'] ?? 0);
    $ids = array_values(array_unique(array_filter($ids)));
    if (!$ids) json_out(['ok'=>false,'error'=>'No valid items.'], 422);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON c.id=m.category_id WHERE m.id IN ($in) AND m.is_available=1");
    $st->execute($ids);
    $byId = [];
    foreach ($st->fetchAll() as $row) $byId[(int)$row['id']] = $row;
    $lines = [];
    foreach ($items as $it) {
        $id = (int)($it['id'] ?? 0);
        $qty = max(1, min(99, (int)($it['qty'] ?? 1)));
        if (!isset($byId[$id])) json_out(['ok'=>false,'error'=>'One item is no longer available. Refresh the menu.'], 422);
        $m = $byId[$id];
        $lines[] = [
            'menu_item_id'=>$id,'category_name'=>$m['category_name'],'name'=>$m['name'],'variant'=>$m['variant'],
            'unit_price'=>(float)$m['price'],'qty'=>$qty,
            'line_total'=>round((float)$m['price'] * $qty, 2),
            'note'=>mb_substr(trim((string)($it['note'] ?? '')), 0, 255),
        ];
    }
    return $lines;
}
function insert_lines(int $orderId, array $lines): void {
    $st = db()->prepare("INSERT INTO order_items (order_id,menu_item_id,category_name,name,variant,unit_price,qty,line_total,note,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
    foreach ($lines as $l) {
        $st->execute([$orderId,$l['menu_item_id'],$l['category_name'],$l['name'],$l['variant'],$l['unit_price'],$l['qty'],$l['line_total'],$l['note'],now_sql()]);
    }
}
function lines_summary(array $lines): string {
    $parts = [];
    foreach ($lines as $l) $parts[] = $l['qty'] . '× ' . $l['name'] . ($l['variant'] ? ' (' . $l['variant'] . ')' : '');
    return implode(', ', $parts);
}

function action_place_order(): void {
    $user = require_login(); csrf_check();
    $d = read_json_body();
    $table = clean_table($d['table_no'] ?? '');
    $guests = max(1, min(50, (int)($d['guest_count'] ?? 1)));
    $note = mb_substr(trim((string)($d['note'] ?? '')), 0, 500);
    $allergy = mb_substr(trim((string)($d['allergy_note'] ?? '')), 0, 500);
    $addTo = (int)($d['add_to'] ?? 0);
    $lines = validate_cart_items(is_array($d['items'] ?? null) ? $d['items'] : []);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($addTo > 0) {
            $st = $pdo->prepare("SELECT * FROM orders WHERE id=?");
            $st->execute([$addTo]); $order = $st->fetch();
            if (!$order) { $pdo->rollBack(); json_out(['ok'=>false,'error'=>'That order was not found.'], 404); }
            if (in_array($order['status'], ['paid','cancelled'], true)) {
                $pdo->rollBack(); json_out(['ok'=>false,'error'=>'That order is already ' . $order['status'] . '. Start a new order.'], 422);
            }
            insert_lines($addTo, $lines);
            if ($note !== '' || $allergy !== '') {
                $newNote = trim(($order['note'] ?? '') . ' ' . $note);
                $newAllergy = trim(($order['allergy_note'] ?? '') . ' ' . $allergy);
                $pdo->prepare("UPDATE orders SET note=?, allergy_note=? WHERE id=?")
                    ->execute([mb_substr($newNote,0,500), mb_substr($newAllergy,0,500), $addTo]);
            }
            recalc_order($addTo);
            order_event($addTo, $user['user_code'], 'items_added', lines_summary($lines));
            $pdo->commit();
            $st->execute([$addTo]); $order = $st->fetch();
            json_out(['ok'=>true,'added'=>true,'order_id'=>$addTo,'order_code'=>$order['order_code'],'total'=>(float)$order['total']]);
        }
        if ($table === '') { $pdo->rollBack(); json_out(['ok'=>false,'error'=>'Enter the Table Number first.'], 422); }
        if (empty($d['confirm_new'])) {
            $st = $pdo->prepare("SELECT * FROM orders WHERE table_no=? AND status IN ('new','preparing','served') ORDER BY id DESC LIMIT 1");
            $st->execute([$table]); $existing = $st->fetch();
            if ($existing) {
                $pdo->rollBack();
                json_out(['ok'=>false,'code'=>'open_order_exists','existing'=>[
                    'id'=>(int)$existing['id'],'order_code'=>$existing['order_code'],'table_no'=>$existing['table_no'],
                    'guest_count'=>(int)$existing['guest_count'],'user_code'=>$existing['user_code'],
                    'status'=>$existing['status'],'total'=>(float)$existing['total'],'created_at'=>$existing['created_at'],
                ]], 409);
            }
        }
        $pdo->prepare("INSERT INTO orders (order_code,table_no,guest_count,user_id,user_code,status,note,allergy_note,subtotal,total,created_at,updated_at) VALUES ('',?,?,?,?, 'new',?,?,0,0,?,?)")
            ->execute([$table,$guests,$user['id'],$user['user_code'],$note,$allergy,now_sql(),now_sql()]);
        $orderId = (int)$pdo->lastInsertId();
        $code = 'BI-' . date('Ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE orders SET order_code=? WHERE id=?")->execute([$code,$orderId]);
        insert_lines($orderId, $lines);
        recalc_order($orderId);
        order_event($orderId, $user['user_code'], 'created', 'Table ' . $table . ', ' . $guests . ' guest(s): ' . lines_summary($lines));
        $pdo->commit();
        $st = $pdo->prepare("SELECT total FROM orders WHERE id=?"); $st->execute([$orderId]);
        json_out(['ok'=>true,'order_id'=>$orderId,'order_code'=>$code,'total'=>(float)$st->fetch()['total']]);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        json_out(['ok'=>false,'error'=>'Could not save the order. Try again.'], 500);
    }
}

function action_update_status(): void {
    $user = require_login(); csrf_check();
    $d = read_json_body();
    $id = (int)($d['id'] ?? 0);
    $status = (string)($d['status'] ?? '');
    if (!in_array($status, ['new','preparing','served','paid','cancelled'], true)) json_out(['ok'=>false,'error'=>'Bad status.'], 422);
    $st = db()->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([$id]); $o = $st->fetch();
    if (!$o) json_out(['ok'=>false,'error'=>'Order not found.'], 404);
    $extra = '';
    if ($status === 'served' && !$o['served_at']) $extra = ", served_at='" . now_sql() . "'";
    if ($status === 'paid') $extra = ", paid_at='" . now_sql() . "'" . ($o['served_at'] ? '' : ", served_at='" . now_sql() . "'");
    db()->prepare("UPDATE orders SET status=?, updated_at=? $extra WHERE id=?")->execute([$status, now_sql(), $id]);
    order_event($id, $user['user_code'], 'status_' . $status, 'Status changed from ' . $o['status'] . ' to ' . $status);
    json_out(['ok'=>true,'status'=>$status]);
}

function action_update_order(): void {
    $user = require_login(); csrf_check();
    $d = read_json_body();
    $id = (int)($d['id'] ?? 0);
    $table = clean_table($d['table_no'] ?? '');
    $guests = max(1, min(50, (int)($d['guest_count'] ?? 1)));
    if ($table === '') json_out(['ok'=>false,'error'=>'Table Number cannot be empty.'], 422);
    db()->prepare("UPDATE orders SET table_no=?, guest_count=?, note=?, allergy_note=?, updated_at=? WHERE id=?")
        ->execute([$table,$guests,mb_substr(trim((string)($d['note']??'')),0,500),mb_substr(trim((string)($d['allergy_note']??'')),0,500),now_sql(),$id]);
    order_event($id, $user['user_code'], 'edited', 'Table/guests/note updated');
    json_out(['ok'=>true]);
}

function require_admin_json(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') json_out(['ok'=>false,'error'=>'Admin only. Login as ADMIN with your PIN.'], 403);
    return $u;
}
function action_menu_save(): void {
    require_admin_json(); csrf_check();
    $d = read_json_body();
    $id = (int)($d['id'] ?? 0);
    $name = mb_substr(trim((string)($d['name'] ?? '')), 0, 160);
    $price = round((float)($d['price'] ?? 0), 2);
    $catId = (int)($d['category_id'] ?? 0);
    if ($name === '' || $catId <= 0 || $price < 0) json_out(['ok'=>false,'error'=>'Name, category and price are needed.'], 422);
    $vals = [$catId,$name,mb_substr(trim((string)($d['variant']??'')),0,120),mb_substr(trim((string)($d['description']??'')),0,255),$price, !empty($d['is_available'])?1:0, !empty($d['is_popular'])?1:0];
    if ($id > 0) {
        db()->prepare("UPDATE menu_items SET category_id=?,name=?,variant=?,description=?,price=?,is_available=?,is_popular=? WHERE id=?")
            ->execute([...$vals,$id]);
    } else {
        $max = (int)db()->query("SELECT COALESCE(MAX(sort_order),0) m FROM menu_items WHERE category_id=" . $catId)->fetch()['m'];
        db()->prepare("INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([...$vals,$max+1]);
        $id = (int)db()->lastInsertId();
    }
    json_out(['ok'=>true,'id'=>$id]);
}
function action_category_save(): void {
    require_admin_json(); csrf_check();
    $d = read_json_body();
    $name = mb_substr(trim((string)($d['name'] ?? '')), 0, 100);
    if ($name === '') json_out(['ok'=>false,'error'=>'Category name needed.'], 422);
    $max = (int)db()->query("SELECT COALESCE(MAX(sort_order),0) m FROM categories")->fetch()['m'];
    db()->prepare("INSERT INTO categories (name,sort_order) VALUES (?,?)")->execute([$name,$max+1]);
    json_out(['ok'=>true,'id'=>(int)db()->lastInsertId()]);
}
function action_user_save(): void {
    require_admin_json(); csrf_check();
    $d = read_json_body();
    $code = strtoupper(trim((string)($d['user_code'] ?? '')));
    $name = mb_substr(trim((string)($d['name'] ?? '')), 0, 100);
    $role = (($d['role'] ?? 'staff') === 'admin') ? 'admin' : 'staff';
    $active = !empty($d['is_active']) ? 1 : 0;
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-_]{1,19}$/', $code)) json_out(['ok'=>false,'error'=>'Bad User ID.'], 422);
    $st = db()->prepare("SELECT id FROM users WHERE user_code=?"); $st->execute([$code]);
    if ($st->fetch()) {
        db()->prepare("UPDATE users SET name=?, role=?, is_active=? WHERE user_code=?")->execute([$name?:$code,$role,$active,$code]);
    } else {
        db()->prepare("INSERT INTO users (user_code,name,role,is_active,created_at) VALUES (?,?,?,?,?)")->execute([$code,$name?:$code,$role,$active,now_sql()]);
    }
    json_out(['ok'=>true]);
}
function action_reset_menu(): void {
    require_admin_json(); csrf_check();
    require_once __DIR__ . '/installer.php';
    $n = seed_menu(true);
    json_out(['ok'=>true,'menu_items'=>$n]);
}
function action_export_csv(): void {
    require_admin_json();
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d');
    $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
    $st = db()->prepare("SELECT * FROM orders WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY id");
    $st->execute([$from,$to]);
    $orders = $st->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bar-italia-orders-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Excel UTF-8 BOM
    fputcsv($out, ['Order','Date/Time','Table','Guests','Taken by (User ID)','Status','Items','Note','Allergy','Total £']);
    $itemSt = db()->prepare("SELECT * FROM order_items WHERE order_id=? ORDER BY id");
    foreach ($orders as $o) {
        $itemSt->execute([$o['id']]);
        $parts = [];
        foreach ($itemSt->fetchAll() as $i) $parts[] = $i['qty'] . 'x ' . $i['name'] . ($i['variant'] ? ' (' . $i['variant'] . ')' : '') . ($i['note'] ? ' [' . $i['note'] . ']' : '');
        fputcsv($out, [$o['order_code'],$o['created_at'],$o['table_no'],$o['guest_count'],$o['user_code'],$o['status'],implode('; ',$parts),$o['note'],$o['allergy_note'],number_format((float)$o['total'],2,'.','')]);
    }
    fclose($out);
    exit;
}
