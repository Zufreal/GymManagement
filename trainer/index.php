<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'owner']);
$page_title='Trainer';
$rows = $conn->query("SELECT * FROM trainer ORDER BY id_trainer DESC");
include __DIR__.'/../layouts/header.php';
include __DIR__.'/../layouts/sidebar.php';
include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Data Trainer</h1>
<div class="card shadow mb-4">
  <div class="card-header py-3 d-flex justify-content-between align-items-center">
    <h6 class="m-0 font-weight-bold text-primary">Daftar Trainer</h6>
    <div>
      <?php if ($current_user['role'] === 'admin'): ?>
      <button type="button" class="btn btn-sm btn-success mr-2" data-toggle="modal" data-target="#importModal"><i class="fas fa-file-import"></i> Import DOCX</button>
      <a href="create.php" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Tambah</a>
      <?php endif; ?>
    </div>
  </div>
<div class="card-body"><div class="table-responsive"><table class="table table-bordered datatable">
<thead><tr><th>Nama</th><th>Spesialisasi</th><th>No HP</th><th>Email</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= htmlspecialchars($r['nama_trainer']) ?></td><td><?= htmlspecialchars($r['spesialisasi']) ?></td><td><?= htmlspecialchars($r['nomor_hp']) ?></td><td><?= htmlspecialchars($r['email']) ?></td>
<td><span class="badge badge-<?= $r['status']==='aktif'?'success':'secondary' ?>"><?= $r['status'] ?></span></td>
<td>
  <a class="btn btn-sm btn-primary" href="export_docx.php?id=<?= $r['id_trainer'] ?>" title="Export DOCX"><i class="fas fa-file-word"></i></a>
  <?php if ($current_user['role'] === 'admin'): ?>
  <a class="btn btn-sm btn-info" href="edit.php?id=<?= $r['id_trainer'] ?>"><i class="fas fa-edit"></i></a>
  <a class="btn btn-sm btn-danger btn-delete" href="delete.php?id=<?= $r['id_trainer'] ?>"><i class="fas fa-trash"></i></a>
  <?php endif; ?>
</td></tr>
<?php endwhile;?></tbody></table></div></div></div>

<!-- Modal Import -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="import_docx.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <div class="modal-header">
          <h5 class="modal-title" id="importModalLabel">Import Data Trainer (DOCX)</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Pilih File DOCX</label>
            <input type="file" name="file" class="form-control-file" accept=".docx" required>
            <small class="text-muted mt-2 d-block">Pastikan file DOCX berisi tabel dengan urutan kolom: Nama, Spesialisasi, Nomor HP, Email.</small>
            <a href="<?= base_url('contoh_import_trainer.docx') ?>" class="btn btn-sm btn-outline-info mt-2" download><i class="fas fa-download"></i> Unduh Contoh Format</a>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__.'/../layouts/footer.php';?>
