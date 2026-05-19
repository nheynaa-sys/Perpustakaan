<?php
// contoh jika nanti pakai session
// session_start();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Perpustakaan</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link rel="stylesheet" href="stylee.css">

</head>

<body>

<div class="d-flex">

<div class="sidebar text-white">

<div class="d-flex align-items-center mb-4">
    <img src="assets/img/logo.png" width="40" class="me-2">
    <div>
        <h5 class="mb-0 fw-bold">Perpustakaan 40</h5>
    </div>
</div>

<h6>Utama</h6>
<ul class="nav flex-column">
<li><a class="nav-link active" href="#"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
<li><a class="nav-link" href="#"><i class="bi bi-book me-2"></i>Katalog Buku</a></li>
<li><a class="nav-link" href="#"><i class="bi bi-people me-2"></i>Data Anggota</a></li>
</ul>

<h6>Transaksi</h6>
<ul class="nav flex-column">
<li><a class="nav-link" href="#"><i class="bi bi-arrow-left-right me-2"></i>Peminjaman</a></li>
<li><a class="nav-link" href="#"><i class="bi bi-arrow-return-left me-2"></i>Pengembalian</a></li>
<li><a class="nav-link" href="#"><i class="bi bi-exclamation-triangle me-2"></i>Denda</a></li>
</ul>

<h6>Laporan</h6>
<ul class="nav flex-column">
<li><a class="nav-link" href="#"><i class="bi bi-bar-chart me-2"></i>Laporan Peminjaman</a></li>
<li><a class="nav-link" href="#"><i class="bi bi-graph-up me-2"></i>Buku Terpopuler</a></li>
</ul>

</div>

<div class="flex-fill p-4">

<div class="topbar">
<h4 class="fw-bold">Dashboard</h4>
<div>
<span class="text-muted me-3">
<i class="bi bi-calendar3"></i> 
<?php echo date("l, d F Y"); ?>
</span>
<a href="logout.php" class="btn btn-danger btn-sm">Log out</a>
</div>
</div>

<div class="welcome-box mb-4">
<h4>Selamat Datang, Admin! 👋</h4>
<p class="mb-0">Berikut ringkasan aktivitas perpustakaan hari ini.</p>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>