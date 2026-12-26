<?php
require __DIR__ . '/_inc.php';
need_login();
$id = (int) ($_GET['id'] ?? 0);
$blank = ['headline' => '', 'title_id' => '', 'title_en' => '', 'artist' => '', 'year' => '', 'desc_id' => '', 'desc_en' => '', 'medium_id' => '', 'medium_en' => '', 'size' => '', 'price' => '', 'stock' => '1', 'image' => '', 'featured' => 0, 'active' => 1, 'sort' => 0];
$p = $id ? q('SELECT * FROM products WHERE id = ?', [$id])->fetch() : $blank;
if (!$p) { flash('Karya tidak ditemukan.', false); redirect('admin/products.php'); }
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $len = ['headline' => 24, 'title_id' => 140, 'title_en' => 140, 'artist' => 120, 'year' => 30, 'desc_id' => 2000, 'desc_en' => 2000, 'medium_id' => 120, 'medium_en' => 120, 'size' => 60];
    foreach ($len as $f => $m) $p[$f] = post($f, $m);
    foreach (['price', 'stock', 'sort'] as $f) $p[$f] = post($f, 12);
    $p['featured'] = isset($_POST['featured']) ? 1 : 0;
    $p['active'] = isset($_POST['active']) ? 1 : 0;
    if (!csrf_ok()) $err['form'] = $_POST ? 'Sesi berakhir. Coba simpan lagi.' : 'File terlalu besar untuk server ini. Pilih gambar yang lebih kecil.';
    foreach (['headline', 'title_id', 'title_en', 'artist', 'desc_id', 'desc_en'] as $f) if ($p[$f] === '') $err[$f] = 'Wajib diisi.';
    foreach (['price' => 2000000000, 'stock' => 1000000, 'sort' => 100000] as $f => $m) if (!preg_match('/^\d+$/', (string) $p[$f]) || (int) $p[$f] > $m) $err[$f] = 'Isi dengan angka saja.';
    if (!isset($err['price']) && (int) $p['price'] < 1) $err['price'] = 'Harga harus lebih dari 0.';
    $up = $_FILES['image'] ?? null; $ext = null;
    if ($up && $up['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($up['error'] !== UPLOAD_ERR_OK || $up['size'] > 8388608) $err['image'] = 'Gambar gagal diunggah. Ukuran maksimal 8 MB.';
        elseif (!($ext = $types[(new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name'])] ?? null) || !@getimagesize($up['tmp_name'])) $err['image'] = 'Pakai gambar JPG, PNG, atau WebP.';
    } elseif (!$p['image']) $err['image'] = 'Pilih gambar karya.';
    if (!$err) {
        $old = $p['image'];
        if ($ext) {
            $new = 'uploads/' . bin2hex(random_bytes(10)) . '.' . $ext;
            if (move_uploaded_file($up['tmp_name'], __DIR__ . '/../' . $new)) $p['image'] = $new;
            else $err['image'] = 'Folder uploads tidak bisa ditulisi.';
        }
    }
    if (!$err) {
        $cols = array_keys($blank);
        $vals = array_map(fn($c) => $p[$c], $cols);
        if ($id) q('UPDATE products SET ' . implode(',', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?', [...$vals, $id]);
        else {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($p['title_en'])), '-') ?: 'karya';
            if (q('SELECT COUNT(*) FROM products WHERE slug = ?', [$slug])->fetchColumn()) $slug .= '-' . bin2hex(random_bytes(2));
            q('INSERT INTO products (slug,' . implode(',', $cols) . ') VALUES (?' . str_repeat(',?', count($cols)) . ')', [$slug, ...$vals]);
        }
        if ($ext && str_starts_with($old, 'uploads/')) @unlink(__DIR__ . '/../uploads/' . basename($old));
        flash('Karya disimpan.');
        redirect('admin/products.php');
    }
}
function inp(string $f, string $l, array $p, array $err, string $more = '', string $cls = ''): void
{
    echo '<label class="f ' . $cls . '"><span>' . $l . '</span><input name="' . $f . '" value="' . e($p[$f]) . '" ' . $more . (isset($err[$f]) ? ' aria-invalid="true"' : '') . '>' . (isset($err[$f]) ? '<em>' . e($err[$f]) . '</em>' : '') . '</label>';
}
function area(string $f, string $l, array $p, array $err): void
{
    echo '<label class="f"><span>' . $l . '</span><textarea name="' . $f . '" rows="4" maxlength="2000"' . (isset($err[$f]) ? ' aria-invalid="true"' : '') . '>' . e($p[$f]) . '</textarea>' . (isset($err[$f]) ? '<em>' . e($err[$f]) . '</em>' : '') . '</label>';
}
admin_top($id ? 'Ubah karya' : 'Tambah karya', 'products', '<a class="ghost glass" href="products.php">Semua karya</a>');
if ($err) echo '<p class="flash bad" role="alert">' . e($err['form'] ?? 'Ada isian yang perlu diperbaiki.') . '</p>';
?>
<form method="post" enctype="multipart/form-data" class="two wide-left"><?= csrf_field() ?>
<div><section class="panel glass"><h2>Teks</h2><div class="pairs">
<?php inp('title_id', 'Judul (Indonesia)', $p, $err, 'maxlength="140"'); inp('title_en', 'Judul (Inggris)', $p, $err, 'maxlength="140"');
inp('artist', 'Seniman', $p, $err, 'maxlength="120"'); inp('headline', 'Kata raksasa di belakang karya', $p, $err, 'maxlength="24" placeholder="mis. VERMEER"');
area('desc_id', 'Deskripsi (Indonesia)', $p, $err); area('desc_en', 'Deskripsi (Inggris)', $p, $err);
inp('medium_id', 'Bahan (Indonesia)', $p, $err, 'maxlength="120"'); inp('medium_en', 'Bahan (Inggris)', $p, $err, 'maxlength="120"');
inp('size', 'Ukuran', $p, $err, 'maxlength="60" placeholder="mis. 60 x 40 cm"'); inp('year', 'Tahun', $p, $err, 'maxlength="30"'); ?></div></section></div>
<div><section class="panel glass"><h2>Gambar</h2><label class="drop"><img data-preview src="<?= $p['image'] ? e(url($p['image'])) : '' ?>" alt=""<?= $p['image'] ? '' : ' hidden' ?>><span>Pilih gambar JPG, PNG, atau WebP, maksimal 8 MB</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><?php if (isset($err['image'])): ?><em><?= e($err['image']) ?></em><?php endif ?></section>
<section class="panel glass"><h2>Penjualan</h2><?php inp('price', 'Harga (rupiah)', $p, $err, 'inputmode="numeric"'); ?><div class="pairs"><?php inp('stock', 'Stok', $p, $err, 'inputmode="numeric"'); inp('sort', 'Urutan tampil', $p, $err, 'inputmode="numeric"'); ?></div>
<label class="tog"><span>Tampil di toko</span><input type="checkbox" name="active"<?= $p['active'] ? ' checked' : '' ?>><i></i></label><label class="tog"><span>Tampil di beranda<small>Tiga karya pertama yang dipakai</small></span><input type="checkbox" name="featured"<?= $p['featured'] ? ' checked' : '' ?>><i></i></label></section>
<button class="cta full">Simpan karya</button></div></form>
<?php admin_bottom();
