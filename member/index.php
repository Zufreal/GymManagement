<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir', 'owner']);
$page_title = 'Member';
$q = trim($_GET['q'] ?? '');
$where = '';
$params = [];
$types = '';
if ($q !== '') {
    $where = "WHERE m.nama_lengkap LIKE ? OR m.kode_member LIKE ? OR m.nomor_hp LIKE ?";
    $like = "%$q%";
    $params = [$like, $like, $like];
    $types = 'sss';
}
$sql = "SELECT m.*, ms.nama_paket FROM member m LEFT JOIN membership ms ON m.membership_id=ms.id_membership $where ORDER BY m.id_member DESC";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result();
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Data Member</h1>
<div class="card shadow mb-4">
  <div class="card-header py-3 d-flex justify-content-between align-items-center">
    <h6 class="m-0 font-weight-bold text-primary">Daftar Member</h6>
    <div>
      <?php if(in_array($current_user['role'], ['admin', 'kasir'])): ?>
      <button type="button" class="btn btn-sm btn-success mr-2" data-toggle="modal" data-target="#importModal"><i class="fas fa-file-import"></i> Import DOCX</button>
      <a href="create.php" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Tambah</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <form class="form-inline mb-3" method="get">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control mr-2" placeholder="Cari nama / kode / no HP">
      <button class="btn btn-outline-primary">Cari</button>
      <?php if ($q): ?><a href="index.php" class="btn btn-link">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive"><table class="table table-bordered datatable">
      <thead><tr><th>Kode</th><th>Nama</th><th>JK</th><th>No HP</th><th>Membership</th><th>Berakhir</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php while ($r = $rows->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($r['kode_member']) ?></td>
          <td><?= htmlspecialchars($r['nama_lengkap']) ?></td>
          <td><?= $r['jenis_kelamin'] ?></td>
          <td><?= htmlspecialchars($r['nomor_hp']) ?></td>
          <td><?= htmlspecialchars($r['nama_paket'] ?? '-') ?></td>
          <td><?= $r['tanggal_berakhir'] ?? '-' ?></td>
          <td><span class="badge badge-<?= $r['status']==='aktif'?'success':'secondary' ?>"><?= $r['status'] ?></span></td>
          <td>
            <a class="btn btn-sm btn-primary" href="export_docx.php?id=<?= $r['id_member'] ?>" title="Export DOCX"><i class="fas fa-file-word"></i></a>
            <?php if(in_array($current_user['role'], ['admin', 'kasir'])): ?>
            <a class="btn btn-sm btn-info" href="edit.php?id=<?= $r['id_member'] ?>" title="Edit"><i class="fas fa-edit"></i></a>
            <a class="btn btn-sm btn-danger btn-delete" href="delete.php?id=<?= $r['id_member'] ?>" title="Hapus"><i class="fas fa-trash"></i></a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table></div>
  </div>
  </div>
</div>

<!-- Modal Import -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="import_docx.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <div class="modal-header">
          <h5 class="modal-title" id="importModalLabel">Import Data Member (DOCX)</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Pilih File DOCX</label>
            <input type="file" name="file" class="form-control-file" accept=".docx" required>
            <small class="text-muted mt-2 d-block">Pastikan file DOCX berisi tabel dengan urutan kolom: Kode Member, Nama Lengkap, Jenis Kelamin (L/P), Nomor HP, Alamat.</small>
            <a href="<?= base_url('contoh_import_member.docx') ?>" class="btn btn-sm btn-outline-info mt-2" download><i class="fas fa-download"></i> Unduh Contoh Format</a>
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

<?php include __DIR__ . '/../layouts/footer.php'; ?>
