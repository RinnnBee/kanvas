<?php
require __DIR__ . '/_inc.php';
need_login();
$st = isset((STATUS + ['retur' => 1])[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$s = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
$w = []; $p = [];
if ($st === 'retur') $w[] = "retur <> ''";
elseif ($st) { $w[] = 'status = ?'; $p[] = $st; }
if ($s !== '') { $w[] = '(code LIKE ? OR name LIKE ? OR email LIKE ?)'; $like = '%' . addcslashes($s, '%_\\') . '%'; array_push($p, $like, $like, $like); }
$rows = q('SELECT * FROM orders' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT 200', $p)->fetchAll();
$by = q('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$ret = (int) q("SELECT COUNT(*) FROM orders WHERE retur <> ''")->fetchColumn();
$ask = (int) q("SELECT COUNT(*) FROM orders WHERE retur IN ('asked','approved')")->fetchColumn();
admin_top('Pesanan', 'orders', '', array_sum($by) . ' pesanan, ' . (int) ($by['paid'] ?? 0) . ' perlu dikirim' . ($ask ? ', ' . $ask . ' retur perlu diproses' : ''));
?>
<div class="tools"><nav class="seg glass" aria-label="Saring status"><a href="orders.php"<?= $st ? '' : ' aria-current="true"' ?>>Semua <small><?= array_sum($by) ?></small></a><?php foreach (STATUS as $k => $l): ?><a href="?status=<?= $k ?>"<?= $st === $k ? ' aria-current="true"' : '' ?>><?= $l ?> <small><?= (int) ($by[$k] ?? 0) ?></small></a><?php endforeach ?><a href="?status=retur"<?= $st === 'retur' ? ' aria-current="true"' : '' ?>>Retur <small><?= $ret ?></small></a></nav>
<form class="find"><?php if ($st): ?><input type="hidden" name="status" value="<?= $st ?>"><?php endif ?><input class="glass" type="search" name="q" value="<?= e($s) ?>" placeholder="Cari kode, nama, email" aria-label="Cari pesanan"></form></div>
<section class="panel glass flush fill">
<?php if (!$rows): ?><?= $s !== '' ? blank('orders', 'Tidak ketemu', 'Tidak ada pesanan yang cocok dengan pencarian itu.', '<a class="ghost sm" href="orders.php">Hapus pencarian</a>') : ($st === 'retur' ? blank('orders', 'Belum ada retur', 'Pengajuan retur dari pembeli akan muncul di sini.') : ($st ? blank('orders', 'Tidak ada pesanan ' . mb_strtolower(STATUS[$st]), 'Pesanan dengan status ini akan muncul di sini.') : blank('orders', 'Belum ada pesanan', 'Pesanan dari toko langsung muncul di sini.', '<a class="ghost sm" href="' . url() . '" target="_blank" rel="noopener">Lihat toko</a>'))) ?><?php else: ?>
<div class="scroll"><table><thead><tr><th>Kode</th><th>Pemesan</th><th>Tanggal</th><th>Cara bayar</th><th>Status</th><th class="r">Total</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr><td><a class="link" href="order.php?id=<?= $o['id'] ?>"><?= e($o['code']) ?></a></td><td><?= e($o['name']) ?><small><?= e($o['city']) ?></small></td><td><?= tgl($o['created_at']) ?></td><td><?= PAY_NAME[$o['pay_method']] ?? '-' ?></td><td><?= pill($o['status'], $o['retur']) ?></td><td class="r"><?= rupiah($o['total']) ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?></section>
<?php admin_bottom();
