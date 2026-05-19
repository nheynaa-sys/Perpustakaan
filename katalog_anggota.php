<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'anggota') { header("location:index.php"); exit; }

// DATA USER
$email = $_SESSION['email'] ?? '';
$user  = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT * FROM user WHERE email='".mysqli_real_escape_string($mysqli,$email)."' LIMIT 1"));
$id    = (int)($user['id_user'] ?? 0);

// Denda aktif untuk notif navbar
$tot_denda = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COALESCE(SUM(jumlah_denda),0) n FROM denda WHERE id_user=$id AND status_denda='belum_lunas'"))['n'];
$nama      = $user['nama_lengkap'] ?? 'Anggota';

// FILTER & PAGINATION
$cari  = trim($_GET['cari']     ?? '');
$kid   = (int)($_GET['kategori'] ?? 0);
$sort  = trim($_GET['sort']     ?? 'terbaru');
$sc    = mysqli_real_escape_string($mysqli, $cari);

$where = "WHERE 1=1";
if($cari) $where .= " AND (b.judul_buku LIKE '%$sc%' OR b.penulis LIKE '%$sc%' OR b.deskripsi LIKE '%$sc%')";
if($kid)  $where .= " AND b.id_kategori=$kid";

$orderBy = match($sort) {
  'judul'  => "b.judul_buku ASC",
  'penulis'=> "b.penulis ASC",
  'tahun'  => "b.tahun_terbit DESC",
  default  => "b.id_buku DESC",
};

$pp    = 12;
$hal   = max(1,(int)($_GET['hal'] ?? 1));
$off   = ($hal - 1) * $pp;

$join  = "FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori";
$total = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n $join $where"))['n'];
$tpg   = max(1,(int)ceil($total / $pp));
$data  = mysqli_query($mysqli,"SELECT b.*, k.nama_kategori $join $where ORDER BY $orderBy LIMIT $pp OFFSET $off");

// Kategori untuk filter
$kategori = [];
$r = mysqli_query($mysqli,"SELECT * FROM kategori ORDER BY nama_kategori");
if($r) while($row = mysqli_fetch_assoc($r)) $kategori[] = $row;

// Total koleksi
$tot_buku = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM buku"))['n'];

$qp = http_build_query(array_filter(['cari'=>$cari,'kategori'=>$kid?:null,'sort'=>$sort!=='terbaru'?$sort:null]));
$bu = 'katalog_anggota.php?'.($qp?"$qp&":'');

// Palet warna cover buku — dirotasi berdasarkan id_buku
$covers = [
  ['bg'=>'#1a1a2e','accent'=>'#e94560','text'=>'#ffffff'],
  ['bg'=>'#0d3b66','accent'=>'#ffc233','text'=>'#ffffff'],
  ['bg'=>'#1b4332','accent'=>'#74c69d','text'=>'#ffffff'],
  ['bg'=>'#4a0e8f','accent'=>'#f7b731','text'=>'#ffffff'],
  ['bg'=>'#7b2d00','accent'=>'#ff9f43','text'=>'#ffffff'],
  ['bg'=>'#1d3557','accent'=>'#a8dadc','text'=>'#ffffff'],
  ['bg'=>'#3d0000','accent'=>'#ff6b6b','text'=>'#ffffff'],
  ['bg'=>'#0a3d62','accent'=>'#60a3bc','text'=>'#ffffff'],
  ['bg'=>'#1e3a2f','accent'=>'#badc58','text'=>'#ffffff'],
  ['bg'=>'#2c003e','accent'=>'#e056fd','text'=>'#ffffff'],
  ['bg'=>'#2d4059','accent'=>'#ea5455','text'=>'#ffffff'],
  ['bg'=>'#3c1642','accent'=>'#086375','text'=>'#ffffff'],
];

