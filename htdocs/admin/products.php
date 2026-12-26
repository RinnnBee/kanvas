<?php
require __DIR__ . '/_inc.php';
need_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    need_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (post('do') === 'toggle') q('UPDATE products SET active = 1 - active WHERE id = ?', [$id]);
    if (post('do') === 'delete' && ($img = q('SELECT image FROM products WHERE id = ?', [$id])->fetchColumn())) {
        q('DELETE FROM products WHERE id = ?', [$id]);
        if (str_starts_with($img, 'uploads/') && !q('SELECT COUNT(*) FROM products WHERE image = ?', [$img])->fetchColumn()) @unlink(__DIR__ . '/../uploads/' . basename($img));
        flash('Karya dihapus.');
    }
    redirect('admin/products.php');
}
$rows = q('SELECT * FROM products ORDER BY sort, id')->fetchAll();
admin_top('Karya', 'products', '<a class="cta" href="product.php">Tambah karya</a>', count($rows) . ' karya, ' . count(array_filter($rows, fn($r) => $r['active'])) . ' tampil di toko');
?>
<?php if (!$rows): ?><section class="panel glass fill"><?= blank('art', 'Belum ada karya', 'Karya yang kamu tambahkan langsung tampil di toko.', '<a class="ghost sm" href="product.php">Tambah karya</a>') ?></section><?php endif ?>
<div class="grid"><?php foreach ($rows as $p): ?>
<article class="art glass<?= $p['active'] ? '' : ' off' ?>">
  <a class="thumb" href="product.php?id=<?= $p['id'] ?>"><img src="<?= e(url($p['image'])) ?>" alt="" loading="lazy"><?php if ($p['featured']): ?><span class="tagx">Di beranda</span><?php endif ?></a>
  <div class="art-in"><h2><a href="product.php?id=<?= $p['id'] ?>"><?= e($p['title_id']) ?></a></h2><p><?= e($p['artist']) ?></p><p class="split"><b><?= rupiah($p['price']) ?></b><span>Stok <?= $p['stock'] ?></span></p>
  <div class="split"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="switch" name="do" value="toggle" role="switch" aria-checked="<?= $p['active'] ? 'true' : 'false' ?>" aria-label="Tampilkan <?= e($p['title_id']) ?> di toko"><i></i></button></form>
  <form method="post" data-confirm="Hapus &quot;<?= e($p['title_id']) ?>&quot; selamanya? Pesanan lama tetap tersimpan."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="danger" name="do" value="delete">Hapus</button></form></div></div>
</article><?php endforeach ?></div>
<dialog class="glass" id="ask"><p></p><div class="split"><button class="ghost" value="no">Batal</button><button class="cta red" value="yes">Hapus</button></div></dialog>
<?php admin_bottom();
