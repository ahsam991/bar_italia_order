<?php
declare(strict_types=1);
require_once __DIR__ . '/app/actions.php';

// Route actions first
$action = $_GET['action'] ?? '';
if ($action !== '') {
    try {
        match ($action) {
            'login' => action_login(),
            'place_order' => action_place_order(),
            'update_status' => action_update_status(),
            'update_order' => action_update_order(),
            'menu_save' => action_menu_save(),
            'category_save' => action_category_save(),
            'user_save' => action_user_save(),
            'reset_menu' => action_reset_menu(),
            'export_csv' => action_export_csv(),
            'logout' => (function(){ start_session(); $_SESSION=[]; session_destroy(); header('Location: index.php?page=login'); exit; })(),
            default => json_out(['ok'=>false,'error'=>'Unknown action.'], 404),
        };
    } catch (Throwable $ex) {
        if (str_starts_with($action, 'export')) { http_response_code(500); echo 'Export failed. Check database setup.'; exit; }
        json_out(['ok'=>false,'error'=>'Server error. Check .env database details, then run install.php.'], 500);
    }
    exit;
}

// Database / install check with a friendly setup screen (never shows credentials)
try {
    $ready = tables_ready();
} catch (Throwable $ex) { $ready = false; }
if (!$ready) { header('Location: install.php'); exit; }

$page = $_GET['page'] ?? 'new';
$user = current_user();
if ($page !== 'login' && !$user) { header('Location: index.php?page=login'); exit; }
if ($page === 'login' && $user) { header('Location: index.php?page=new'); exit; }

