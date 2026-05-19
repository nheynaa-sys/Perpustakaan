<?php
$aktif = $aktif ?? '';
?>
<div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark"
     style="width:260px;min-height:100vh;position:fixed;top:0;left:0;overflow-y:auto;z-index:100">

  <a href="halaman_admin.php" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-3">
    <img src="Adobe Express - file.png" width="36" class="rounded-2">
    <span class="fw-bold">Perpustakaan 40</span>
  </a>
  <hr class="border-secondary my-0 mb-2">

  
  <small class="text-secondary fw-bold text-uppercase px-2 mb-1" style="font-size:10px;letter-spacing:1.2px">Utama</small>
  <ul class="nav nav-pills flex-column mb-2 gap-1">
    <li><a href="halaman_admin.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='dashboard'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a></li>
    <li><a href="katalog_buku.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='katalog'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-book"></i> Katalog Buku
    </a></li>
    <li><a href="data_anggota.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='anggota'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-people"></i> Data Anggota
    </a></li>
  </ul>

  
  <small class="text-secondary fw-bold text-uppercase px-2 mb-1" style="font-size:10px;letter-spacing:1.2px">Transaksi</small>
  <ul class="nav nav-pills flex-column mb-2 gap-1">
    <li><a href="peminjaman.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='peminjaman'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-arrow-left-right"></i> Peminjaman
    </a></li>
    <li><a href="pengembalian.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='pengembalian'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-arrow-return-left"></i> Pengembalian
    </a></li>
    <li><a href="denda.php"
           class="nav-link d-flex align-items-center gap-2 <?= $aktif==='denda'?'active bg-warning text-dark fw-semibold':'text-white' ?>">
      <i class="bi bi-exclamation-triangle"></i> Denda
    </a></li>
  </ul>


  <hr class="border-secondary">

  <div class="d-flex align-items-center gap-2 mb-2">
    <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center flex-shrink-0"
         style="width:32px;height:32px">
      <i class="bi bi-person-fill text-dark"></i>
    </div>
    <div>
      <div class="text-white fw-semibold" style="font-size:13px"><?= htmlspecialchars($_SESSION['email'] ?? 'Admin') ?></div>
      <small class="text-secondary">Administrator</small>
    </div>
  </div>
  <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
    <i class="bi bi-box-arrow-right me-1"></i>Logout
  </a>

</div>