// Shapes dekoratif untuk cover
$shapes = [
  '<circle cx="130" cy="20" r="60" fill="rgba(255,255,255,.07)"/><circle cx="10" cy="140" r="80" fill="rgba(255,255,255,.05)"/><rect x="80" y="110" width="70" height="70" rx="8" fill="rgba(255,255,255,.04)" transform="rotate(20,115,145)"/>',
  '<rect x="90" y="-10" width="80" height="80" rx="10" fill="rgba(255,255,255,.08)" transform="rotate(30,130,30)"/><circle cx="20" cy="160" r="50" fill="rgba(255,255,255,.05)"/>',
  '<polygon points="140,10 170,70 110,70" fill="rgba(255,255,255,.08)"/><circle cx="30" cy="150" r="55" fill="rgba(255,255,255,.06)"/><rect x="70" y="100" width="40" height="40" fill="rgba(255,255,255,.04)" transform="rotate(45,90,120)"/>',
  '<circle cx="150" cy="30" r="45" fill="rgba(255,255,255,.07)"/><circle cx="150" cy="30" r="25" fill="rgba(255,255,255,.06)"/><rect x="0" y="130" width="60" height="60" rx="4" fill="rgba(255,255,255,.05)"/>',
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Katalog Buku · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- NAVBAR -->
<nav class="navbar px-4 py-3 sticky-top" style="background:#0f172a">
  <div class="d-flex align-items-center gap-2">
    <div class="rounded-2 bg-warning d-flex align-items-center justify-content-center" style="width:32px;height:32px">
      <img src="Adobe Express - file.png" width="36" class="rounded-2" onerror="this.style.display='none'">
    </div>
    <span class="text-white fw-bold fs-6">Perpustakaan 40</span>
    <span class="badge bg-warning text-dark ms-1" style="font-size:10px">Katalog</span>
  </div>
  <div class="d-flex align-items-center gap-3">
    <?php if($tot_denda > 0): ?>
    <span class="badge bg-danger rounded-pill">
      <i class="bi bi-exclamation-circle me-1"></i>Denda: Rp <?= number_format($tot_denda,0,',','.') ?>
    </span>
    <?php endif; ?>
    <a href="halaman_anggota.php" class="btn btn-sm btn-outline-light rounded-3">
      <i class="bi bi-arrow-left me-1"></i>Dashboard
    </a>
    <div class="dropdown">
      <button class="btn btn-sm btn-outline-light rounded-3 dropdown-toggle" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($nama) ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
        <li><h6 class="dropdown-header">Akun Saya</h6></li>
        <li><a class="dropdown-item" href="halaman_anggota.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container-lg py-4 px-3 px-md-4">

  <!-- HERO BANNER -->
  <div class="rounded-4 p-4 mb-4 text-white position-relative overflow-hidden" style="background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 60%,#0f4c75 100%);min-height:130px">
    <!-- Decorative SVG background -->
    <svg class="position-absolute top-0 end-0" width="300" height="130" xmlns="http://www.w3.org/2000/svg" style="opacity:.15">
      <rect x="200" y="-20" width="80" height="100" rx="10" fill="white" transform="rotate(20,240,30)"/>
      <rect x="240" y="20" width="60" height="80" rx="8" fill="white" transform="rotate(10,270,60)"/>
      <circle cx="160" cy="100" r="50" fill="white"/>
      <rect x="100" y="30" width="50" height="70" rx="6" fill="white" transform="rotate(-15,125,65)"/>
    </svg>
    <div class="position-relative">
      <h4 class="fw-bold mb-1"><i class="bi bi-collection-fill me-2 text-warning"></i>Katalog Buku</h4>
      <p class="mb-0 opacity-75 small">Temukan buku favoritmu dari <strong class="text-warning"><?= number_format($tot_buku,0,',','.') ?></strong> koleksi perpustakaan</p>
    </div>
  </div>

  <!-- FILTER TOOLBAR -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
      <form method="GET" action="katalog_anggota.php" id="frmFilter">
        <div class="row g-2 align-items-center">
          <!-- Search -->
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
              <input type="text" name="cari" id="inputCari" class="form-control border-start-0 ps-0"
                     placeholder="Cari judul, penulis, atau deskripsi…"
                     value="<?= htmlspecialchars($cari) ?>">
              <?php if($cari): ?>
              <button type="button" class="btn btn-light border" onclick="document.getElementById('inputCari').value='';this.closest('form').submit()">
                <i class="bi bi-x"></i>
              </button>
              <?php endif; ?>
            </div>
          </div>
          <!-- Kategori -->
          <div class="col-6 col-md-3">
            <select name="kategori" class="form-select" onchange="this.form.submit()">
              <option value="">📚 Semua Kategori</option>
              <?php foreach($kategori as $k): ?>
              <option value="<?= $k['id_kategori'] ?>" <?= $kid==(int)$k['id_kategori']?'selected':'' ?>>
                <?= htmlspecialchars($k['nama_kategori']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <!-- Sort -->
          <div class="col-6 col-md-2">
            <select name="sort" class="form-select" onchange="this.form.submit()">
              <option value="terbaru" <?= $sort==='terbaru'?'selected':'' ?>>Terbaru</option>
              <option value="judul"   <?= $sort==='judul'  ?'selected':'' ?>>A–Z Judul</option>
              <option value="penulis" <?= $sort==='penulis'?'selected':'' ?>>A–Z Penulis</option>
              <option value="tahun"   <?= $sort==='tahun'  ?'selected':'' ?>>Tahun Terbit</option>
            </select>
          </div>
          <!-- Tombol -->
          <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark fw-semibold flex-fill">
              <i class="bi bi-funnel me-1"></i>Filter
            </button>
            <?php if($cari || $kid || $sort!=='terbaru'): ?>
            <a href="katalog_anggota.php" class="btn btn-outline-secondary" title="Reset">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
            <?php endif; ?>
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
        <?php if($kid && isset($kategori)): foreach($kategori as $k){ if((int)$k['id_kategori']===$kid){ echo " · Kategori: <strong>".htmlspecialchars($k['nama_kategori'])."</strong>"; break; }} endif; ?>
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
      <a href="katalog_anggota.php" class="btn btn-dark rounded-3">Reset Pencarian</a>
    </div>
  </div>
  <?php else: ?>
  <div class="row g-3 g-md-4">
  <?php
  $no = $off;
  while($b = mysqli_fetch_assoc($data)):
    $no++;
    $pal   = $covers[($b['id_buku'] - 1) % count($covers)];
    $shp   = $shapes[($b['id_buku'] - 1) % count($shapes)];
    $judul = htmlspecialchars($b['judul_buku'] ?? '—');
    $penulis = htmlspecialchars($b['penulis'] ?? '—');
    $tahun   = htmlspecialchars($b['tahun_terbit'] ?? '');
    $kat     = htmlspecialchars($b['nama_kategori'] ?? '');
    $desk    = htmlspecialchars($b['deskripsi'] ?? '');
    $id_buku = (int)$b['id_buku'];

    // Inisial judul untuk cover
    $kata  = explode(' ', $b['judul_buku'] ?? 'B');
    $inisial = strtoupper(substr($kata[0], 0, 1));
    if(isset($kata[1])) $inisial .= strtoupper(substr($kata[1], 0, 1));

    // Truncate judul & deskripsi untuk cover
    $judulCover = mb_strlen($b['judul_buku']) > 40
      ? mb_substr($b['judul_buku'], 0, 40).'…'
      : $b['judul_buku'];
    $penulisCover = mb_strlen($b['penulis']) > 30
      ? mb_substr($b['penulis'], 0, 30).'…'
      : $b['penulis'];
  ?>
  <div class="col-6 col-md-4 col-lg-3">
    <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden"
         style="cursor:pointer;transition:transform .2s,box-shadow .2s"
         onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 24px rgba(0,0,0,.15)'"
         onmouseout="this.style.transform='';this.style.boxShadow=''"
         onclick="bukaBuku(<?= $id_buku ?>,'<?= addslashes($judul) ?>','<?= addslashes($penulis) ?>','<?= addslashes($tahun) ?>','<?= addslashes($desk) ?>','<?= addslashes($kat) ?>','<?= $pal['bg'] ?>','<?= $pal['accent'] ?>')">

      <!-- COVER BUKU (SVG dinamis) -->
      <div class="position-relative" style="aspect-ratio:2/3;background:<?= $pal['bg'] ?>;overflow:hidden">
        <!-- Layer SVG dekoratif -->
        <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg"
             viewBox="0 0 180 270" preserveAspectRatio="xMidYMid slice"
             class="position-absolute top-0 start-0">
          <?= $shp ?>
          <!-- Accent bar kiri (seperti punggung buku) -->
          <rect x="0" y="0" width="8" height="270" fill="<?= $pal['accent'] ?>"/>
          <!-- Garis dekoratif bawah -->
          <rect x="0" y="230" width="180" height="2" fill="rgba(255,255,255,.15)"/>
          <rect x="0" y="235" width="120" height="1" fill="rgba(255,255,255,.1)"/>
        </svg>

        <!-- Konten teks cover -->
        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-between p-3"
             style="padding-left:18px!important">
          <!-- Badge kategori -->
          <?php if($kat): ?>
          <div>
            <span class="badge rounded-pill px-2 py-1"
                  style="background:<?= $pal['accent'] ?>;color:<?= $pal['bg'] ?>;font-size:9px;font-weight:700;letter-spacing:.5px">
              <?= mb_strtoupper(mb_substr($kat,0,12)) ?>
            </span>
          </div>
          <?php else: ?>
          <div></div>
          <?php endif; ?>

          <!-- Inisial besar di tengah -->
          <div class="text-center" style="opacity:.18">
            <span style="font-size:72px;font-weight:900;color:white;line-height:1;font-family:Georgia,serif;user-select:none">
              <?= $inisial ?>
            </span>
          </div>

          <!-- Info bawah -->
          <div>
            <div style="font-size:11px;font-weight:700;color:white;line-height:1.3;margin-bottom:4px;
                        text-shadow:0 1px 3px rgba(0,0,0,.5);word-break:break-word">
              <?= htmlspecialchars($judulCover) ?>
            </div>
            <div style="font-size:9px;color:rgba(255,255,255,.7);font-weight:500">
              <?= htmlspecialchars($penulisCover) ?>
            </div>
            <?php if($tahun): ?>
            <div style="font-size:9px;color:<?= $pal['accent'] ?>;font-weight:700;margin-top:2px"><?= $tahun ?></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Efek shine -->
        <div class="position-absolute top-0 end-0 h-100"
             style="width:30%;background:linear-gradient(to right,transparent,rgba(255,255,255,.04));pointer-events:none"></div>
      </div>

      <!-- CARD BODY INFO -->
      <div class="card-body p-3">
        <h6 class="fw-bold mb-1 lh-sm" style="font-size:13px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
          <?= $judul ?>
        </h6>
        <p class="text-muted mb-2" style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
          <i class="bi bi-person me-1"></i><?= $penulis ?>
        </p>
        <div class="d-flex align-items-center justify-content-between">
          <?php if($kat): ?>
          <span class="badge rounded-pill" style="font-size:9px;background:<?= $pal['bg'] ?>20;color:<?= $pal['bg'] ?>;border:1px solid <?= $pal['bg'] ?>30">
            <?= $kat ?>
          </span>
          <?php else: ?>
          <span></span>
          <?php endif; ?>
          <?php if($tahun): ?>
          <small class="text-muted" style="font-size:10px"><?= $tahun ?></small>
          <?php endif; ?>
        </div>
      </div>

      <!-- CARD FOOTER -->
      <div class="card-footer bg-white border-top-0 pt-0 pb-3 px-3">
        <button class="btn btn-sm w-100 fw-semibold rounded-3"
                style="background:<?= $pal['bg'] ?>;color:white;font-size:12px"
                onclick="event.stopPropagation();bukaBuku(<?= $id_buku ?>,'<?= addslashes($judul) ?>','<?= addslashes($penulis) ?>','<?= addslashes($tahun) ?>','<?= addslashes($desk) ?>','<?= addslashes($kat) ?>','<?= $pal['bg'] ?>','<?= $pal['accent'] ?>')">
          <i class="bi bi-eye me-1"></i>Lihat Detail
        </button>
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
        $awal_pg = max(1, $hal-2);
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

</div><!-- /container -->

<!-- MODAL DETAIL BUKU -->
<div class="modal fade" id="mDetail" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
  <!-- Header cover -->
  <div id="mCoverHeader" class="position-relative p-4 d-flex align-items-end gap-3" style="min-height:140px">
    <svg id="mCoverSvg" class="position-absolute top-0 start-0 w-100 h-100"
         xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
      <circle cx="300" cy="30" r="100" fill="rgba(255,255,255,.07)"/>
      <circle cx="0" cy="140" r="80" fill="rgba(255,255,255,.05)"/>
      <rect id="mAccentBar" x="0" y="0" width="6" height="200" fill="white"/>
    </svg>
    <div class="position-relative d-flex gap-3 align-items-center">
      <div id="mCoverIcon" class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow"
           style="width:64px;height:88px;background:rgba(255,255,255,.15)">
        <i class="bi bi-book-half text-white" style="font-size:28px"></i>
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
  <!-- Body -->
  <div class="modal-body px-4 py-3">
    <div class="row g-3 mb-3">
      <div class="col-6">
        <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Penulis</div>
        <div id="mInfoPenulis" class="fw-semibold small"></div>
      </div>
      <div class="col-6">
        <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Tahun Terbit</div>
        <div id="mInfoTahun" class="fw-semibold small"></div>
      </div>
    </div>
    <div class="mb-0">
      <div class="text-muted fw-bold mb-2" style="font-size:10px;text-transform:uppercase;letter-spacing:.8px">Sinopsis</div>
      <div id="mDeskripsi" class="small text-secondary lh-lg" style="min-height:48px"></div>
    </div>
  </div>
  <div class="modal-footer border-0 pt-0 gap-2">
    <button class="btn btn-light rounded-3 fw-semibold" data-bs-dismiss="modal">Tutup</button>
  </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
function bukaBuku(id, judul, penulis, tahun, deskripsi, kategori, bgColor, accentColor) {
  // Set header warna
  document.getElementById('mCoverHeader').style.background =
    `linear-gradient(135deg, ${bgColor} 0%, ${bgColor}cc 100%)`;
  document.getElementById('mAccentBar').setAttribute('fill', accentColor);
  document.getElementById('mCoverIcon').style.background = `${accentColor}33`;

  // Isi konten
  document.getElementById('mJudul').textContent      = judul;
  document.getElementById('mPenulis').textContent     = penulis || '—';
  document.getElementById('mInfoPenulis').textContent = penulis || '—';
  document.getElementById('mInfoTahun').textContent   = tahun   || '—';
  document.getElementById('mDeskripsi').textContent   = deskripsi || 'Tidak ada sinopsis tersedia.';

  const katBadge = document.getElementById('mKatBadge');
  katBadge.innerHTML = kategori
    ? `<span class="badge rounded-pill px-2" style="background:${accentColor};color:${bgColor};font-size:10px">${kategori}</span>`
    : '';

  new bootstrap.Modal(document.getElementById('mDetail')).show();
}

// Auto-submit saat ketik di search (debounce 600ms)
let debounceTimer;
document.getElementById('inputCari').addEventListener('input', function() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    document.getElementById('frmFilter').submit();
  }, 600);
});
</script>
</body>
</html>