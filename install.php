<?php
declare(strict_types=1);
require_once __DIR__ . '/app/installer.php';
start_session();
$done = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $done = run_install(false);
        @file_put_contents(APP_ROOT . '/storage/installed.lock', date('c'));
    } catch (Throwable $ex) {
        $error = 'Database connection failed. Check the DB_ lines in your .env file (host, database name, username, password), make sure the database and user exist in hPanel, then try again.';
    }
}
$already = false;
try { $already = tables_ready() && (int)db()->query("SELECT COUNT(*) c FROM menu_items")->fetch()['c'] > 0; } catch (Throwable $ex) {}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install · Bar Italia Orders</title><link rel="stylesheet" href="assets/app.css"></head><body>
<main class="wrap" style="max-width:560px">
<section class="login-card" style="margin-top:26px">
  <h1>Bar Italia Order App — Install</h1>
  <?php if ($done): ?>
    <div class="hint-box">✅ <b>Installed.</b> Menu loaded: <b><?= (int)$done['menu_items'] ?> items</b>.<br>
    Staff login: User ID <code>MD-001</code> (or any new ID).<br>
    Admin login: User ID <code>ADMIN</code> + PIN from your <code>.env</code>.</div>
    <p><a class="btn btn-primary btn-big" href="index.php">Open the app →</a></p>
    <p class="muted small">For safety you can delete <code>install.php</code> from Hostinger File Manager now. Re-running install never deletes orders.</p>
  <?php elseif ($error): ?>
    <p class="error"><?= e($error) ?></p>
    <form method="post"><button class="btn btn-primary btn-big">Try install again</button></form>
  <?php else: ?>
    <p class="muted">Before installing, edit the <code>.env</code> file in Hostinger File Manager:</p>
    <div class="hint-box">
      <code>DB_HOST=localhost</code><br>
      <code>DB_DATABASE=your_database_name</code><br>
      <code>DB_USERNAME=your_database_user</code><br>
      <code>DB_PASSWORD=your_database_password</code><br>
      <code>ADMIN_PIN=choose-your-pin</code>
    </div>
    <p class="muted small">Create the MySQL database + user first in hPanel → Databases, and add the user to the database with All Privileges. No phpMyAdmin import needed — this installer creates the tables and loads the full Bar Italia menu.</p>
    <?php if ($already): ?><p class="banner">Already installed. Running again is safe — it will not delete orders or duplicate the menu.</p><?php endif; ?>
    <form method="post"><button class="btn btn-primary btn-big">Install now ✓</button></form>
  <?php endif; ?>
</section>
</main></body></html>
