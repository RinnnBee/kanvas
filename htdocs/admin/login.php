<?php
require __DIR__ . '/_inc.php';
if (me()) redirect('admin/index.php');
if (!q('SELECT COUNT(*) FROM admins')->fetchColumn()) redirect('admin/setup.php');
$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'];
    $email = mb_strtolower(post('email', 160));
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $fails = (int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$ip])->fetchColumn();
    if (!csrf_ok()) $err = 'Sesi berakhir. Coba masuk lagi.';
    elseif ($fails >= 5) $err = 'Terlalu banyak percobaan. Tunggu 15 menit, lalu coba lagi.';
    else {
        $a = q('SELECT id, password_hash FROM admins WHERE email = ?', [$email])->fetch();
        // Tetap memeriksa hash walau email tidak ada, supaya waktu jawabnya sama.
        $ok = password_verify($pass, $a['password_hash'] ?? '$2y$10$wob37gHXED2Qgzsz2lPhbux/dCmZXl2RzeCFJzZUMgAXKBOiiPmWO');
        if ($a && $ok) {
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['admin'] = $a['id'];
            q('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$a['id']]);
            q('DELETE FROM login_attempts WHERE ip = ? OR created_at < NOW() - INTERVAL 1 DAY', [$ip]);
            redirect('admin/index.php');
        }
        q('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        $err = 'Email atau kata sandi salah.';
    }
}
head('Masuk', 'auth');
?>
<main class="card glass"><?= auth_art() ?><div class="auth-in"><p class="brand"><?= e(setting('shop_name')) ?></p><h1>Panel admin</h1>
<?php show_flash(); if ($err): ?><p class="flash bad" role="alert"><?= e($err) ?></p><?php endif ?>
<form method="post"><?= csrf_field() ?>
<label class="f"><span>Email</span><input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></label>
<label class="f"><span>Kata sandi</span><input type="password" name="password" autocomplete="current-password" required></label>
<button class="cta">Masuk</button></form><a class="quiet" href="<?= url() ?>">Kembali ke toko</a></div></main></body></html>
