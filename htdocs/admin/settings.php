<?php
require __DIR__ . '/_inc.php';
need_login();
$keys = ['shop_name' => 60, 'email' => 160, 'phone' => 30, 'address' => 200, 'shipping_fee' => 9, 'hero_id' => 80, 'hero_en' => 80];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    need_csrf();
    if (post('do') === 'password') {
        $h = q('SELECT password_hash FROM admins WHERE id = ?', [me()['id']])->fetchColumn();
        $n = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        if (!password_verify(is_string($_POST['old'] ?? null) ? $_POST['old'] : '', $h)) $err = 'Kata sandi lama salah.';
        elseif (mb_strlen($n) < 10) $err = 'Kata sandi baru minimal 10 karakter.';
        elseif ($n !== ($_POST['again'] ?? '')) $err = 'Kedua kata sandi baru tidak sama.';
        else { q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($n, PASSWORD_DEFAULT), me()['id']]); session_regenerate_id(true); flash('Kata sandi diganti.'); redirect('admin/settings.php'); }
    } else {
        $v = [];
        foreach ($keys as $k => $m) $v[$k] = post($k, $m);
        if ($v['shop_name'] === '' || $v['hero_id'] === '' || $v['hero_en'] === '') $err = 'Nama toko dan judul beranda wajib diisi.';
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Email toko belum benar.';
        elseif (!preg_match('/^\d+$/', $v['shipping_fee'])) $err = 'Ongkos kirim harus berupa angka.';
        else {
            $v['newsletter_popup'] = isset($_POST['newsletter_popup']) ? '1' : '0';
            foreach ($v as $k => $x) q('INSERT INTO settings (k, v) VALUES (?,?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $x]);
            flash('Pengaturan disimpan.'); redirect('admin/settings.php');
        }
    }
}
$val = fn($k) => e(post('do') === 'save' ? post($k, 200) : setting($k));
admin_top('Pengaturan', 'settings');
if ($err) echo '<p class="flash bad" role="alert">' . e($err) . '</p>';
?>
<div class="set">
<form method="post" class="set-shop"><?= csrf_field() ?><input type="hidden" name="do" value="save">
<section class="panel glass"><h2>Identitas toko</h2>
<label class="f"><span>Nama toko</span><input name="shop_name" value="<?= $val('shop_name') ?>" maxlength="60"></label>
<label class="f"><span>Email</span><input type="email" name="email" value="<?= $val('email') ?>"></label>
<label class="f"><span>Telepon</span><input name="phone" value="<?= $val('phone') ?>" maxlength="30"></label>
<label class="f"><span>Alamat</span><input name="address" value="<?= $val('address') ?>" maxlength="200"></label></section>
<section class="panel glass"><h2>Beranda dan pengiriman</h2>
<label class="f"><span>Judul beranda (Indonesia)</span><textarea name="hero_id" rows="2" maxlength="80"><?= $val('hero_id') ?></textarea></label><label class="f"><span>Judul beranda (Inggris)</span><textarea name="hero_en" rows="2" maxlength="80"><?= $val('hero_en') ?></textarea></label>
<label class="f"><span>Ongkos kirim (rupiah)</span><input name="shipping_fee" inputmode="numeric" value="<?= $val('shipping_fee') ?>"></label>
<label class="tog"><span>Popup newsletter di beranda</span><input type="checkbox" name="newsletter_popup"<?= setting('newsletter_popup') === '1' ? ' checked' : '' ?>><i></i></label>
<button class="cta full">Simpan pengaturan</button></section></form>
<form method="post" class="panel glass"><?= csrf_field() ?><input type="hidden" name="do" value="password"><h2>Ganti kata sandi</h2>
<label class="f"><span>Kata sandi lama</span><input type="password" name="old" autocomplete="current-password" required></label>
<label class="f"><span>Kata sandi baru, minimal 10 karakter</span><input type="password" name="new" minlength="10" autocomplete="new-password" required></label>
<label class="f"><span>Ulangi kata sandi baru</span><input type="password" name="again" minlength="10" autocomplete="new-password" required></label>
<button class="cta full">Ganti kata sandi</button></form></div>
<?php admin_bottom();
