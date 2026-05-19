<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') { header("location:index.php"); exit; }

// PROSES KEMBALIKAN
if(isset($_GET['kembalikan'])){
  $id = (int)$_GET['kembalikan'];
  $tgl_kembali_aktual = date('Y-m-d');

  // Ambil data peminjaman untuk hitung denda
  $pinjam = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT * FROM peminjaman WHERE id_peminjaman=$id LIMIT 1"));
  if($pinjam){
    $tgl_harus_kembali = $pinjam['tanggal_pengembalian'];
    $terlambat = (int)floor((strtotime($tgl_kembali_aktual) - strtotime($tgl_harus_kembali)) / 86400);
    $denda = $terlambat > 0 ? $terlambat * 1000 : 0; // Rp1.000/hari

    // Update status peminjaman
    mysqli_query($mysqli,"UPDATE peminjaman SET status_peminjaman='dikembalikan', tanggal_pengembalian='$tgl_kembali_aktual' WHERE id_peminjaman=$id");

    // Catat denda jika ada
    if($denda > 0){
      $id_user = (int)$pinjam['id_user'];
      mysqli_query($mysqli,"INSERT INTO denda (id_peminjaman, id_user, jumlah_denda, hari_terlambat, status_denda, tanggal_denda)
        VALUES ($id, $id_user, $denda, $terlambat, 'belum_lunas', '$tgl_kembali_aktual')");
      header("location:pengembalian.php?pesan=kembali_denda&denda=".number_format($denda,0,',','.')); exit;
    }
  }
  header("location:pengembalian.php?pesan=kembali"); exit;
}

$cari  = trim($_GET['cari'] ?? '');
$fstat = trim($_GET['status'] ?? 'dipinjam');
$sc = mysqli_real_escape_string($mysqli, $cari);
$ss = mysqli_real_escape_string($mysqli, $fstat);

$where = "WHERE 1=1";
if($cari)  $where .= " AND (u.nama_lengkap LIKE '%$sc%' OR b.judul_buku LIKE '%$sc%')";
if($fstat) $where .= " AND p.status_peminjaman='$ss'";

$pp = 10; $hal = max(1,(int)($_GET['hal']??1)); $off = ($hal-1)*$pp;
$join = "FROM peminjaman p LEFT JOIN user u ON p.id_user=u.id_user LEFT JOIN buku b ON p.id_buku=b.id_buku";
$total = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n $join $where"))['n'];
$tpg = max(1,(int)ceil($total/$pp));
$rows = mysqli_query($mysqli,"SELECT p.*, u.nama_lengkap, u.username, b.judul_buku, b.penulis $join $where ORDER BY p.id_peminjaman DESC LIMIT $pp OFFSET $off");


$st = mysqli_fetch_assoc(mysqli_query($mysqli,
  "SELECT
    SUM(status_peminjaman='dipinjam') dip,
    SUM(status_peminjaman='dikembalikan') kem,
    SUM(status_peminjaman='dipinjam' AND tanggal_pengembalian < CURDATE()) tlb,
    SUM(status_peminjaman='dipinjam' AND DATE(tanggal_pengembalian) = CURDATE()) hini
   FROM peminjaman"));


function tglP($d){if(!$d||$d=='0000-00-00')return'—';$b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];[$y,$m,$dd]=explode('-',$d);return"$dd {$b[(int)$m]} $y";}
function sisaP($d){if(!$d||$d=='0000-00-00')return 9999;return(int)round((strtotime($d)-strtotime(date('Y-m-d')))/86400);}
$qp = http_build_query(array_filter(['cari'=>$cari,'status'=>$fstat]));
$bu = 'pengembalian.php?'.($qp?"$qp&":'');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengembalian · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height:100vh">
  <?php $aktif='pengembalian'; include 'sidebar.php'; ?>

  <div class="flex-fill p-4" style="margin-left:260px">

  
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-arrow-return-left me-2 text-warning"></i>Pengembalian Buku</h4>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
      </div>
    </div>

    <?php if(isset($_GET['pesan'])): ?>
      <?php if($_GET['pesan']==='kembali'): ?>
      <div class="alert alert-success alert-dismissible d-flex gap-2 align-items-center rounded-3">
        <i class="bi bi-check-circle-fill"></i>
        <small class="fw-semibold">Buku berhasil dikembalikan tanpa denda!</small>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
      <?php elseif($_GET['pesan']==='kembali_denda'): ?>
      <div class="alert alert-warning alert-dismissible d-flex gap-2 align-items-center rounded-3">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <small class="fw-semibold">Buku dikembalikan dengan denda <strong>Rp <?= htmlspecialchars($_GET['denda']??'0') ?></strong> — silakan cek halaman Denda.</small>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-warning-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-journal-arrow-up fs-5 text-warning"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $st['dip'] ?></h4>
            <small class="text-muted">Sedang Dipinjam</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-success-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-journal-check fs-5 text-success"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $st['kem'] ?></h4>
            <small class="text-muted">Sudah Dikembalikan</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 <?= $st['tlb']>0?'border border-danger':'' ?>">
          <div class="card-body">
            <div class="rounded-3 bg-danger-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-alarm-fill fs-5 text-danger"></i>
            </div>
            <h4 class="fw-bold mb-0 <?= $st['tlb']>0?'text-danger':'' ?>"><?= $st['tlb'] ?></h4>
            <small class="text-muted">Terlambat</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 <?= $st['hini']>0?'border border-warning':'' ?>">
          <div class="card-body">
            <div class="rounded-3 bg-info-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-calendar-check fs-5 text-info"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $st['hini'] ?></h4>
            <small class="text-muted">Jatuh Tempo Hari Ini</small>
          </div>
        </div>
      </div>
    </div>

    <!-- Toolbar -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
      <div class="card-body">
        <form method="GET" action="pengembalian.php" class="d-flex gap-2 flex-wrap align-items-center">
          <div class="input-group" style="max-width:300px">
            <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="cari" class="form-control" placeholder="Cari anggota atau judul buku…" value="<?= htmlspecialchars($cari) ?>">
          </div>
          <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
            <option value="dipinjam"     <?= $fstat==='dipinjam'    ?'selected':'' ?>>Sedang Dipinjam</option>
            <option value="dikembalikan" <?= $fstat==='dikembalikan'?'selected':'' ?>>Sudah Dikembalikan</option>
          </select>
          <button type="submit" class="btn btn-warning fw-semibold rounded-3">
            <i class="bi bi-funnel me-1"></i>Filter
          </button>
          <?php if($cari||$fstat!=='dipinjam'): ?>
          <a href="pengembalian.php" class="btn btn-light rounded-3">Reset</a>
          <?php endif; ?>
          <span class="ms-auto text-muted small"><?= $total ?> data ditemukan</span>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="px-4 py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">#</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Anggota</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Buku</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Tgl Pinjam</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Jatuh Tempo</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Sisa / Denda</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Status</th>
                <th class="py-3 fw-semibold text-muted text-uppercase text-center" style="font-size:11px">Aksi</th>
              </tr>
            </thead>
            <tbody>
            <?php
            $no = ($hal-1)*$pp;
            if(!$rows || mysqli_num_rows($rows)==0):
            ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">
              <i class="bi bi-journal-x display-6 d-block mb-2 opacity-25"></i>
              <strong>Tidak ada data ditemukan</strong>
            </td></tr>
            <?php else: while($r = mysqli_fetch_assoc($rows)):
              $no++;
              $sisa = sisaP($r['tanggal_pengembalian']);
              $sudahKembali = $r['status_peminjaman'] === 'dikembalikan';

              if($sudahKembali){
                $badge='bg-success'; $lbl='Dikembalikan'; $rowClass='';
              } elseif($sisa < 0){
                $badge='bg-danger'; $lbl='Terlambat'; $rowClass='table-danger';
              } elseif($sisa == 0){
                $badge='bg-warning text-dark'; $lbl='Jatuh Tempo'; $rowClass='table-warning';
              } else {
                $badge='bg-primary'; $lbl='Dipinjam'; $rowClass='';
              }
            ?>
            <tr class="<?= $rowClass ?>">
              <td class="px-4 text-muted fw-semibold" style="font-size:12px"><?= str_pad($no,3,'0',STR_PAD_LEFT) ?></td>
              <td>
                <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($r['nama_lengkap']??'-') ?></div>
                <small class="text-muted">@<?= htmlspecialchars($r['username']??'') ?></small>
              </td>
              <td>
                <div class="fw-semibold" style="font-size:13px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= htmlspecialchars($r['judul_buku']??'-') ?>
                </div>
                <small class="text-muted"><?= htmlspecialchars($r['penulis']??'') ?></small>
              </td>
              <td style="font-size:12px"><?= tglP($r['tanggal_peminjaman']) ?></td>
              <td style="font-size:12px"><?= tglP($r['tanggal_pengembalian']) ?></td>
              <td>
                <?php if($sudahKembali): ?>
                  <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Selesai</span>
                <?php elseif($sisa < 0): ?>
                  <span class="badge bg-danger rounded-pill"><?= abs($sisa) ?> hari terlambat</span>
                  <div class="text-danger small fw-bold mt-1">Denda: Rp <?= number_format(abs($sisa)*1000,0,',','.') ?></div>
                <?php elseif($sisa == 0): ?>
                  <span class="badge bg-warning text-dark rounded-pill">Hari ini!</span>
                <?php else: ?>
                  <span class="badge bg-light text-dark border rounded-pill"><?= $sisa ?> hari lagi</span>
                <?php endif; ?>
              </td>
              <td><span class="badge rounded-pill <?= $badge ?>"><?= $lbl ?></span></td>
              <td class="text-center">
                <?php if(!$sudahKembali): ?>
                <a href="pengembalian.php?kembalikan=<?= $r['id_peminjaman'] ?>"
                   class="btn btn-sm btn-success rounded-3 fw-semibold"
                   onclick="return confirm('Konfirmasi pengembalian buku ini sekarang?')">
                  <i class="bi bi-arrow-return-left me-1"></i>Kembalikan
                </a>
                <?php else: ?>
                <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    
      <?php if($tpg > 1): ?>
      <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center px-4 pb-3">
        <small class="text-muted">Halaman <?= $hal ?> dari <?= $tpg ?></small>
        <nav>
          <ul class="pagination pagination-sm mb-0 gap-1">
            <?php if($hal > 1): ?>
            <li class="page-item"><a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $hal-1 ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php endif; ?>
            <?php for($i=max(1,$hal-2);$i<=min($tpg,$hal+2);$i++): ?>
            <li class="page-item <?= $i==$hal?'active':'' ?>">
              <a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $i ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
            <?php if($hal < $tpg): ?>
            <li class="page-item"><a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $hal+1 ?>"><i class="bi bi-chevron-right"></i></a></li>
            <?php endif; ?>
          </ul>
        </nav>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>