function layout_head(string $title): void {
    $u = current_user();
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0e331b">
<title><?= e($title) ?> · Bar Italia</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/icon.svg">
<link rel="stylesheet" href="assets/app.css">
</head><body>
<header class="topbar">
  <a class="brand" href="index.php?page=new"><span class="brand-mark">BI</span><span>Bar Italia<small>Order Taking · Soho</small></span></a>
  <?php if ($u): ?>
  <div class="user-chip"><span><?= e($u['name']) ?><small><?= e($u['user_code']) ?><?= $u['role']==='admin' ? ' · Admin' : '' ?></small></span>
  <a class="logout" href="index.php?action=logout" title="Log out">⎋</a></div>
  <?php endif; ?>
</header>
<main class="wrap">
<?php
}
function layout_foot(string $active = ''): void {
    $open = 0;
    try { $open = (int)db()->query("SELECT COUNT(*) c FROM orders WHERE status IN ('new','preparing','served')")->fetch()['c']; } catch (Throwable $e) {}
    ?>
</main>
<?php if (current_user()): ?>
<nav class="bottom-nav">
  <a href="index.php?page=new" class="<?= $active==='new'?'active':'' ?>"><span>＋</span>New Order</a>
  <a href="index.php?page=live" class="<?= $active==='live'?'active':'' ?>"><span>●</span>Live<?php if($open): ?><b class="badge"><?= $open ?></b><?php endif; ?></a>
  <a href="index.php?page=history" class="<?= $active==='history'?'active':'' ?>"><span>≡</span>History</a>
  <a href="index.php?page=admin" class="<?= $active==='admin'?'active':'' ?>"><span>⚙</span><?= is_admin() ? 'Admin' : 'More' ?></a>
</nav>
<?php endif; ?>
<div id="toast" class="toast" hidden></div>
<script>window.CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="assets/app.js"></script>
</body></html>
<?php
}
function status_label(string $s): string {
    return ['new'=>'New','preparing'=>'Preparing','served'=>'Served','paid'=>'Paid','cancelled'=>'Cancelled'][$s] ?? ucfirst($s);
}
function orders_with_items(array $orders): array {
    if (!$orders) return $orders;
    $ids = array_map(fn($o)=>(int)$o['id'], $orders);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id");
    $st->execute($ids);
    $by = [];
    foreach ($st->fetchAll() as $i) $by[(int)$i['order_id']][] = $i;
    foreach ($orders as &$o) $o['items'] = $by[(int)$o['id']] ?? [];
    return $orders;
}
function order_card(array $o, bool $actions = true): void {
    ?>
    <article class="order-card status-<?= e($o['status']) ?>">
      <a class="order-head" href="index.php?page=order&id=<?= (int)$o['id'] ?>">
        <div><strong>Table <?= e($o['table_no']) ?></strong> <span class="muted">· <?= (int)$o['guest_count'] ?> guest<?= (int)$o['guest_count']>1?'s':'' ?></span>
        <div class="muted small"><?= e($o['order_code']) ?> · by <?= e($o['user_code']) ?> · <?= e(fmt_time($o['created_at'])) ?>
        · <span class="elapsed" data-since="<?= e($o['created_at']) ?>"></span></div></div>
        <div class="order-total"><?= money($o['total']) ?><span class="pill pill-<?= e($o['status']) ?>"><?= status_label($o['status']) ?></span></div>
      </a>
      <ul class="order-lines">
        <?php foreach ($o['items'] as $i): ?>
        <li><b><?= (int)$i['qty'] ?>×</b> <?= e($i['name']) ?><?php if($i['variant']): ?> <span class="muted">(<?= e($i['variant']) ?>)</span><?php endif; ?>
        <?php if($i['note']): ?><span class="note">— <?= e($i['note']) ?></span><?php endif; ?>
        <span class="line-price"><?= money($i['line_total']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($o['allergy_note']): ?><p class="allergy">⚠ Allergy: <?= e($o['allergy_note']) ?></p><?php endif; ?>
      <?php if ($o['note']): ?><p class="muted small">Note: <?= e($o['note']) ?></p><?php endif; ?>
      <?php if ($actions && !in_array($o['status'], ['paid','cancelled'], true)): ?>
      <div class="card-actions">
        <?php if ($o['status']==='new'): ?><button class="btn btn-soft" data-status-btn data-id="<?= (int)$o['id'] ?>" data-status="preparing">Preparing</button><?php endif; ?>
        <?php if (in_array($o['status'],['new','preparing'],true)): ?><button class="btn btn-soft" data-status-btn data-id="<?= (int)$o['id'] ?>" data-status="served">Served ✓</button><?php endif; ?>
        <a class="btn btn-soft" href="index.php?page=new&table=<?= urlencode($o['table_no']) ?>&guests=<?= (int)$o['guest_count'] ?>&add_to=<?= (int)$o['id'] ?>">＋ Add items</a>
        <button class="btn btn-primary" data-status-btn data-id="<?= (int)$o['id'] ?>" data-status="paid">Paid £</button>
      </div>
      <?php endif; ?>
    </article>
    <?php
}

// ---------------- LOGIN ----------------
if ($page === 'login') {
    layout_head('Login');
    ?>
    <section class="login-card">
      <h1>Take orders fast</h1>
      <p class="muted">Enter your <b>User ID</b> only. Every order you take is saved with your ID, table number, guests and time — so you never have to memorise it.</p>
      <form id="login-form">
        <label>User ID<input name="user_code" id="user_code" placeholder="e.g. MD-001" autocomplete="username" autocapitalize="characters" required></label>
        <label>Your name <span class="muted">(first time only, optional)</span><input name="name" placeholder="e.g. Md" autocomplete="name"></label>
        <label id="pin-row" hidden>Admin PIN<input name="pin" type="password" inputmode="numeric" placeholder="PIN from .env"></label>
        <button class="btn btn-primary btn-big" type="submit">Start taking orders →</button>
        <p class="error" id="login-error" hidden></p>
      </form>
      <div class="hint-box">
        <b>First time?</b> Type any ID like <code>MD-001</code> — your account is created automatically.<br>
        <b>Admin:</b> User ID <code>ADMIN</code> + the PIN you set in <code>.env</code> (menu, staff, reports, export).
      </div>
      <p class="muted small center">Tip: after login, tap Share → <b>Add to Home Screen</b>. It works like an app on your phone.</p>
    </section>
    <?php layout_foot(); exit;
}

// ---------------- NEW ORDER ----------------
if ($page === 'new') {
    $cats = db()->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
    $items = db()->query("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON c.id=m.category_id WHERE m.is_available=1 ORDER BY c.sort_order, m.sort_order, m.id")->fetchAll();
    $menuJson = array_map(fn($i)=>[
        'id'=>(int)$i['id'],'category_id'=>(int)$i['category_id'],'category'=>$i['category_name'],
        'name'=>$i['name'],'variant'=>$i['variant'],'description'=>$i['description'],
        'price'=>(float)$i['price'],'popular'=>(int)$i['is_popular'],
    ], $items);
    $prefillTable = clean_table($_GET['table'] ?? '');
    $prefillGuests = max(1, min(50, (int)($_GET['guests'] ?? 2)));
    $addTo = (int)($_GET['add_to'] ?? 0);
    $addToOrder = null;
    if ($addTo > 0) {
        $st = db()->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([$addTo]);
        $addToOrder = $st->fetch() ?: null;
        if ($addToOrder) { $prefillTable = $addToOrder['table_no']; $prefillGuests = (int)$addToOrder['guest_count']; }
    }
    $repeatItems = [];
    if (!empty($_GET['repeat'])) {
        $st = db()->prepare("SELECT menu_item_id, qty, note FROM order_items WHERE order_id=? AND menu_item_id IS NOT NULL");
        $st->execute([(int)$_GET['repeat']]);
        foreach ($st->fetchAll() as $r) $repeatItems[] = ['id'=>(int)$r['menu_item_id'],'qty'=>(int)$r['qty'],'note'=>$r['note']];
        $st2 = db()->prepare("SELECT table_no, guest_count FROM orders WHERE id=?"); $st2->execute([(int)$_GET['repeat']]);
        if ($ro = $st2->fetch()) { $prefillTable = $ro['table_no']; $prefillGuests = (int)$ro['guest_count']; }
    }
    layout_head('New Order');
    ?>
    <section id="order-app"
      data-table="<?= e($prefillTable) ?>" data-guests="<?= $prefillGuests ?>"
      data-add-to="<?= $addToOrder ? (int)$addToOrder['id'] : 0 ?>"
      data-repeat='<?= e(json_encode($repeatItems)) ?>'>
      <?php if ($addToOrder): ?>
      <div class="banner">Adding items to <b><?= e($addToOrder['order_code']) ?></b> · Table <?= e($addToOrder['table_no']) ?> · current total <?= money($addToOrder['total']) ?>
      <a href="index.php?page=new">Start separate order instead</a></div>
      <?php endif; ?>
      <div id="draft-banner" class="banner" hidden>Draft restored from this phone — your items were saved automatically. <button type="button" id="draft-clear" class="link-btn">Clear draft</button></div>

      <div class="table-row card">
        <label class="table-input">Table Number
          <input id="table_no" inputmode="text" placeholder="e.g. 12" value="<?= e($prefillTable) ?>" autocomplete="off">
        </label>
        <div class="guests">
          <span>Guests</span>
          <div class="stepper">
            <button type="button" id="guest-minus" aria-label="Fewer guests">−</button>
            <b id="guest-count"><?= $prefillGuests ?></b>
            <button type="button" id="guest-plus" aria-label="More guests">＋</button>
          </div>
        </div>
      </div>
      <div class="table-chips" id="table-chips"></div>

      <div class="search-row">
        <input id="menu-search" type="search" placeholder="🔍 Search menu… e.g. latte, pizza, tiramisu" autocomplete="off">
      </div>
      <div class="cat-chips" id="cat-chips">
        <button type="button" class="chip active" data-cat="popular">★ Popular</button>
        <button type="button" class="chip" data-cat="all">All</button>
        <?php foreach ($cats as $c): ?>
        <button type="button" class="chip" data-cat="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></button>
        <?php endforeach; ?>
      </div>
      <div id="menu-grid" class="menu-grid"></div>
      <p id="menu-empty" class="muted center" hidden>No item found. Try another word.</p>

      <button type="button" id="cart-bar" class="cart-bar" hidden>
        <span id="cart-summary">0 items</span><b id="cart-total">£0.00</b><span>View order ↑</span>
      </button>

      <div id="cart-sheet" class="sheet" hidden>
        <div class="sheet-card">
          <div class="sheet-head"><h2 id="sheet-title">Order</h2><button type="button" id="sheet-close" class="icon-btn">✕</button></div>
          <div id="cart-lines"></div>
          <label>Order note <span class="muted">(optional)</span>
            <input id="order-note" placeholder="e.g. starter first, birthday candle"></label>
          <label>⚠ Allergy note <span class="muted">(optional)</span>
            <input id="allergy-note" placeholder="e.g. nut allergy — tell kitchen"></label>
          <div class="sheet-total"><span>Total</span><b id="sheet-total">£0.00</b></div>
          <button type="button" id="place-order" class="btn btn-primary btn-big"><?= $addToOrder ? 'Add to this order ✓' : 'Place order ✓' ?></button>
          <div class="sheet-actions">
            <button type="button" id="copy-order" class="btn btn-soft">Copy summary</button>
            <button type="button" id="clear-cart" class="btn btn-danger-soft">Clear</button>
          </div>
          <p class="muted small center">Draft auto-saves on this phone while you type. Placed orders save to the database with your User ID and time.</p>
        </div>
      </div>
    </section>
    <script>window.MENU = <?= json_encode($menuJson, JSON_UNESCAPED_UNICODE) ?>;</script>
    <?php layout_foot('new'); exit;
}

// ---------------- LIVE ----------------
if ($page === 'live') {
    $orders = db()->query("SELECT * FROM orders WHERE status IN ('new','preparing','served') ORDER BY created_at ASC")->fetchAll();
    $orders = orders_with_items($orders);
    $todayExpr = db_driver()==='sqlite' ? "DATE('now','localtime')" : "CURDATE()";
    $today = db()->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM orders WHERE DATE(created_at)=$todayExpr AND status<>'cancelled'")->fetch();
    layout_head('Live Orders');
    ?>
    <h1>Live orders <span class="muted">(<?= count($orders) ?> open)</span></h1>
    <p class="muted">Today so far: <b><?= (int)$today['c'] ?> orders</b> · <b><?= money($today['t']) ?></b> · page refreshes itself every 30 seconds.</p>
    <?php if (!$orders): ?><div class="empty">No open orders. 🎉<br><a class="btn btn-primary" href="index.php?page=new">Take a new order</a></div><?php endif; ?>
    <?php foreach ($orders as $o) order_card($o); ?>
    <script>setTimeout(()=>{ if(!document.querySelector('.sheet:not([hidden])')) location.reload(); }, 30000);</script>
    <?php layout_foot('live'); exit;
}

// ---------------- HISTORY ----------------
if ($page === 'history') {
    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $range = (string)($_GET['range'] ?? 'today');
    $byUser = trim((string)($_GET['user'] ?? ''));
    $where = []; $params = [];
    $todayExpr = db_driver()==='sqlite' ? "DATE('now','localtime')" : "CURDATE()";
    if ($range === 'today') $where[] = "DATE(o.created_at)=$todayExpr";
    elseif ($range === 'yesterday') $where[] = db_driver()==='sqlite' ? "DATE(o.created_at)=DATE('now','localtime','-1 day')" : "DATE(o.created_at)=CURDATE()-INTERVAL 1 DAY";
    elseif ($range === '7days') $where[] = db_driver()==='sqlite' ? "o.created_at>=DATE('now','localtime','-7 day')" : "o.created_at>=CURDATE()-INTERVAL 7 DAY";
    if (in_array($status, ['new','preparing','served','paid','cancelled'], true)) { $where[]='o.status=?'; $params[]=$status; }
    if ($byUser !== '') { $where[]='o.user_code=?'; $params[]=$byUser; }
    if ($q !== '') {
        $where[] = "(o.table_no LIKE ? OR o.order_code LIKE ? OR o.user_code LIKE ? OR EXISTS (SELECT 1 FROM order_items i WHERE i.order_id=o.id AND i.name LIKE ?))";
        array_push($params, "%$q%","%$q%","%$q%","%$q%");
    }
    $sql = "SELECT o.* FROM orders o" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY o.id DESC LIMIT 200";
    $st = db()->prepare($sql); $st->execute($params);
    $orders = orders_with_items($st->fetchAll());
    $sum = array_sum(array_map(fn($o)=> $o['status']==='cancelled' ? 0 : (float)$o['total'], $orders));
    $users = db()->query("SELECT user_code, name FROM users ORDER BY user_code")->fetchAll();
    layout_head('History');
    ?>
    <h1>Order history</h1>
    <form class="filters card" method="get">
      <input type="hidden" name="page" value="history">
      <input name="q" value="<?= e($q) ?>" placeholder="Search table, order, item, User ID…">
      <div class="filter-row">
        <select name="range">
          <?php foreach (['today'=>'Today','yesterday'=>'Yesterday','7days'=>'Last 7 days','all'=>'All time'] as $v=>$l): ?>
          <option value="<?= $v ?>" <?= $range===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
        <select name="status"><option value="">All statuses</option>
          <?php foreach (['new','preparing','served','paid','cancelled'] as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= status_label($s) ?></option><?php endforeach; ?>
        </select>
        <select name="user"><option value="">Everyone</option>
          <?php foreach ($users as $u): ?><option value="<?= e($u['user_code']) ?>" <?= $byUser===$u['user_code']?'selected':'' ?>><?= e($u['user_code']) ?> (<?= e($u['name']) ?>)</option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Filter</button>
      </div>
    </form>
    <p class="muted"><b><?= count($orders) ?></b> orders · total <b><?= money($sum) ?></b> (cancelled not counted)</p>
    <?php if (!$orders): ?><div class="empty">No orders found for this filter.</div><?php endif; ?>
    <?php foreach ($orders as $o) order_card($o); ?>
    <?php layout_foot('history'); exit;
}

// ---------------- ORDER DETAIL / PRINT ----------------
if ($page === 'order' || $page === 'print') {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([$id]);
    $o = $st->fetch();
    if (!$o) { layout_head('Not found'); echo '<div class="empty">Order not found.</div>'; layout_foot('live'); exit; }
    $o = orders_with_items([$o])[0];
    $ev = db()->prepare("SELECT * FROM order_events WHERE order_id=? ORDER BY id"); $ev->execute([$id]);
    $events = $ev->fetchAll();
    if ($page === 'print') {
        ?><!DOCTYPE html><html><head><meta charset="utf-8"><title><?= e($o['order_code']) ?></title>
        <style>body{font-family:monospace;max-width:320px;margin:20px auto}h1{font-size:20px;text-align:center}.r{display:flex;justify-content:space-between}hr{border-top:1px dashed #000}</style></head><body>
        <h1>BAR ITALIA</h1><p style="text-align:center">22 Frith Street, Soho<br><?= e($o['order_code']) ?> · <?= e(fmt_time($o['created_at'])) ?></p><hr>
        <p><b>Table <?= e($o['table_no']) ?></b> · <?= (int)$o['guest_count'] ?> guests · Taken by <?= e($o['user_code']) ?></p><hr>
        <?php foreach ($o['items'] as $i): ?><div class="r"><span><?= (int)$i['qty'] ?>× <?= e($i['name']) ?><?= $i['variant']?' ('.e($i['variant']).')':'' ?><?= $i['note']?' — '.e($i['note']):'' ?></span><span><?= money($i['line_total']) ?></span></div><?php endforeach; ?>
        <hr><div class="r"><b>TOTAL</b><b><?= money($o['total']) ?></b></div>
        <?php if($o['allergy_note']): ?><p><b>ALLERGY: <?= e($o['allergy_note']) ?></b></p><?php endif; ?>
        <?php if($o['note']): ?><p>Note: <?= e($o['note']) ?></p><?php endif; ?>
        <script>window.print()</script></body></html><?php exit;
    }
    layout_head('Order ' . $o['order_code']);
    order_card($o, false);
    ?>
    <section class="card">
      <h2>Actions</h2>
      <div class="card-actions wrap-actions">
        <?php foreach (['new','preparing','served','paid'] as $s): if ($o['status']!==$s): ?>
        <button class="btn btn-soft" data-status-btn data-id="<?= (int)$o['id'] ?>" data-status="<?= $s ?>"><?= status_label($s) ?></button>
        <?php endif; endforeach; ?>
        <?php if (!in_array($o['status'],['paid','cancelled'],true)): ?>
        <a class="btn btn-soft" href="index.php?page=new&add_to=<?= (int)$o['id'] ?>">＋ Add items</a>
        <button class="btn btn-danger-soft" data-status-btn data-id="<?= (int)$o['id'] ?>" data-status="cancelled" data-confirm="Cancel this order?">Cancel order</button>
        <?php endif; ?>
        <a class="btn btn-soft" href="index.php?page=new&repeat=<?= (int)$o['id'] ?>">↻ Repeat order</a>
        <button class="btn btn-soft" data-copy-order="<?= (int)$o['id'] ?>">Copy summary</button>
        <a class="btn btn-soft" target="_blank" href="index.php?page=print&id=<?= (int)$o['id'] ?>">🖨 Print</a>
      </div>
      <div id="copy-text-<?= (int)$o['id'] ?>" hidden><?php
        echo e("Bar Italia — Table {$o['table_no']} ({$o['guest_count']} guests) · {$o['order_code']} · by {$o['user_code']}\n");
        foreach ($o['items'] as $i) echo e("{$i['qty']}× {$i['name']}" . ($i['variant']?" ({$i['variant']})":'') . ($i['note']?" — {$i['note']}":'') . " — " . money($i['line_total']) . "\n");
        if ($o['allergy_note']) echo e("ALLERGY: {$o['allergy_note']}\n");
        if ($o['note']) echo e("Note: {$o['note']}\n");
        echo e("Total: " . money($o['total']));
      ?></div>
    </section>
    <section class="card">
      <h2>Edit table / guests / notes</h2>
      <form id="edit-order-form" data-id="<?= (int)$o['id'] ?>">
        <div class="filter-row">
          <label>Table<input name="table_no" value="<?= e($o['table_no']) ?>" required></label>
          <label>Guests<input name="guest_count" type="number" min="1" max="50" value="<?= (int)$o['guest_count'] ?>"></label>
        </div>
        <label>Note<input name="note" value="<?= e($o['note']) ?>"></label>
        <label>Allergy<input name="allergy_note" value="<?= e($o['allergy_note']) ?>"></label>
        <button class="btn btn-primary">Save changes</button>
      </form>
    </section>
    <section class="card">
      <h2>Timeline</h2>
      <ul class="timeline">
      <?php foreach ($events as $e2): ?>
        <li><b><?= e(fmt_time($e2['created_at'])) ?></b> · <?= e($e2['user_code']) ?> · <?= e(str_replace('_',' ',$e2['event'])) ?>
        <?php if($e2['detail']): ?><div class="muted small"><?= e($e2['detail']) ?></div><?php endif; ?></li>
      <?php endforeach; ?>
      </ul>
    </section>
    <?php layout_foot('live'); exit;
}

// ---------------- ADMIN / MORE ----------------
if ($page === 'admin') {
    layout_head(is_admin() ? 'Admin' : 'More');
    if (!is_admin()) {
        $st = db()->prepare("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM orders WHERE user_code=? AND DATE(created_at)=" . (db_driver()==='sqlite' ? "DATE('now','localtime')" : "CURDATE()") . " AND status<>'cancelled'");
        $st->execute([$user['user_code']]); $mine = $st->fetch();
        ?>
        <h1>More</h1>
        <section class="card">
          <h2>My work today</h2>
          <p><b><?= (int)$mine['c'] ?> orders</b> taken by <b><?= e($user['user_code']) ?></b> · <b><?= money($mine['t']) ?></b></p>
          <div class="card-actions wrap-actions">
            <a class="btn btn-primary" href="index.php?page=new">＋ New order</a>
            <a class="btn btn-soft" href="index.php?page=history&user=<?= urlencode($user['user_code']) ?>">My orders</a>
            <a class="btn btn-soft" href="index.php?action=logout">Log out / switch User ID</a>
          </div>
        </section>
        <section class="card">
          <h2>Admin</h2>
          <p class="muted">Menu prices, staff User IDs, reports and CSV export are in Admin. Log out, then login with User ID <code>ADMIN</code> and your PIN.</p>
        </section>
        <?php layout_foot('admin'); exit;
    }
    $todayExpr = db_driver()==='sqlite' ? "DATE('now','localtime')" : "CURDATE()";
    $stats = db()->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t, COALESCE(SUM(guest_count),0) g FROM orders WHERE DATE(created_at)=$todayExpr AND status<>'cancelled'")->fetch();
    $open = (int)db()->query("SELECT COUNT(*) c FROM orders WHERE status IN ('new','preparing','served')")->fetch()['c'];
    $byUser = db()->query("SELECT user_code, COUNT(*) c, COALESCE(SUM(total),0) t FROM orders WHERE DATE(created_at)=$todayExpr AND status<>'cancelled' GROUP BY user_code ORDER BY t DESC")->fetchAll();
    $topItems = db()->query("SELECT i.name, i.variant, SUM(i.qty) q, SUM(i.line_total) t FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'cancelled' GROUP BY i.name,i.variant ORDER BY q DESC LIMIT 10")->fetchAll();
    $users = db()->query("SELECT * FROM users ORDER BY role DESC, user_code")->fetchAll();
    $cats = db()->query("SELECT * FROM categories ORDER BY sort_order,id")->fetchAll();
    $menuItems = db()->query("SELECT m.*, c.name category_name FROM menu_items m JOIN categories c ON c.id=m.category_id ORDER BY c.sort_order,m.sort_order")->fetchAll();
    ?>
    <h1>Admin</h1>
    <?php if (env('ADMIN_PIN') === 'change-me-1234' || env('ADMIN_PIN') === ''): ?>
    <div class="banner danger">⚠ Change <code>ADMIN_PIN</code> in your <code>.env</code> file now — it is still the example PIN.</div>
    <?php endif; ?>
    <div class="stat-grid">
      <div class="stat"><b><?= (int)$stats['c'] ?></b><span>Orders today</span></div>
      <div class="stat"><b><?= money($stats['t']) ?></b><span>Sales today</span></div>
      <div class="stat"><b><?= $open ?></b><span>Open now</span></div>
      <div class="stat"><b><?= (int)$stats['g'] ?></b><span>Guests today</span></div>
    </div>
    <section class="card"><h2>Today by User ID</h2>
      <?php if(!$byUser): ?><p class="muted">No orders yet today.</p><?php endif; ?>
      <?php foreach($byUser as $r): ?><div class="row-line"><span><b><?= e($r['user_code']) ?></b> · <?= (int)$r['c'] ?> orders</span><b><?= money($r['t']) ?></b></div><?php endforeach; ?>
    </section>
    <section class="card"><h2>Top items (all time)</h2>
      <?php foreach($topItems as $r): ?><div class="row-line"><span><?= (int)$r['q'] ?>× <?= e($r['name']) ?><?= $r['variant']?' ('.e($r['variant']).')':'' ?></span><b><?= money($r['t']) ?></b></div><?php endforeach; ?>
      <?php if(!$topItems): ?><p class="muted">No sales yet.</p><?php endif; ?>
    </section>
    <section class="card"><h2>Export orders (CSV for Excel)</h2>
      <form method="get" class="filter-row">
        <input type="hidden" name="action" value="export_csv">
        <label>From<input type="date" name="from" value="<?= date('Y-m-d') ?>"></label>
        <label>To<input type="date" name="to" value="<?= date('Y-m-d') ?>"></label>
        <button class="btn btn-primary">Download CSV</button>
      </form>
    </section>
    <section class="card"><h2>Staff User IDs</h2>
      <?php foreach($users as $u2): ?>
      <div class="row-line"><span><b><?= e($u2['user_code']) ?></b> · <?= e($u2['name']) ?> · <?= e($u2['role']) ?><?= $u2['is_active']?'':' · OFF' ?>
      <small class="muted">last login <?= e(fmt_time($u2['last_login_at']) ?: 'never') ?></small></span>
      <button class="btn btn-soft btn-small" data-edit-user='<?= e(json_encode(['user_code'=>$u2['user_code'],'name'=>$u2['name'],'role'=>$u2['role'],'is_active'=>(int)$u2['is_active']])) ?>'>Edit</button></div>
      <?php endforeach; ?>
      <form id="user-form" class="stack-form">
        <h3>Add / edit staff</h3>
        <div class="filter-row">
          <label>User ID<input name="user_code" placeholder="e.g. STAFF-02" required></label>
          <label>Name<input name="name" placeholder="Name"></label>
        </div>
        <div class="filter-row">
          <label>Role<select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></label>
          <label class="check-label"><input type="checkbox" name="is_active" checked> Active</label>
        </div>
        <button class="btn btn-primary">Save staff</button>
        <p class="muted small">Staff login with User ID only — no password to remember. Switch Active off to block an ID.</p>
      </form>
    </section>
    <section class="card"><h2>Menu (<?= count($menuItems) ?> items)</h2>
      <input id="admin-menu-search" type="search" placeholder="Search menu item to edit…">
      <div id="admin-menu-list" class="admin-menu-list">
      <?php foreach($menuItems as $m): ?>
        <button type="button" class="row-line menu-edit-row" data-search="<?= e(mb_strtolower($m['name'].' '.$m['variant'].' '.$m['category_name'])) ?>"
          data-edit-item='<?= e(json_encode(['id'=>(int)$m['id'],'category_id'=>(int)$m['category_id'],'name'=>$m['name'],'variant'=>$m['variant'],'description'=>$m['description'],'price'=>(float)$m['price'],'is_available'=>(int)$m['is_available'],'is_popular'=>(int)$m['is_popular']])) ?>'>
          <span><b><?= e($m['name']) ?></b><?= $m['variant']?' ('.e($m['variant']).')':'' ?> <small class="muted"><?= e($m['category_name']) ?><?= $m['is_available']?'':' · OFF' ?><?= $m['is_popular']?' · ★':'' ?></small></span>
          <b><?= money($m['price']) ?></b>
        </button>
      <?php endforeach; ?>
      </div>
      <form id="menu-form" class="stack-form">
        <h3 id="menu-form-title">Add new item</h3>
        <input type="hidden" name="id" value="0">
        <div class="filter-row">
          <label>Category<select name="category_id"><?php foreach($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
          <label>Price £<input name="price" type="number" step="0.01" min="0" required></label>
        </div>
        <label>Name<input name="name" required></label>
        <label>Variant / size<input name="variant" placeholder="e.g. Large, 125ml, Bottle"></label>
        <label>Description<input name="description"></label>
        <div class="filter-row">
          <label class="check-label"><input type="checkbox" name="is_available" checked> Available</label>
          <label class="check-label"><input type="checkbox" name="is_popular"> ★ Popular</label>
        </div>
        <div class="card-actions">
          <button class="btn btn-primary">Save item</button>
          <button type="button" class="btn btn-soft" id="menu-form-reset">New item</button>
        </div>
      </form>
      <form id="category-form" class="stack-form">
        <h3>Add category</h3>
        <div class="filter-row"><input name="name" placeholder="e.g. Specials" required><button class="btn btn-soft">Add</button></div>
      </form>
      <hr>
      <button class="btn btn-danger-soft" id="reset-menu">Reset menu to the photo menu</button>
      <p class="muted small">This replaces menu items/prices with the extracted Bar Italia menu. Past orders keep their saved prices.</p>
    </section>
    <?php layout_foot('admin'); exit;
}

header('Location: index.php?page=new');
