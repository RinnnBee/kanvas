<?php
// Membuat akun admin pertama, hanya selama belum ada admin.
// Dari komputer server langsung bisa. Dari luar (hosting) perlu kode pemasangan 'setup_key' di inc/config.php.
require __DIR__ . '/_inc.php';
if (q('SELECT COUNT(*) FROM admins')->fetchColumn()) redirect('admin/login.php');
$local = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);
$key = (string) ((require __DIR__ . '/../inc/config.php')['setup_key'] ?? '');
if (!$local && strlen($key) < 12) { http_response_code(403); exit('Isi setup_key di inc/config.php (minimal 12 karakter) untuk membuat admin pertama dari sini.'); }
$err = []; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name', 80); $email = mb_strtolower(post('email', 160));
    $p = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!csrf_ok()) $err[] = 'Sesi berakhir. Coba lagi.';
    if (!$local && !hash_equals($key, post('setup_key', 100))) $err[] = 'Kode pemasangan salah. Lihat setup_key di inc/config.php.';
    if ($name === '') $err[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Email belum benar.';
    if (mb_strlen($p) < 10) $err[] = 'Kata sandi minimal 10 karakter.';
    if ($p !== ($_POST['again'] ?? '')) $err[] = 'Kedua kata sandi tidak sama.';
    if (!$err) {
        q('INSERT INTO admins (name, email, password_hash) VALUES (?,?,?)', [$name, $email, password_hash($p, PASSWORD_DEFAULT)]);
        flash('Akun admin dibuat. Silakan masuk.');
        redirect('admin/login.php');
    }
}
head('Buat admin', 'auth');
?>
<main class="card glass"><?= auth_art() ?><div class="auth-in"><p class="brand"><?= e(setting('shop_name')) ?></p><h1>Buat akun admin</h1>
<?php foreach ($err as $m): ?><p class="flash bad" role="alert"><?= e($m) ?></p><?php endforeach ?>
<form method="post"><?= csrf_field() ?>
<?php if (!$local): ?><label class="f"><span>Kode pemasangan, ada di inc/config.php</span><input name="setup_key" autocomplete="off" required></label><?php endif ?>
<label class="f"><span>Nama</span><input name="name" value="<?= e($name) ?>" autocomplete="name" required></label>
<label class="f"><span>Email</span><input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required></label>
<label class="f"><span>Kata sandi, minimal 10 karakter</span><input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
<label class="f"><span>Ulangi kata sandi</span><input type="password" name="again" minlength="10" autocomplete="new-password" required></label>
<button class="cta">Buat akun</button></form></div></main></body></html>
