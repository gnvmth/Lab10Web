<!-- template/sidebar.php -->
<nav>
<h3>Menu</h3>
<a href="<?= e(BASE_URL) ?>artikel/index"<?= ($module ?? "") === "artikel" ? ' class="active"' : '' ?>>Daftar Artikel</a>
<a href="<?= e(BASE_URL) ?>artikel/tambah">Tambah Artikel</a>
<a href="<?= e(BASE_URL) ?>kategori/index"<?= ($module ?? "") === "kategori" ? ' class="active"' : '' ?>>Kategori</a>
<a href="<?= e(BASE_URL) ?>user/index"<?= ($module ?? "") === "user" ? ' class="active"' : '' ?>>Pengguna</a>
</nav>
