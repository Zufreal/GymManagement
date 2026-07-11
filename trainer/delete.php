<?php require_once __DIR__.'/../config/auth.php';
check_access(['admin']);
$id=(int)($_GET['id']??0); $stmt=$conn->prepare("DELETE FROM trainer WHERE id_trainer=?"); $stmt->bind_param('i',$id);
if($stmt->execute()) { $_SESSION['swal_success'] = 'Data trainer berhasil dihapus.'; }
else { $_SESSION['swal_error'] = 'Gagal menghapus data trainer.'; }
redirect('trainer/index.php');
