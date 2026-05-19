<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') { header("location:index.php"); exit; }

// Auto-generate denda untuk yang terlambat (belum ada di tabel denda)
// (Opsional: bisa dinonaktifkan jika mau input manual saja)
$terlambat_list = mysqli_query($mysqli,
  "SELECT p.id_peminjaman, p.id_user, p.tanggal_pengembalian,
          DATEDIFF(CURDATE(), p.tanggal_pengembalian) AS hari_terlambat
   FROM peminjaman p
   WHERE p.status_peminjaman='dipinjam'
     AND p.tanggal_pengembalian < CURDATE()
     AND p.id_peminjaman NOT IN (SELECT id_peminjaman FROM denda)");
if($terlambat_list){
  while($tl = mysqli_fetch_assoc($terlambat_list)){
    $idp = (int)$tl['id_peminjaman'];
    $idu = (int)$tl['id_user'];
    $hari = (int)$tl['hari_terlambat'];
    $jumlah = $hari * 1000;
    mysqli_query($mysqli,"INSERT INTO denda (id_peminjaman, id_user, jumlah_denda, hari_terlambat, status_denda, tanggal_denda)
      VALUES ($idp, $idu, $jumlah, $hari, 'belum_lunas', '".date('Y-m-d')."')");
  }
}

// LUNAS
if(isset($_GET['lunas'])){
  $id = (int)$_GET['lunas'];
  mysqli_query($mysqli,"UPDATE denda SET status_denda='lunas', tanggal_lunas='".date('Y-m-d')."' WHERE id_denda=$id");
  header("location:denda.php?pesan=lunas"); exit;
}
// HAPUS
if(isset($_GET['hapus'])){
  $id = (int)$_GET['hapus'];
  mysqli_query($mysqli,"DELETE FROM denda WHERE id_denda=$id");
  header("location:denda.php?pesan=hapus"); exit;
}

// FILTER
$cari  = trim($_GET['cari'] ?? '');
$fstat = trim($_GET['status'] ?? '');
$sc = mysqli_real_escape_string($mysqli, $cari);
$ss = mysqli_real_escape_string($mysqli, $fstat);

$where = "WHERE 1=1";
if($cari)  $where .= " AND (u.nama_lengkap LIKE '%$sc%' OR b.judul_buku LIKE '%$sc%')";
if($fstat) $where .= " AND d.status_denda='$ss'";

// PAGINATION
$pp = 10; $hal = max(1,(int)($_GET['hal']??1)); $off = ($hal-1)*$pp;
$join = "FROM denda d
         LEFT JOIN peminjaman p ON d.id_peminjaman=p.id_peminjaman
         LEFT JOIN user u ON d.id_user=u.id_user
         LEFT JOIN buku b ON p.id_buku=b.id_buku";
$total = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n $join $where"))['n'];
$tpg = max(1,(int)ceil($total/$pp));
$rows = mysqli_query($mysqli,"SELECT d.*, u.nama_lengkap, u.username, b.judul_buku, p.tanggal_peminjaman, p.tanggal_pengembalian $join $where ORDER BY d.id_denda DESC LIMIT $pp OFFSET $off");

// STATS
$st = mysqli_fetch_assoc(mysqli_query($mysqli,
  "SELECT
    COUNT(*) total,
    SUM(status_denda='belum_lunas') belum,
    SUM(status_denda='lunas') lunas,
    SUM(CASE WHEN status_denda='belum_lunas' THEN jumlah_denda ELSE 0 END) total_tagihan,
    SUM(CASE WHEN status_denda='lunas' THEN jumlah_denda ELSE 0 END) total_terkumpul
   FROM denda"));

// HELPER
function tglD($d){if(!$d||$d=='0000-00-00'||$d==null)return'—';$b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];[$y,$m,$dd]=explode('-',$d);return"$dd {$b[(int)$m]} $y";}
$qp = http_build_query(array_filter(['cari'=>$cari,'status'=>$fstat]));
$bu = 'denda.php?'.($qp?"$qp&":'');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Denda · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height:100vh">
  <?php $aktif='denda'; include 'sidebar.php'; ?>

  <div class="flex-fill p-4" style="margin-left:260px">

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Manajemen Denda</h4>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
      </div>
      <div class="text-end">
        <small class="text-muted">Tarif denda: <span class="fw-bold text-danger">Rp 1.000 / hari</span></small>
      </div>
    </div>

    <?php $msgs=['lunas'=>['success','bi-check-circle-fill','Denda berhasil ditandai LUNAS!'],'hapus'=>['danger','bi-trash-fill','Data denda berhasil dihapus!']];
    if(isset($_GET['pesan'])&&isset($msgs[$_GET['pesan']])): [$tp,$ic,$tx]=$msgs[$_GET['pesan']]; ?>
    <div class="alert alert-<?=$tp?> alert-dismissible d-flex gap-2 align-items-center rounded-3">
      <i class="bi <?=$ic?>"></i>
      <small class="fw-semibold"><?=$tx?></small>
      <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
 
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-secondary-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-receipt fs-5 text-secondary"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $st['total'] ?></h4>
            <small class="text-muted">Total Kasus Denda</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 <?= $st['belum']>0?'border border-danger':'' ?>">
          <div class="card-body">
            <div class="rounded-3 bg-danger-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-clock-history fs-5 text-danger"></i>
            </div>
            <h4 class="fw-bold mb-0 <?= $st['belum']>0?'text-danger':'' ?>"><?= $st['belum'] ?></h4>
            <small class="text-muted">Belum Lunas</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-danger-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-cash-coin fs-5 text-danger"></i>
            </div>
            <h4 class="fw-bold mb-0 text-danger" style="font-size:18px">Rp <?= number_format((int)($st['total_tagihan']??0),0,',','.') ?></h4>
            <small class="text-muted">Total Tagihan</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body">
            <div class="rounded-3 bg-success-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-piggy-bank-fill fs-5 text-success"></i>
            </div>
            <h4 class="fw-bold mb-0 text-success" style="font-size:18px">Rp <?= number_format((int)($st['total_terkumpul']??0),0,',','.') ?></h4>
            <small class="text-muted">Total Terkumpul</small>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-3">
      <div class="card-body">
        <form method="GET" action="denda.php" class="d-flex gap-2 flex-wrap align-items-center">
          <div class="input-group" style="max-width:300px">
            <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="cari" class="form-control" placeholder="Cari nama anggota atau buku…" value="<?= htmlspecialchars($cari) ?>">
          </div>
          <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="belum_lunas" <?= $fstat==='belum_lunas'?'selected':'' ?>>Belum Lunas</option>
            <option value="lunas"       <?= $fstat==='lunas'      ?'selected':'' ?>>Lunas</option>
          </select>
          <button type="submit" class="btn btn-warning fw-semibold rounded-3">
            <i class="bi bi-funnel me-1"></i>Filter
          </button>
          <?php if($cari||$fstat): ?>
          <a href="denda.php" class="btn btn-light rounded-3">Reset</a>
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
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Tgl Kembali</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Terlambat</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Jumlah Denda</th>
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
              <i class="bi bi-emoji-smile display-6 d-block mb-2 opacity-25"></i>
              <strong>Tidak ada data denda</strong>
              <div class="small mt-1">Semua peminjaman tepat waktu! 🎉</div>
            </td></tr>
            <?php else: while($r = mysqli_fetch_assoc($rows)):
              $no++;
              $lunas = $r['status_denda'] === 'lunas';
            ?>
            <tr class="<?= !$lunas?'table-danger-subtle':'' ?>">
              <td class="px-4 text-muted fw-semibold" style="font-size:12px"><?= str_pad($no,3,'0',STR_PAD_LEFT) ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="rounded-circle bg-<?= $lunas?'success':'danger' ?>-subtle d-flex align-items-center justify-content-center flex-shrink-0"
                       style="width:34px;height:34px">
                    <i class="bi bi-person-fill text-<?= $lunas?'success':'danger' ?>" style="font-size:14px"></i>
                  </div>
                  <div>
                    <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($r['nama_lengkap']??'-') ?></div>
                    <small class="text-muted">@<?= htmlspecialchars($r['username']??'') ?></small>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-semibold" style="font-size:13px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= htmlspecialchars($r['judul_buku']??'-') ?>
                </div>
                <small class="text-muted">Pinjam: <?= tglD($r['tanggal_peminjaman']) ?></small>
              </td>
              <td style="font-size:12px">
                <?= tglD($r['tanggal_pengembalian']) ?>
                <?php if($r['tanggal_lunas']??null): ?>
                <div class="text-success small mt-1"><i class="bi bi-check-circle-fill me-1"></i>Lunas <?= tglD($r['tanggal_lunas']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge rounded-pill bg-<?= $lunas?'secondary':'danger' ?>">
                  <?= (int)$r['hari_terlambat'] ?> hari
                </span>
              </td>
              <td>
                <span class="fw-bold <?= $lunas?'text-secondary':'text-danger' ?>" style="font-size:14px">
                  Rp <?= number_format((int)$r['jumlah_denda'],0,',','.') ?>
                </span>
              </td>
              <td>
                <?php if($lunas): ?>
                <span class="badge rounded-pill bg-success"><i class="bi bi-check-circle me-1"></i>Lunas</span>
                <?php else: ?>
                <span class="badge rounded-pill bg-danger"><i class="bi bi-clock me-1"></i>Belum Lunas</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <div class="d-flex gap-1 justify-content-center">
                  <?php if(!$lunas): ?>
                  <a href="denda.php?lunas=<?= $r['id_denda'] ?>"
                     class="btn btn-sm btn-success rounded-3 fw-semibold"
                     onclick="return confirm('Tandai denda ini sudah LUNAS?')">
                    <i class="bi bi-check-circle me-1"></i>Lunas
                  </a>
                  <?php endif; ?>
                  <a href="denda.php?hapus=<?= $r['id_denda'] ?>"
                     class="btn btn-sm btn-outline-danger rounded-3"
                     onclick="return confirm('Yakin hapus data denda ini?')">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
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

    <div class="card border-0 shadow-sm rounded-4 mt-3 border-start border-4 border-warning">
      <div class="card-body d-flex gap-3 align-items-start py-3">
        <i class="bi bi-info-circle-fill text-warning fs-5 mt-1 flex-shrink-0"></i>
        <div class="small text-muted">
          <strong class="text-dark">Cara kerja sistem denda:</strong>
          Denda otomatis dihitung dari peminjaman yang melewati tanggal pengembalian. Tarif adalah
          <strong>Rp 1.000 per hari keterlambatan</strong>. Klik <em>"Lunas"</em> untuk menandai bahwa denda telah dibayar oleh anggota.
        </div>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>