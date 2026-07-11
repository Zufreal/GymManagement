<?php
require_once __DIR__ . '/../config/database.php';
$page_title = $page_title ?? 'Gym Management';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title><?= htmlspecialchars($page_title) ?> | Gym Management</title>
<link href="<?= asset('vendor/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">
<link href="<?= asset('css/sb-admin-2.min.css') ?>" rel="stylesheet">
<link href="<?= asset('css/custom.css') ?>" rel="stylesheet">
<link href="<?= asset('vendor/datatables/dataTables.bootstrap4.min.css') ?>" rel="stylesheet">
<?php if (!empty($extra_css)) echo $extra_css; ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // Restore dark mode before paint to prevent flash
  if (localStorage.getItem('darkMode') === 'true') {
    document.documentElement.style.backgroundColor = '#1a1d23';
  }
</script>
</head>
<body id="page-top">
<script>
  // Apply dark mode class immediately
  if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
  }
</script>
<div id="wrapper">
