<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'anggota') { header("location:index.php"); exit; }

// DATA USER
$email = $_SESSION['email'] ?? '';
$user  = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT * FROM user WHERE email='".mysqli_real_escape_string($mysqli,$email)."' LIMIT 1"));
$id    = (int)($user['id_user'] ?? 0);

// ── PROSES PEMINJAMAN ──────────────────────────────────────────────
$pesan_pinjam = '';
if(isset($_POST['ajukan_pinjam'])){
  $bid   = (int)$_POST['id_buku'];
  $tp    = date('Y-m-d');
  $tk    = date('Y-m-d', strtotime('+7 days'));

  // Cek apakah buku masih ada stok
  $stok_row = mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT stok, (SELECT COUNT(*) FROM peminjaman WHERE id_buku=$bid AND status_peminjaman='dipinjam') dipinjam
     FROM buku WHERE id_buku=$bid LIMIT 1"));
  $stok_tersedia = $stok_row ? max(0, (int)$stok_row['stok'] - (int)$stok_row['dipinjam']) : 0;

  // Cek apakah user sudah meminjam buku ini
  $sudah = (int)mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT COUNT(*) n FROM peminjaman WHERE id_user=$id AND id_buku=$bid AND status_peminjaman='dipinjam'"))['n'];

  // Cek batas pinjam aktif (maks 3)
  $aktif_pinjam = (int)mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT COUNT(*) n FROM peminjaman WHERE id_user=$id AND status_peminjaman='dipinjam'"))['n'];

  if($sudah > 0){
    $pesan_pinjam = 'sudah_pinjam';
  } elseif($stok_tersedia <= 0){
    $pesan_pinjam = 'stok_habis';
  } elseif($aktif_pinjam >= 3){
    $pesan_pinjam = 'batas_pinjam';
  } else {
    $ok = mysqli_query($mysqli,
      "INSERT INTO peminjaman(id_user,id_buku,tanggal_peminjaman,tanggal_pengembalian,status_peminjaman)
       VALUES($id,$bid,'$tp','$tk','dipinjam')");
    $pesan_pinjam = $ok ? 'berhasil' : 'gagal';
  }
  header("location:halaman_anggota.php?pesan_pinjam=$pesan_pinjam"); exit;
}

// Denda aktif untuk notif navbar
$tot_denda = (int)mysqli_fetch_assoc(mysqli_query($mysqli,
  "SELECT COALESCE(SUM(jumlah_denda),0) n FROM denda WHERE id_user=$id AND status_denda='belum_lunas'"))['n'];
$nama = $user['nama_lengkap'] ?? 'Anggota';

// Peminjaman aktif user (untuk navbar badge & riwayat)
$pinjam_aktif = (int)mysqli_fetch_assoc(mysqli_query($mysqli,
  "SELECT COUNT(*) n FROM peminjaman WHERE id_user=$id AND status_peminjaman='dipinjam'"))['n'];

// FILTER & PAGINATION
$cari  = trim($_GET['cari']     ?? '');
$kid   = (int)($_GET['kategori'] ?? 0);
$tab   = $_GET['tab'] ?? 'katalog'; // katalog | riwayat
$sc    = mysqli_real_escape_string($mysqli, $cari);

$where = "WHERE 1=1";
if($cari) $where .= " AND (b.judul_buku LIKE '%$sc%' OR b.penulis LIKE '%$sc%' OR b.deskripsi LIKE '%$sc%')";
if($kid)  $where .= " AND b.id_kategori=$kid";

$pp    = 12;
$hal   = max(1,(int)($_GET['hal'] ?? 1));
$off   = ($hal - 1) * $pp;

$join  = "FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori";

// Subquery stok tersedia
$stok_sub = "(b.stok - COALESCE((SELECT COUNT(*) FROM peminjaman p2 WHERE p2.id_buku=b.id_buku AND p2.status_peminjaman='dipinjam'),0))";
$total = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n $join $where"))['n'];
$tpg   = max(1,(int)ceil($total / $pp));
$data  = mysqli_query($mysqli,
  "SELECT b.*, k.nama_kategori, $stok_sub AS stok_tersedia $join $where ORDER BY b.id_buku DESC LIMIT $pp OFFSET $off");

// Riwayat peminjaman user
$riwayat = mysqli_query($mysqli,
  "SELECT p.*, b.judul_buku, b.penulis, k.nama_kategori
   FROM peminjaman p
   LEFT JOIN buku b ON p.id_buku=b.id_buku
   LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
   WHERE p.id_user=$id
   ORDER BY p.id_peminjaman DESC LIMIT 20");

// Kategori untuk filter
$kategori = [];
$r = mysqli_query($mysqli,"SELECT * FROM kategori ORDER BY nama_kategori");
if($r) while($row = mysqli_fetch_assoc($r)) $kategori[] = $row;

$tot_buku = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM buku"))['n'];

$qp = http_build_query(array_filter(['cari'=>$cari,'kategori'=>$kid?:null,'tab'=>$tab]));
$bu = 'halaman_anggota.php?'.($qp?"$qp&":'');

// Palet warna fallback
$covers = [
  ['bg'=>'#1a1a2e','accent'=>'#e94560'],
  ['bg'=>'#0d3b66','accent'=>'#ffc233'],
  ['bg'=>'#1b4332','accent'=>'#74c69d'],
  ['bg'=>'#4a0e8f','accent'=>'#f7b731'],
  ['bg'=>'#7b2d00','accent'=>'#ff9f43'],
  ['bg'=>'#1d3557','accent'=>'#a8dadc'],
  ['bg'=>'#3d0000','accent'=>'#ff6b6b'],
  ['bg'=>'#0a3d62','accent'=>'#60a3bc'],
  ['bg'=>'#1e3a2f','accent'=>'#badc58'],
  ['bg'=>'#2c003e','accent'=>'#e056fd'],
  ['bg'=>'#2d4059','accent'=>'#ea5455'],
  ['bg'=>'#3c1642','accent'=>'#086375'],
];

function tglR($d){if(!$d||$d=='0000-00-00')return'—';$b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];[$y,$m,$dd]=explode('-',$d);return"$dd {$b[(int)$m]} $y";}
function sisaR($d){if(!$d||$d=='0000-00-00')return 999;return(int)round((strtotime($d)-strtotime(date('Y-m-d')))/86400);}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Katalog Buku · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  .book-card { transition: transform .2s, box-shadow .2s; }
  .book-card:hover { transform: translateY(-5px); box-shadow: 0 16px 32px rgba(0,0,0,.18) !important; }
  .stok-badge-tersedia { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
  .stok-badge-sedikit  { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
  .stok-badge-habis    { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
  .btn-pinjam-disabled { opacity: .55; cursor: not-allowed; }
  .tab-pill { border-radius: 50px; padding: 6px 18px; font-size: 13px; font-weight: 600; border: none; transition: all .2s; }
  .tab-pill.active { background: #0f172a; color: white; }
  .tab-pill:not(.active) { background: transparent; color: #64748b; }
  .tab-pill:not(.active):hover { background: #f1f5f9; }
</style>
</head>
<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar px-4 py-3 sticky-top" style="background:#0f172a">
  <div class="d-flex align-items-center gap-2">
    <div class="rounded-2 bg-warning d-flex align-items-center justify-content-center" style="width:32px;height:32px">
      <img src="Adobe Express - file.png" width="36" class="rounded-2" onerror="this.style.display='none'">
    </div>
    <span class="text-white fw-bold fs-6">Perpustakaan 40</span>
  </div>
  <div class="d-flex align-items-center gap-2 gap-md-3">
    <?php if($tot_denda > 0): ?>
    <span class="badge bg-danger rounded-pill px-3 py-2">
      <i class="bi bi-exclamation-circle me-1"></i>Denda: Rp <?= number_format($tot_denda,0,',','.') ?>
    </span>
    <?php endif; ?>
    <?php if($pinjam_aktif > 0): ?>
    <button class="btn btn-sm rounded-pill position-relative"
            style="background:#1e3a5f;color:white;border:1px solid #334155"
            onclick="document.getElementById('tabRiwayat').click()">
      <i class="bi bi-journal-bookmark me-1"></i>
      <span class="d-none d-sm-inline">Pinjaman</span>
      <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size:10px"><?= $pinjam_aktif ?></span>
    </button>
    <?php endif; ?>
    <div class="dropdown">
      <button class="btn btn-sm btn-outline-light rounded-3 dropdown-toggle" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($nama) ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
        <li><h6 class="dropdown-header">Akun Saya</h6></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container-lg py-4 px-3 px-md-4">

  <!-- ALERT PESAN -->
  <?php if(isset($_GET['pesan_pinjam'])): ?>
  <?php
    $pm = $_GET['pesan_pinjam'];
    $aclass = 'alert-success'; $aicon = 'check-circle-fill'; $atxt = 'Peminjaman berhasil! Buku dapat diambil di perpustakaan. Jatuh tempo: <strong>7 hari</strong>.';
    if($pm==='stok_habis'){   $aclass='alert-danger';  $aicon='x-circle-fill';       $atxt='Stok buku habis, tidak dapat dipinjam saat ini.'; }
    if($pm==='sudah_pinjam'){ $aclass='alert-warning'; $aicon='exclamation-triangle-fill'; $atxt='Kamu sudah meminjam buku ini dan belum mengembalikannya.'; }
    if($pm==='batas_pinjam'){ $aclass='alert-warning'; $aicon='exclamation-triangle-fill'; $atxt='Kamu sudah meminjam 3 buku. Kembalikan dulu sebelum meminjam buku baru.'; }
    if($pm==='gagal'){        $aclass='alert-danger';  $aicon='x-circle-fill';       $atxt='Terjadi kesalahan, silakan coba lagi.'; }
  ?>
  <div class="alert <?= $aclass ?> alert-dismissible d-flex gap-2 align-items-center rounded-3 mb-3">
    <i class="bi bi-<?= $aicon ?>"></i>
    <small class="fw-semibold"><?= $atxt ?></small>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- HERO BANNER -->
  <div class="rounded-4 p-4 mb-4 text-white position-relative overflow-hidden" style="background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 60%,#0f4c75 100%);min-height:130px">
    <svg class="position-absolute top-0 end-0" width="300" height="130" xmlns="http://www.w3.org/2000/svg" style="opacity:.15">
      <rect x="200" y="-20" width="80" height="100" rx="10" fill="white" transform="rotate(20,240,30)"/>
      <rect x="240" y="20" width="60" height="80" rx="8" fill="white" transform="rotate(10,270,60)"/>
      <circle cx="160" cy="100" r="50" fill="white"/>
      <rect x="100" y="30" width="50" height="70" rx="6" fill="white" transform="rotate(-15,125,65)"/>
    </svg>
    <div class="position-relative d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-collection-fill me-2 text-warning"></i>Katalog Buku</h4>
        <p class="mb-0 opacity-75 small">Temukan buku favoritmu dari <strong class="text-warning"><?= number_format($tot_buku,0,',','.') ?></strong> koleksi perpustakaan</p>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <div class="rounded-3 px-3 py-2 text-center" style="background:rgba(255,255,255,.1);min-width:80px">
          <div class="fw-bold"><?= $pinjam_aktif ?><span class="fw-normal opacity-75">/3</span></div>
          <div style="font-size:10px;opacity:.75">Dipinjam</div>
        </div>
        <?php if($tot_denda > 0): ?>
        <div class="rounded-3 px-3 py-2 text-center" style="background:rgba(239,68,68,.25);min-width:80px">
          <div class="fw-bold text-danger-emphasis">Rp <?= number_format($tot_denda,0,',','.') ?></div>
          <div style="font-size:10px;opacity:.75">Denda Aktif</div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- TAB NAVIGASI -->
  <div class="d-flex gap-2 mb-4 p-1 rounded-3 bg-white shadow-sm" style="width:fit-content">
    <button id="tabKatalog" class="tab-pill <?= $tab!='riwayat'?'active':'' ?>"
            onclick="switchTab('katalog')">
      <i class="bi bi-grid me-1"></i>Katalog Buku
    </button>
    <button id="tabRiwayat" class="tab-pill <?= $tab=='riwayat'?'active':'' ?>"
            onclick="switchTab('riwayat')">
      <i class="bi bi-clock-history me-1"></i>Riwayat Pinjam
      <?php if($pinjam_aktif > 0): ?>
      <span class="badge bg-warning text-dark rounded-pill ms-1" style="font-size:9px"><?= $pinjam_aktif ?></span>
      <?php endif; ?>
    </button>
  </div>

  <!-- ══════════ PANEL KATALOG ══════════ -->
  <div id="panelKatalog" <?= $tab=='riwayat'?'style="display:none"':'' ?>>

    <!-- FILTER TOOLBAR -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body">
        <form method="GET" action="halaman_anggota.php" id="frmFilter">
          <input type="hidden" name="tab" value="katalog">
          <div class="row g-2 align-items-center">
            <div class="col-12 col-md-8">
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="cari" id="inputCari" class="form-control border-start-0 ps-0"
                       placeholder="Cari judul, penulis, atau deskripsi…"
                       value="<?= htmlspecialchars($cari) ?>">
                <?php if($cari): ?>
                <button type="button" class="btn btn-light border"
                        onclick="document.getElementById('inputCari').value='';this.closest('form').submit()">
                  <i class="bi bi-x"></i>
                </button>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <select name="kategori" class="form-select" onchange="this.form.submit()">
                <option value="">📚 Semua Kategori</option>
                <?php foreach($kategori as $k): ?>
                <option value="<?= $k['id_kategori'] ?>" <?= $kid==(int)$k['id_kategori']?'selected':'' ?>>
                  <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- INFO HASIL -->
    <div class="d-flex align-items-center justify-content-between mb-3">
      <p class="mb-0 text-muted small">
        <?php if($cari || $kid): ?>
          Menampilkan <strong><?= $total ?></strong> hasil
          <?php if($cari): ?> untuk "<strong><?= htmlspecialchars($cari) ?></strong>"<?php endif; ?>
          <?php if($kid): foreach($kategori as $k){ if((int)$k['id_kategori']===$kid){ echo " · Kategori: <strong>".htmlspecialchars($k['nama_kategori'])."</strong>"; break; }} endif; ?>
        <?php else: ?>
          Menampilkan <strong><?= $total ?></strong> dari <strong><?= $tot_buku ?></strong> koleksi
        <?php endif; ?>
      </p>
      <small class="text-muted">Hal. <?= $hal ?>/<?= $tpg ?></small>
    </div>

    <!-- GRID BUKU -->
    <?php if(!$data || mysqli_num_rows($data) === 0): ?>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body text-center py-5">
        <i class="bi bi-search display-4 text-muted opacity-25 d-block mb-3"></i>
        <h5 class="text-muted">Buku Tidak Ditemukan</h5>
        <p class="text-muted small mb-3">Coba kata kunci lain atau reset filter</p>
        <a href="halaman_anggota.php" class="btn btn-dark rounded-3">Reset Pencarian</a>
      </div>
    </div>
    <?php else: ?>
    <div class="row g-3 g-md-4">
    <?php
    $no = $off;
    while($b = mysqli_fetch_assoc($data)):
      $no++;
      $pal          = $covers[($b['id_buku'] - 1) % count($covers)];
      $judul        = htmlspecialchars($b['judul_buku'] ?? '—');
      $penulis      = htmlspecialchars($b['penulis'] ?? '—');
      $tahun        = htmlspecialchars($b['tahun_terbit'] ?? '');
      $kat          = htmlspecialchars($b['nama_kategori'] ?? '');
      $desk         = htmlspecialchars($b['deskripsi'] ?? '');
      $id_buku      = (int)$b['id_buku'];
      $stok_total   = (int)($b['stok'] ?? 0);
      $stok_ada     = max(0, (int)$b['stok_tersedia']);
      $kata         = explode(' ', $b['judul_buku'] ?? 'B');
      $inisial      = strtoupper(substr($kata[0], 0, 1));
      if(isset($kata[1])) $inisial .= strtoupper(substr($kata[1], 0, 1));
      $gambarLokal  = !empty($b['gambar']) ? 'uploads/'.htmlspecialchars($b['gambar'], ENT_QUOTES) : '';

      // Stok badge config
      if($stok_ada <= 0){
        $stok_cls = 'stok-badge-habis'; $stok_txt = 'Stok Habis'; $stok_ico = 'x-circle-fill';
      } elseif($stok_ada <= 2){
        $stok_cls = 'stok-badge-sedikit'; $stok_txt = "Sisa $stok_ada"; $stok_ico = 'exclamation-circle-fill';
      } else {
        $stok_cls = 'stok-badge-tersedia'; $stok_txt = "Tersedia $stok_ada"; $stok_ico = 'check-circle-fill';
      }

      // Cek apakah user sudah meminjam buku ini
      $sudah_pinjam = (int)mysqli_fetch_assoc(mysqli_query($mysqli,
        "SELECT COUNT(*) n FROM peminjaman WHERE id_user=$id AND id_buku=$id_buku AND status_peminjaman='dipinjam'"))['n'];

      $bisa_pinjam = ($stok_ada > 0) && ($sudah_pinjam == 0) && ($pinjam_aktif < 3);
    ?>
    <div class="col-6 col-md-4 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden book-card"
           style="cursor:pointer"
           onclick="bukaBuku(<?= $id_buku ?>,'<?= addslashes($judul) ?>','<?= addslashes($penulis) ?>','<?= addslashes($tahun) ?>','<?= addslashes($desk) ?>','<?= addslashes($kat) ?>','<?= $pal['bg'] ?>','<?= $pal['accent'] ?>','<?= addslashes($gambarLokal) ?>',<?= $stok_ada ?>,<?= $stok_total ?>,<?= $bisa_pinjam?'true':'false' ?>)">

        <!-- COVER BUKU -->
        <div class="position-relative overflow-hidden" style="aspect-ratio:2/3;background:<?= $pal['bg'] ?>">
          <?php if($gambarLokal): ?>
          <img class="cover-lokal position-absolute top-0 start-0 w-100 h-100"
               src="<?= $gambarLokal ?>"
               alt="<?= $judul ?>"
               style="object-fit:cover;transition:opacity .3s"
               loading="lazy"
               onerror="this.style.display='none';loadOLCoverForEl(this.closest('.position-relative'))">
          <img class="ol-cover position-absolute top-0 start-0 w-100 h-100"
               style="object-fit:cover;display:none;transition:opacity .4s"
               data-judul="<?= htmlspecialchars($b['judul_buku'],ENT_QUOTES) ?>"
               data-penulis="<?= htmlspecialchars($b['penulis'],ENT_QUOTES) ?>"
               alt="<?= $judul ?>" loading="lazy">
          <?php else: ?>
          <img class="ol-cover position-absolute top-0 start-0 w-100 h-100"
               style="object-fit:cover;display:none;transition:opacity .4s"
               data-judul="<?= htmlspecialchars($b['judul_buku'],ENT_QUOTES) ?>"
               data-penulis="<?= htmlspecialchars($b['penulis'],ENT_QUOTES) ?>"
               alt="<?= $judul ?>" loading="lazy">
          <?php endif; ?>

          <!-- FALLBACK SVG -->
          <div class="ol-fallback position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-between p-3"
               <?= $gambarLokal ? 'style="display:none"' : '' ?>>
            <div class="position-absolute top-0 start-0 h-100" style="width:8px;background:<?= $pal['accent'] ?>"></div>
            <div class="position-absolute" style="width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.06);top:-30px;right:-30px"></div>
            <div style="padding-left:12px">
              <?php if($kat): ?>
              <span class="badge rounded-pill px-2 py-1"
                    style="background:<?= $pal['accent'] ?>;color:<?= $pal['bg'] ?>;font-size:9px;font-weight:700;letter-spacing:.5px">
                <?= mb_strtoupper(mb_substr($kat,0,14)) ?>
              </span>
              <?php endif; ?>
            </div>
            <div class="text-center" style="opacity:.15;padding-left:8px">
              <span style="font-size:68px;font-weight:900;color:white;line-height:1;font-family:Georgia,serif;user-select:none"><?= $inisial ?></span>
            </div>
            <div style="padding-left:12px">
              <div style="font-size:11px;font-weight:700;color:white;line-height:1.3;margin-bottom:3px;text-shadow:0 1px 3px rgba(0,0,0,.6);word-break:break-word">
                <?= mb_strlen($b['judul_buku'])>38 ? mb_substr($b['judul_buku'],0,38).'…' : htmlspecialchars($b['judul_buku']) ?>
              </div>
              <div style="font-size:9px;color:rgba(255,255,255,.65);font-weight:500">
                <?= mb_strlen($b['penulis'])>28 ? mb_substr($b['penulis'],0,28).'…' : htmlspecialchars($b['penulis']) ?>
              </div>
              <?php if($tahun): ?>
              <div style="font-size:9px;color:<?= $pal['accent'] ?>;font-weight:700;margin-top:2px"><?= $tahun ?></div>
              <?php endif; ?>
            </div>
          </div>

          <!-- STOK BADGE DI POJOK KIRI ATAS -->
          <div class="position-absolute top-0 start-0 m-2">
            <span class="badge rounded-pill px-2 py-1 d-flex align-items-center gap-1 <?= $stok_cls ?>" style="font-size:9px;backdrop-filter:blur(4px)">
              <i class="bi bi-<?= $stok_ico ?>" style="font-size:8px"></i><?= $stok_txt ?>
            </span>
          </div>

          <!-- BADGE SUDAH PINJAM -->
          <?php if($sudah_pinjam > 0): ?>
          <div class="position-absolute top-0 end-0 m-2">
            <span class="badge rounded-pill px-2 py-1" style="font-size:9px;background:rgba(14,165,233,.9);color:white">
              <i class="bi bi-bookmark-fill" style="font-size:8px"></i> Dipinjam
            </span>
          </div>
          <?php endif; ?>

          <div class="position-absolute top-0 end-0 h-100 pointer-events-none"
               style="width:25%;background:linear-gradient(to right,transparent,rgba(255,255,255,.05))"></div>
        </div>

        <!-- CARD BODY -->
        <div class="card-body p-3">
          <h6 class="fw-bold mb-1 lh-sm" style="font-size:13px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
            <?= $judul ?>
          </h6>
          <p class="text-muted mb-2" style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
            <i class="bi bi-person me-1"></i><?= $penulis ?>
          </p>
          <div class="d-flex align-items-center justify-content-between">
            <?php if($kat): ?>
            <span class="badge rounded-pill" style="font-size:9px;background:<?= $pal['bg'] ?>18;color:<?= $pal['bg'] ?>;border:1px solid <?= $pal['bg'] ?>28">
              <?= $kat ?>
            </span>
            <?php else: ?><span></span><?php endif; ?>
            <?php if($tahun): ?>
            <small class="text-muted" style="font-size:10px"><?= $tahun ?></small>
            <?php endif; ?>
          </div>
        </div>

        <!-- CARD FOOTER -->
        <div class="card-footer bg-white border-top-0 pt-0 pb-3 px-3 d-flex gap-2">
          <button class="btn btn-sm fw-semibold rounded-3 flex-fill"
                  style="background:<?= $pal['bg'] ?>;color:white;font-size:11px"
                  onclick="event.stopPropagation();bukaBuku(<?= $id_buku ?>,'<?= addslashes($judul) ?>','<?= addslashes($penulis) ?>','<?= addslashes($tahun) ?>','<?= addslashes($desk) ?>','<?= addslashes($kat) ?>','<?= $pal['bg'] ?>','<?= $pal['accent'] ?>','<?= addslashes($gambarLokal) ?>',<?= $stok_ada ?>,<?= $stok_total ?>,<?= $bisa_pinjam?'true':'false' ?>)">
            <i class="bi bi-eye me-1"></i>Detail
          </button>
          <?php if($sudah_pinjam > 0): ?>
          <button class="btn btn-sm fw-semibold rounded-3 btn-pinjam-disabled flex-fill"
                  style="background:#0ea5e9;color:white;font-size:11px"
                  onclick="event.stopPropagation()" disabled>
            <i class="bi bi-bookmark-fill me-1"></i>Dipinjam
          </button>
          <?php elseif($bisa_pinjam): ?>
          <button class="btn btn-sm fw-semibold rounded-3 flex-fill"
                  style="background:#16a34a;color:white;font-size:11px"
                  onclick="event.stopPropagation();konfirmasiPinjam(<?= $id_buku ?>,'<?= addslashes($judul) ?>')">
            <i class="bi bi-journal-arrow-down me-1"></i>Pinjam
          </button>
          <?php elseif($stok_ada <= 0): ?>
          <button class="btn btn-sm fw-semibold rounded-3 btn-pinjam-disabled flex-fill"
                  style="background:#e5e7eb;color:#9ca3af;font-size:11px"
                  onclick="event.stopPropagation()" disabled>
            <i class="bi bi-x-circle me-1"></i>Habis
          </button>
          <?php else: ?>
          <button class="btn btn-sm fw-semibold rounded-3 btn-pinjam-disabled flex-fill"
                  style="background:#fbbf24;color:#1c1917;font-size:11px"
                  onclick="event.stopPropagation()" disabled title="<?= $pinjam_aktif>=3?'Batas pinjam tercapai':'Tidak dapat dipinjam' ?>">
            <i class="bi bi-slash-circle me-1"></i>Batas
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if($tpg > 1): ?>
    <div class="d-flex justify-content-between align-items-center mt-4">
      <small class="text-muted">Menampilkan <?= $total>0?$off+1:0 ?>–<?= min($off+$pp,$total) ?> dari <strong><?= $total ?></strong> buku</small>
      <nav>
        <ul class="pagination pagination-sm mb-0 gap-1">
          <li class="page-item <?= $hal<=1?'disabled':'' ?>">
            <a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $hal-1 ?>"><i class="bi bi-chevron-left"></i></a>
          </li>
          <?php
          $awal_pg  = max(1, $hal-2);
          $akhir_pg = min($tpg, $hal+2);
          if($awal_pg > 1): ?>
          <li class="page-item"><a class="page-link rounded-3" href="<?= $bu ?>hal=1">1</a></li>
          <?php if($awal_pg > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
          <?php endif; ?>
          <?php for($h=$awal_pg; $h<=$akhir_pg; $h++): ?>
          <li class="page-item <?= $h==$hal?'active':'' ?>">
            <a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $h ?>"><?= $h ?></a>
          </li>
          <?php endfor; ?>
          <?php if($akhir_pg < $tpg): ?>
          <?php if($akhir_pg < $tpg-1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
          <li class="page-item"><a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $tpg ?>"><?= $tpg ?></a></li>
          <?php endif; ?>
          <li class="page-item <?= $hal>=$tpg?'disabled':'' ?>">
            <a class="page-link rounded-3" href="<?= $bu ?>hal=<?= $hal+1 ?>"><i class="bi bi-chevron-right"></i></a>
          </li>
        </ul>
      </nav>
    </div>
    <?php endif; ?>

  </div><!-- /panelKatalog -->

  <!-- ══════════ PANEL RIWAYAT ══════════ -->
  <div id="panelRiwayat" <?= $tab!='riwayat'?'style="display:none"':'' ?>>
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-warning"></i>Riwayat Peminjaman Saya</h6>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="px-4 py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Buku</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Tgl Pinjam</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Jatuh Tempo</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Sisa / Denda</th>
                <th class="py-3 fw-semibold text-muted text-uppercase" style="font-size:11px">Status</th>
              </tr>
            </thead>
            <tbody>
            <?php
            if(!$riwayat || mysqli_num_rows($riwayat)==0):
            ?>
            <tr><td colspan="5" class="text-center py-5 text-muted">
              <i class="bi bi-journal-x display-6 d-block mb-2 opacity-25"></i>
              <strong>Belum ada riwayat peminjaman</strong>
            </td></tr>
            <?php else: while($r = mysqli_fetch_assoc($riwayat)):
              $sisa = sisaR($r['tanggal_pengembalian']);
              $selesai = $r['status_peminjaman'] === 'dikembalikan';
              if($selesai){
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
              <td class="px-4">
                <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($r['judul_buku']??'-') ?></div>
                <small class="text-muted"><?= htmlspecialchars($r['penulis']??'') ?>
                  <?php if($r['nama_kategori']): ?> · <span class="badge bg-light text-dark border"><?= htmlspecialchars($r['nama_kategori']) ?></span><?php endif; ?>
                </small>
              </td>
              <td style="font-size:12px"><?= tglR($r['tanggal_peminjaman']) ?></td>
              <td style="font-size:12px"><?= tglR($r['tanggal_pengembalian']) ?></td>
              <td>
                <?php if($selesai): ?>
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
            </tr>
            <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div><!-- /panelRiwayat -->

</div><!-- /container -->

<!-- ══════ MODAL DETAIL BUKU ══════ -->
<div class="modal fade" id="mDetail" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
  <div id="mCoverHeader" class="position-relative p-4 d-flex align-items-end gap-3" style="min-height:140px">
    <svg class="position-absolute top-0 start-0 w-100 h-100"
         xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
      <circle cx="300" cy="30" r="100" fill="rgba(255,255,255,.07)"/>
      <circle cx="0" cy="140" r="80" fill="rgba(255,255,255,.05)"/>
      <rect id="mAccentBar" x="0" y="0" width="6" height="200" fill="white"/>
    </svg>
    <div class="position-relative d-flex gap-3 align-items-center">
      <div class="rounded-3 overflow-hidden flex-shrink-0 shadow" style="width:64px;height:88px;background:rgba(255,255,255,.15)">
        <img id="mCoverImg" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none">
        <div id="mCoverFallback" class="w-100 h-100 d-flex align-items-center justify-content-center">
          <i class="bi bi-book-half text-white" style="font-size:28px"></i>
        </div>
      </div>
      <div>
        <div id="mJudul" class="text-white fw-bold fs-6 lh-sm mb-1"></div>
        <div id="mPenulis" class="text-white-50 small mb-2"></div>
        <div id="mKatBadge"></div>
      </div>
    </div>
    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
            data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body px-4 py-3">
    <div class="row g-3 mb-3">
      <div class="col-4">
        <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Penulis</div>
        <div id="mInfoPenulis" class="fw-semibold small"></div>
      </div>
      <div class="col-4">
        <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Tahun Terbit</div>
        <div id="mInfoTahun" class="fw-semibold small"></div>
      </div>
      <div class="col-4">
        <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Ketersediaan</div>
        <div id="mInfoStok" class="fw-semibold small"></div>
      </div>
    </div>
    <div class="mb-0">
      <div class="text-muted fw-bold mb-2" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Sinopsis</div>
      <div id="mDeskripsi" class="small text-secondary lh-lg" style="min-height:48px"></div>
    </div>
  </div>
  <div class="modal-footer border-0 pt-0 gap-2">
    <button class="btn btn-light rounded-3 fw-semibold" data-bs-dismiss="modal">Tutup</button>
    <button id="mBtnPinjam" class="btn btn-success rounded-3 fw-semibold" style="display:none"
            onclick="submitPinjamFromModal()">
      <i class="bi bi-journal-arrow-down me-1"></i>Pinjam Buku
    </button>
  </div>
</div>
</div>
</div>

<!-- ══════ MODAL KONFIRMASI PINJAM ══════ -->
<div class="modal fade" id="mKonfirmasi" tabindex="-1">
<div class="modal-dialog modal-dialog-centered modal-sm">
<div class="modal-content rounded-4 border-0 shadow-lg">
  <div class="modal-body p-4 text-center">
    <div class="rounded-circle bg-success-subtle d-inline-flex p-3 mb-3">
      <i class="bi bi-journal-arrow-down fs-4 text-success"></i>
    </div>
    <h6 class="fw-bold mb-1">Konfirmasi Peminjaman</h6>
    <p class="text-muted small mb-3">Kamu akan meminjam buku:</p>
    <div id="kJudul" class="fw-bold mb-1 px-2" style="font-size:14px"></div>
    <div class="alert alert-info rounded-3 py-2 px-3 my-3 text-start">
      <small><i class="bi bi-info-circle me-1"></i>Durasi peminjaman <strong>7 hari</strong>. Denda keterlambatan <strong>Rp 1.000/hari</strong>.</small>
    </div>
    <form method="POST" action="halaman_anggota.php">
      <input type="hidden" name="ajukan_pinjam" value="1">
      <input type="hidden" name="id_buku" id="kIdBuku" value="">
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-light rounded-3 fw-semibold flex-fill" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success rounded-3 fw-semibold flex-fill">
          <i class="bi bi-check-lg me-1"></i>Ya, Pinjam
        </button>
      </div>
    </form>
  </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── TAB SWITCH ─────────────────────────────────────────────────────
function switchTab(tab) {
  const isRiwayat = tab === 'riwayat';
  document.getElementById('panelKatalog').style.display  = isRiwayat ? 'none' : '';
  document.getElementById('panelRiwayat').style.display  = isRiwayat ? ''     : 'none';
  document.getElementById('tabKatalog').classList.toggle('active', !isRiwayat);
  document.getElementById('tabRiwayat').classList.toggle('active',  isRiwayat);
}

// ── COVER CACHE ─────────────────────────────────────────────────────
const coverCache = {};
async function fetchOLCover(judul, penulis) {
  const key = judul + '|' + penulis;
  if (coverCache[key] !== undefined) return coverCache[key];
  try {
    const q   = encodeURIComponent(judul + ' ' + penulis);
    const res = await fetch(`https://openlibrary.org/search.json?q=${q}&limit=1&fields=cover_i`,{signal:AbortSignal.timeout(5000)});
    if(!res.ok) throw new Error();
    const json = await res.json();
    const cid  = json?.docs?.[0]?.cover_i;
    coverCache[key] = cid ? `https://covers.openlibrary.org/b/id/${cid}-M.jpg` : null;
  } catch(e) { coverCache[key] = null; }
  return coverCache[key];
}

async function loadOneCover(imgEl) {
  const judul   = imgEl.dataset.judul   || '';
  const penulis = imgEl.dataset.penulis || '';
  const wrap    = imgEl.closest('.position-relative');
  const fallback = wrap?.querySelector('.ol-fallback');
  const url = await fetchOLCover(judul, penulis);
  if(!url) return;
  const t = new Image();
  t.onload = () => {
    imgEl.src = url;
    imgEl.style.display = 'block';
    imgEl.style.opacity = 0;
    requestAnimationFrame(() => imgEl.style.opacity = 1);
    if(fallback) fallback.style.display = 'none';
  };
  t.src = url;
}

function loadOLCoverForEl(wrapEl) {
  const olImg = wrapEl?.querySelector('img.ol-cover');
  const fallback = wrapEl?.querySelector('.ol-fallback');
  if(!olImg) return;
  if(fallback) fallback.style.display = 'flex';
  loadOneCover(olImg);
}

async function loadAllCovers() {
  const imgs = document.querySelectorAll('img.ol-cover');
  for(let i = 0; i < imgs.length; i += 3){
    const batch = Array.from(imgs).slice(i, i+3);
    await Promise.all(batch.map(img => {
      const wrap = img.closest('.position-relative');
      const lokal = wrap?.querySelector('img.cover-lokal');
      if(lokal && lokal.style.display !== 'none') return Promise.resolve();
      return loadOneCover(img);
    }));
    if(i + 3 < imgs.length) await new Promise(r => setTimeout(r, 300));
  }
}

// ── MODAL DETAIL ─────────────────────────────────────────────────────
let modalBikinId = 0;
let modalBisaPinjam = false;

async function bukaBuku(id, judul, penulis, tahun, deskripsi, kategori, bgColor, accentColor, gambarLokal, stokAda, stokTotal, bisaPinjam) {
  modalBikinId   = id;
  modalBisaPinjam = bisaPinjam;

  document.getElementById('mCoverHeader').style.background =
    `linear-gradient(135deg, ${bgColor} 0%, ${bgColor}cc 100%)`;
  document.getElementById('mAccentBar').setAttribute('fill', accentColor);
  document.getElementById('mJudul').textContent       = judul;
  document.getElementById('mPenulis').textContent     = penulis || '—';
  document.getElementById('mInfoPenulis').textContent = penulis || '—';
  document.getElementById('mInfoTahun').textContent   = tahun   || '—';
  document.getElementById('mDeskripsi').textContent   = deskripsi || 'Tidak ada sinopsis tersedia.';

  document.getElementById('mKatBadge').innerHTML = kategori
    ? `<span class="badge rounded-pill px-2" style="background:${accentColor};color:${bgColor};font-size:10px">${kategori}</span>`
    : '';

  // Info stok
  let stokHtml = '';
  if(stokAda <= 0){
    stokHtml = `<span class="badge stok-badge-habis rounded-pill px-2">Stok Habis</span>`;
  } else if(stokAda <= 2){
    stokHtml = `<span class="badge stok-badge-sedikit rounded-pill px-2">Sisa ${stokAda} dari ${stokTotal}</span>`;
  } else {
    stokHtml = `<span class="badge stok-badge-tersedia rounded-pill px-2">Tersedia ${stokAda} dari ${stokTotal}</span>`;
  }
  document.getElementById('mInfoStok').innerHTML = stokHtml;

  // Tombol pinjam
  const btn = document.getElementById('mBtnPinjam');
  btn.style.display = bisaPinjam ? 'inline-flex' : 'none';

  const mImg      = document.getElementById('mCoverImg');
  const mFallback = document.getElementById('mCoverFallback');
  mImg.style.display = 'none';
  mFallback.style.display = 'flex';
  mFallback.style.background = `${accentColor}33`;

  new bootstrap.Modal(document.getElementById('mDetail')).show();

  if(gambarLokal){
    const t = new Image();
    t.onload = () => { mImg.src = gambarLokal; mImg.style.display = 'block'; mFallback.style.display = 'none'; };
    t.onerror = () => tryOLModal(judul, penulis, mImg, mFallback);
    t.src = gambarLokal; return;
  }
  tryOLModal(judul, penulis, mImg, mFallback);
}

async function tryOLModal(judul, penulis, mImg, mFallback) {
  const url = await fetchOLCover(judul, penulis);
  if(!url) return;
  const t = new Image();
  t.onload = () => { mImg.src = url; mImg.style.display = 'block'; mFallback.style.display = 'none'; };
  t.src = url;
}

// ── PINJAM ─────────────────────────────────────────────────────────
function konfirmasiPinjam(idBuku, judul) {
  document.getElementById('kIdBuku').value = idBuku;
  document.getElementById('kJudul').textContent = judul;
  bootstrap.Modal.getInstance(document.getElementById('mDetail'))?.hide();
  new bootstrap.Modal(document.getElementById('mKonfirmasi')).show();
}

function submitPinjamFromModal() {
  const judul = document.getElementById('mJudul').textContent;
  bootstrap.Modal.getInstance(document.getElementById('mDetail'))?.hide();
  konfirmasiPinjam(modalBikinId, judul);
}

// ── DEBOUNCE SEARCH ─────────────────────────────────────────────────
let debounceTimer;
document.getElementById('inputCari')?.addEventListener('input', function(){
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => document.getElementById('frmFilter').submit(), 600);
});

document.addEventListener('DOMContentLoaded', loadAllCovers);
</script>
</body>
</html>