<?php
require __DIR__ . '/_inc.php';
need_login();
$month = date('Y-m-01');
$rev = (int) q("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('paid','shipped','done') AND retur <> 'refunded' AND created_at >= ?", [$month])->fetchColumn();
$cnt = (int) q("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled' AND created_at >= ?", [$month])->fetchColumn();
$new = (int) q("SELECT COUNT(*) FROM orders WHERE status = 'paid'")->fetchColumn();
$subs = (int) q('SELECT COUNT(*) FROM subscribers')->fetchColumn();
$raw = q("SELECT DATE(created_at) d, SUM(total) v, COUNT(*) n FROM orders WHERE status <> 'cancelled' AND created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d")->fetchAll(PDO::FETCH_UNIQUE);
$days = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[$d] = [(int) ($raw[$d]['v'] ?? 0), (int) ($raw[$d]['n'] ?? 0)]; }
$max = max(array_column($days, 0));
$recent = q('SELECT id, code, name, total, status, retur, created_at FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
$by = q('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$all = array_sum($by);
$ret = (int) q("SELECT COUNT(*) FROM orders WHERE retur <> ''")->fetchColumn();
$arts = q('SELECT id, title_id, image, stock FROM products WHERE active = 1 ORDER BY stock, sort LIMIT 8')->fetchAll();
$msgs = q('SELECT name, message, is_read, created_at FROM messages ORDER BY is_read, id DESC LIMIT 4')->fetchAll();
$steps = $all ? [] : [
    ['settings.php', 'Ganti nama toko', 'Nama ini tampil di toko dan panel admin.', setting('shop_name') !== 'Kanvas & Kala'],
    ['settings.php', 'Isi kontak asli', 'Email, telepon, dan alamat masih contoh.', setting('email') !== 'halo@kanvaskala.test' && setting('phone') !== '0800 0000 0000'],
    ['products.php', 'Siapkan karya', 'Tambahkan karya yang akan tampil di toko.', (bool) $arts],
    [url('shop.php'), 'Coba pesan dari toko', 'Pembayarannya simulasi, jadi aman dicoba.', false],
];
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w')];
$bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][date('n') - 1];
admin_top('Ringkasan', 'index', '<a class="cta" href="product.php">Tambah karya</a>', $hari . ', ' . date('j') . ' ' . $bulan . ' ' . date('Y'));
?>
<section class="tiles" aria-label="Angka utama bulan ini">
  <div class="tile glass"><span>Pemasukan bulan ini</span><strong><?= rupiah($rev) ?></strong><small>Sudah dibayar, tanpa yang diretur</small></div>
  <a class="tile glass" href="orders.php"><span>Pesanan bulan ini</span><strong><?= $cnt ?></strong><small>Tidak termasuk yang batal</small></a>
  <a class="tile glass" href="orders.php?status=paid"><span>Perlu dikirim</span><strong><?= $new ?></strong><small>Sudah dibayar, belum dikirim</small></a>
  <a class="tile glass" href="messages.php"><span>Pelanggan newsletter</span><strong><?= $subs ?></strong><small>Total email terdaftar</small></a>
</section>
<div class="dash fill">
  <?php if ($steps): ?><section class="panel glass d-chart"><h2>Siapkan tokomu</h2>
    <ol class="steps"><?php foreach ($steps as $i => [$to, $t, $m, $ok]): ?><li><a href="<?= e($to) ?>"<?= $ok ? ' class="ok"' : '' ?>><i aria-hidden="true"><?= $ok ? '✓' : $i + 1 ?></i><span><b><?= $t ?></b><small><?= $ok ? 'Sudah selesai' : $m ?></small></span></a></li><?php endforeach ?></ol>
  </section><?php else: ?><section class="panel glass d-chart">
    <h2>Nilai pesanan, 14 hari terakhir</h2>
    <div class="chart" role="img" aria-label="<?= $max ? 'Grafik batang nilai pesanan per hari. Angka lengkap ada di tabel di bawahnya.' : 'Belum ada pesanan dalam 14 hari terakhir.' ?>">
      <?php if ($max): ?><span class="peak"><?= rupiah($max) ?></span><?php else: ?><p class="chart-none">Belum ada pesanan dalam 14 hari terakhir.</p><?php endif ?>
      <?php foreach ($days as $d => [$v, $n]): ?><div class="col"<?= $max ? ' tabindex="0"' : '' ?> data-tip="<?= date('d/m', strtotime($d)) ?>: <?= rupiah($v) ?>, <?= $n ?> pesanan"><i style="height:<?= $max ? round($v / $max * 100, 1) : 0 ?>%"></i><small><?= date('d', strtotime($d)) ?></small></div><?php endforeach ?>
    </div>
    <?php if ($max): ?><details><summary>Lihat sebagai tabel</summary><table><thead><tr><th>Tanggal</th><th class="r">Pesanan</th><th class="r">Nilai</th></tr></thead><tbody><?php foreach (array_reverse($days) as $d => [$v, $n]): ?><tr><td><?= date('d/m/Y', strtotime($d)) ?></td><td class="r"><?= $n ?></td><td class="r"><?= rupiah($v) ?></td></tr><?php endforeach ?></tbody></table></details><?php endif ?>
  </section><?php endif ?>
  <section class="panel glass d-status"><h2>Status pesanan</h2>
    <ul class="meter"><?php foreach (STATUS + ['retur' => 'Retur'] as $k => $l): $n = $k === 'retur' ? $ret : (int) ($by[$k] ?? 0); ?><li><a href="orders.php?status=<?= $k ?>"><span class="dot <?= $k ?>"><?= $l ?></span><b><?= $n ?></b><i><u style="width:<?= $all ? round($n / $all * 100, 1) : 0 ?>%"></u></i></a></li><?php endforeach ?></ul>
  </section>
  <section class="panel glass d-a"><header class="ph"><h2>Pesanan terbaru</h2><?php if ($recent): ?><a class="link" href="orders.php">Lihat semua</a><?php endif ?></header>
    <?php if (!$recent): echo blank('orders', 'Belum ada pesanan', 'Pesanan dari toko langsung muncul di sini.'); else: ?>
    <ul class="rows"><?php foreach (array_slice($recent, 0, 4) as $o): ?><li><a href="order.php?id=<?= $o['id'] ?>"><span><b><?= e($o['name']) ?></b><small><?= e($o['code']) ?></small></span><span class="end"><b><?= rupiah($o['total']) ?></b><?= pill($o['status'], $o['retur']) ?></span></a></li><?php endforeach ?></ul><?php endif ?>
  </section>
  <section class="panel glass d-b"><header class="ph"><h2>Stok karya</h2><a class="link" href="products.php">Kelola</a></header>
    <?php if (!$arts): echo blank('art', 'Belum ada karya di toko', 'Tambahkan karya pertamamu.'); else: ?>
    <ul class="stock"><?php foreach ($arts as $p): ?><li><a href="product.php?id=<?= $p['id'] ?>" title="<?= e($p['title_id']) ?>"><img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['title_id']) ?>"><small<?= $p['stock'] <= 9 ? ' class="low"' : '' ?>><?= $p['stock'] > 0 ? 'Sisa ' . $p['stock'] : 'Habis' ?></small></a></li><?php endforeach ?></ul><?php endif ?>
  </section>
  <section class="panel glass d-c"><header class="ph"><h2>Pesan masuk</h2><?php if ($msgs): ?><a class="link" href="messages.php">Lihat semua</a><?php endif ?></header>
    <?php if (!$msgs): echo blank('mail', 'Belum ada pesan', 'Pesan dari halaman kontak masuk ke sini.'); else: ?>
    <ul class="rows"><?php foreach ($msgs as $m): ?><li><a href="messages.php"><span class="clip"><b><?= e($m['name']) ?></b><small><?= e($m['message']) ?></small></span><?php if (!$m['is_read']): ?><span class="end"><span class="pill new">Baru</span></span><?php endif ?></a></li><?php endforeach ?></ul><?php endif ?>
  </section>
</div>
<?php admin_bottom();
