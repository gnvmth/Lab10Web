<?php
// module/artikel/index.php - Daftar artikel
$db = new Database();
$rows = $db->query(
    "SELECT a.id, a.judul, a.status, a.tag, a.created_at, k.nama AS kategori
       FROM artikel a LEFT JOIN kategori k ON k.id = a.kategori_id
      ORDER BY a.id DESC"
);
?>
<h2>Daftar Artikel</h2>
<p><a class="btn" href="<?= e(BASE_URL) ?>artikel/tambah">+ Tambah Artikel</a></p>
<table class="data">
<tr><th>No</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Tag</th><th>Aksi</th></tr>
<?php if (!$rows): ?>
<tr><td colspan="6">Belum ada artikel.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $i => $r): ?>
<tr>
  <td><?= $i + 1 ?></td>
  <td><?= e($r["judul"]) ?></td>
  <td><?= e($r["kategori"] ?? "-") ?></td>
  <td><span class="badge badge-<?= e($r["status"]) ?>"><?= e($r["status"]) ?></span></td>
  <td><?= e($r["tag"]) ?></td>
  <td>
    <a class="btn btn-warn btn-small" href="<?= e(BASE_URL) ?>artikel/ubah?id=<?= (int)$r["id"] ?>">Ubah</a>
    <form class="inline" method="post" action="<?= e(BASE_URL) ?>artikel/hapus"
          onsubmit="return confirm('Hapus artikel ini?');">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">
      <button class="btn-danger btn-small" type="submit">Hapus</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</table>
