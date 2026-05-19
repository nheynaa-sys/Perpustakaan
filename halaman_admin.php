<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') { header("location:index.php"); exit; }

// Ambil data statistik dari DB
$tot_buku    = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM buku"))['n'];
$tot_anggota = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM user WHERE level='anggota'"))['n'];
$tot_pinjam  = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM peminjaman WHERE status_peminjaman='dipinjam'"))['n'];
$tot_lambat  = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM peminjaman WHERE status_peminjaman='dipinjam' AND tanggal_pengembalian < CURDATE()"))['n'];

// 5 peminjaman terbaru
$recent = mysqli_query($mysqli,
  "SELECT p.tanggal_peminjaman, p.status_peminjaman, u.nama_lengkap, b.judul_buku
   FROM peminjaman p
   LEFT JOIN user u ON p.id_user=u.id_user
   LEFT JOIN buku b ON p.id_buku=b.id_buku
   ORDER BY p.id_peminjaman DESC LIMIT 5");
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height:100vh">

  <?php $aktif='dashboard'; include 'sidebar.php'; ?>

  <div class="flex-fill p-4" style="margin-left:260px">

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="fw-bold mb-0">Dashboard</h4>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
      </div>
    </div>

    <div class="rounded-4 p-4 mb-4 text-white" style="background:#0f172a">
      <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:52px;height:52px;font-size:24px">
          <i class="bi bi-person-fill text-dark"></i>
        </div>
        <div>
          <h5 class="fw-bold mb-1">Selamat datang, Admin! 👋</h5>
          <p class="mb-0 opacity-75 small">Berikut ringkasan aktivitas perpustakaan hari ini.</p>
        </div>
      </div>
    </div>
 
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-warning-subtle d-inline-flex p-2 mb-3">
              <i class="bi bi-book fs-4 text-warning"></i>
            </div>
            <h3 class="fw-bold mb-0"><?= number_format($tot_buku) ?></h3>
            <p class="text-muted small mb-0">Total Koleksi Buku</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-primary-subtle d-inline-flex p-2 mb-3">
              <i class="bi bi-people fs-4 text-primary"></i>
            </div>
            <h3 class="fw-bold mb-0"><?= number_format($tot_anggota) ?></h3>
            <p class="text-muted small mb-0">Total Anggota</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-success-subtle d-inline-flex p-2 mb-3">
              <i class="bi bi-journal-arrow-up fs-4 text-success"></i>
            </div>
            <h3 class="fw-bold mb-0"><?= number_format($tot_pinjam) ?></h3>
            <p class="text-muted small mb-0">Sedang Dipinjam</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-danger-subtle d-inline-flex p-2 mb-3">
              <i class="bi bi-alarm fs-4 text-danger"></i>
            </div>
            <h3 class="fw-bold mb-0 <?= $tot_lambat>0?'text-danger':'' ?>"><?= number_format($tot_lambat) ?></h3>
            <p class="text-muted small mb-0">Terlambat Dikembalikan</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-warning"></i>Peminjaman Terbaru</h6>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="px-4 py-3 fw-semibold text-muted small text-uppercase" style="font-size:11px">Anggota</th>
                    <th class="py-3 fw-semibold text-muted small text-uppercase" style="font-size:11px">Buku</th>
                    <th class="py-3 fw-semibold text-muted small text-uppercase" style="font-size:11px">Tgl Pinjam</th>
                    <th class="py-3 fw-semibold text-muted small text-uppercase" style="font-size:11px">Status</th>
                  </tr>
                </thead>
                <tbody>
                <?php if(!$recent || mysqli_num_rows($recent)==0): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada peminjaman</td></tr>
                <?php else: while($r=mysqli_fetch_assoc($recent)):
                  $badge = $r['status_peminjaman']==='dikembalikan' ? 'bg-success' : 'bg-primary';
                  $lbl   = $r['status_peminjaman']==='dikembalikan' ? 'Kembali' : 'Dipinjam';
                  $bln   = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
                  [$y,$m,$d] = explode('-',$r['tanggal_peminjaman']);
                  $tgl = "$d {$bln[(int)$m]} $y";
                ?>
                <tr>
                  <td class="px-4"><?= htmlspecialchars($r['nama_lengkap']??'-') ?></td>
                  <td class="fw-semibold" style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                    <?= htmlspecialchars($r['judul_buku']??'-') ?>
                  </td>
                  <td class="text-muted small"><?= $tgl ?></td>
                  <td><span class="badge rounded-pill <?= $badge ?>"><?= $lbl ?></span></td>
                </tr>
                <?php endwhile; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer bg-white border-0 pb-3 px-4">
            <a href="peminjaman.php" class="btn btn-sm btn-outline-warning fw-semibold rounded-3">
              Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
            <h6 class="fw-bold mb-0">Aksi Cepat</h6>
          </div>
          <div class="card-body d-flex flex-column gap-2 pt-3">
            <a href="katalog_buku.php" class="btn btn-light text-start fw-semibold d-flex align-items-center justify-content-between rounded-3">
              <span><i class="bi bi-book me-2 text-warning"></i>Katalog Buku</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
            <a href="data_anggota.php" class="btn btn-light text-start fw-semibold d-flex align-items-center justify-content-between rounded-3">
              <span><i class="bi bi-people me-2 text-primary"></i>Data Anggota</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
            <a href="peminjaman.php" class="btn btn-light text-start fw-semibold d-flex align-items-center justify-content-between rounded-3">
              <span><i class="bi bi-arrow-left-right me-2 text-success"></i>Peminjaman</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
            <?php if($tot_lambat > 0): ?>
            <div class="alert alert-danger rounded-3 py-2 px-3 mb-0">
              <i class="bi bi-alarm-fill me-2"></i>
              <small class="fw-semibold"><?= $tot_lambat ?> buku terlambat dikembalikan!</small>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>