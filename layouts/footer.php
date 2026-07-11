</div><!-- /.container-fluid -->
</div><!-- /#content -->
<footer class="sticky-footer bg-white">
  <div class="container my-auto"><div class="copyright text-center my-auto"><span>&copy; Gym Management System <?= date('Y') ?></span></div></div>
</footer>
</div><!-- /#content-wrapper -->
</div><!-- /#wrapper -->
<a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>
<script src="<?= asset('vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('vendor/jquery-easing/jquery.easing.min.js') ?>"></script>
<script src="<?= asset('js/sb-admin-2.min.js') ?>"></script>
<script src="<?= asset('vendor/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= asset('vendor/datatables/dataTables.bootstrap4.min.js') ?>"></script>
<script>
$(document).ready(function(){ $('.datatable').DataTable(); });

// SweetAlert2: Delete confirmation
$(document).on('click', '.btn-delete', function(e) {
  e.preventDefault();
  var url = $(this).attr('href');
  Swal.fire({
    title: 'Yakin ingin menghapus?',
    text: 'Data yang dihapus tidak bisa dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e74a3b',
    cancelButtonColor: '#858796',
    confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus!',
    cancelButtonText: 'Batal',
    reverseButtons: true,
    customClass: {
      popup: 'animated fadeInDown'
    }
  }).then(function(result) {
    if (result.isConfirmed) {
      window.location.href = url;
    }
  });
});
</script>

<?php
// SweetAlert2: Flash messages
if (isset($_SESSION['swal_success'])) {
    $msg = htmlspecialchars($_SESSION['swal_success'], ENT_QUOTES);
    unset($_SESSION['swal_success']);
    echo "<script>
    Swal.fire({
      icon: 'success',
      title: 'Berhasil!',
      text: '{$msg}',
      showConfirmButton: false,
      timer: 2000,
      timerProgressBar: true,
      customClass: { popup: 'animated fadeInDown' }
    });
    </script>";
}
if (isset($_SESSION['swal_error'])) {
    $msg = htmlspecialchars($_SESSION['swal_error'], ENT_QUOTES);
    unset($_SESSION['swal_error']);
    echo "<script>
    Swal.fire({
      icon: 'error',
      title: 'Gagal!',
      text: '{$msg}',
      confirmButtonColor: '#4e73df'
    });
    </script>";
}
if (isset($_SESSION['swal_info'])) {
    $msg = htmlspecialchars($_SESSION['swal_info'], ENT_QUOTES);
    unset($_SESSION['swal_info']);
    echo "<script>
    Swal.fire({
      icon: 'info',
      title: 'Info',
      text: '{$msg}',
      confirmButtonColor: '#4e73df'
    });
    </script>";
}
?>

<script>
// Dark Mode Toggle Logic
document.addEventListener('DOMContentLoaded', function() {
  const toggleBtn = document.getElementById('darkModeToggle');
  const icon = toggleBtn ? toggleBtn.querySelector('i') : null;
  
  function updateChartColors(isDark) {
    if (typeof Chart !== 'undefined') {
      Chart.defaults.global.defaultFontColor = isDark ? '#a0a3b1' : '#858796';
      if (Chart.defaults.scale && Chart.defaults.scale.gridLines) {
        Chart.defaults.scale.gridLines.color = isDark ? '#3a3d45' : '#eaecf4';
        Chart.defaults.scale.gridLines.zeroLineColor = isDark ? '#3a3d45' : '#eaecf4';
      }
      
      // Update all existing charts
      for (let id in Chart.instances) {
        let chart = Chart.instances[id];
        if (chart.options.scales) {
          if (chart.options.scales.xAxes) {
            chart.options.scales.xAxes.forEach(x => {
              if (x.gridLines) {
                x.gridLines.color = isDark ? '#3a3d45' : '#eaecf4';
                x.gridLines.zeroLineColor = isDark ? '#3a3d45' : '#eaecf4';
              }
            });
          }
          if (chart.options.scales.yAxes) {
            chart.options.scales.yAxes.forEach(y => {
              if (y.gridLines) {
                y.gridLines.color = isDark ? '#3a3d45' : '#eaecf4';
                y.gridLines.zeroLineColor = isDark ? '#3a3d45' : '#eaecf4';
              }
            });
          }
        }
        chart.update();
      }
    }
  }

  function applyDarkModeState() {
    const isDark = document.body.classList.contains('dark-mode');
    if (icon) {
      if (isDark) {
        icon.classList.remove('fa-moon');
        icon.classList.add('fa-sun');
      } else {
        icon.classList.remove('fa-sun');
        icon.classList.add('fa-moon');
      }
    }
    updateChartColors(isDark);
  }

  applyDarkModeState();

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function() {
      document.body.classList.toggle('dark-mode');
      const isDark = document.body.classList.contains('dark-mode');
      localStorage.setItem('darkMode', isDark);
      applyDarkModeState();
    });
  }
});
</script>
<?php if (!empty($extra_js)) echo $extra_js; ?>
</body></html>
