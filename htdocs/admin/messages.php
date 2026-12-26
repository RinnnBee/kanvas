<?php
require __DIR__ . '/_inc.php';
need_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    need_csrf();
    q('UPDATE messages SET is_read = 1 - is_read WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    redirect('admin/messages.php');
}
$rows = q('SELECT * FROM messages ORDER BY is_read, id DESC LIMIT 200')->fetchAll();
$subs = q('SELECT email, created_at FROM subscribers ORDER BY id DESC LIMIT 500')->fetchAll();
admin_top('Pesan', 'messages', '', count(array_filter($rows, fn($r) => !$r['is_read'])) . ' belum dibaca, ' . count($subs) . ' pelanggan newsletter');
?>
<div class="two wide-left fill"><section class="panel glass"><h2>Kotak masuk</h2><?php if (!$rows): ?><?= blank('mail', 'Belum ada pesan', 'Pesan dari halaman kontak masuk ke sini.') ?><?php endif ?>
<?php foreach ($rows as $m): ?><article class="msg<?= $m['is_read'] ? '' : ' unread' ?>"><header class="split"><span><b><?= e($m['name']) ?></b><small><a class="link" href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>, <?= tgl($m['created_at']) ?></small></span><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="ghost sm"><?= $m['is_read'] ? 'Tandai belum dibaca' : 'Tandai dibaca' ?></button></form></header><p><?= nl2br(e($m['message'])) ?></p></article><?php endforeach ?></section>
<section class="panel glass"><h2>Pelanggan newsletter</h2><?php if (!$subs): ?><?= blank('mail', 'Belum ada pelanggan', 'Email dari formulir newsletter terkumpul di sini.') ?><?php endif ?><ul class="rows plain"><?php foreach ($subs as $s): ?><li><div><span><?= e($s['email']) ?><small><?= tgl($s['created_at']) ?></small></span></div></li><?php endforeach ?></ul></section></div>
<?php admin_bottom();
