<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM member WHERE id_member=?");
$stmt->bind_param('i',$id);
if($stmt->execute()) { $_SESSION['swal_success'] = 'Data member berhasil dihapus.'; }
else { $_SESSION['swal_error'] = 'Gagal menghapus data member.'; }
redirect('member/index.php');
