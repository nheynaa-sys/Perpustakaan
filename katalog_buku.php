<?php
session_start();
include 'koneksi.php';
if (!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') {
  header("location:index.php");
  exit;
}

// HAPUS
if (isset($_GET['hapus'])) {
  mysqli_query($mysqli, "DELETE FROM buku WHERE id_buku=" . (int) $_GET['hapus']);
  header("location:katalog_buku.php?pesan=hapus");
  exit;
}

if (isset($_POST['tambah'])) {
  $jd = mysqli_real_escape_string($mysqli, trim($_POST['judul']));
  $pn = mysqli_real_escape_string($mysqli, trim($_POST['penulis']));
  $th = mysqli_real_escape_string($mysqli, trim($_POST['tahun']));
  $ds = mysqli_real_escape_string($mysqli, trim($_POST['deskripsi']));
  $ik = (int) $_POST['id_kategori'];

  $img = '';

  if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
    $namaFile = $_FILES['gambar']['name'];
    $tmp = $_FILES['gambar']['tmp_name'];

    $ext = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if (in_array($ext, $allowed)) {
      $img = time() . '_' . $namaFile;
      move_uploaded_file($tmp, "uploads/" . $img);
    } else {
      $err = "Format gambar harus JPG/PNG!";
    }
  }

  if (!isset($err)) {
    mysqli_query($mysqli, "INSERT INTO buku(id_kategori,judul_buku,penulis,tahun_terbit,deskripsi,gambar) 
    VALUES('$ik','$jd','$pn','$th','$ds','$img')")
      ? header("location:katalog_buku.php?pesan=tambah") && exit
      : $err = mysqli_error($mysqli);
  }
}

// Tambah Kategori
if (isset($_POST['tambahKategori'])) {
  $nm = mysqli_real_escape_string($mysqli, trim($_POST['nama_kategori'] ?? ''));

  mysqli_query($mysqli, "INSERT INTO kategori(nama_kategori) VALUES ('$nm')")
    ? header("location:katalog_buku.php?pesan=tambahKategori") && exit
    : $err = mysqli_error($mysqli);
}

// EDIT
if (isset($_POST['edit'])) {
  $id = (int) $_POST['id'];
  $jd = mysqli_real_escape_string($mysqli, trim($_POST['judul']));
  $pn = mysqli_real_escape_string($mysqli, trim($_POST['penulis']));
  $th = mysqli_real_escape_string($mysqli, trim($_POST['tahun']));
  $ds = mysqli_real_escape_string($mysqli, trim($_POST['deskripsi']));
  $ik = (int) $_POST['id_kategori'];

  // FIX #5: gambar_lama wajib ada agar gambar tidak hilang saat edit tanpa upload ulang
  $img = mysqli_real_escape_string($mysqli, trim($_POST['gambar_lama'] ?? ''));

  if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
    $namaFile = $_FILES['gambar']['name'];
    $tmp = $_FILES['gambar']['tmp_name'];

    $ext = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if (in_array($ext, $allowed)) {
      $img = time() . '_' . $namaFile;
      move_uploaded_file($tmp, "uploads/" . $img);
    }
  }

  mysqli_query($mysqli, "UPDATE buku SET 
    id_kategori='$ik',
    judul_buku='$jd',
    penulis='$pn',
    tahun_terbit='$th',
    deskripsi='$ds',
    gambar='$img'
    WHERE id_buku=$id")
    ? header("location:katalog_buku.php?pesan=edit") && exit
    : $err = mysqli_error($mysqli);
}

// FILTER & PAGINATION
$cari = trim($_GET['cari'] ?? '');
$kid = (int) ($_GET['kategori'] ?? 0);
$sc = mysqli_real_escape_string($mysqli, $cari);
$where = "WHERE 1=1";
if ($cari)
  $where .= " AND (b.judul_buku LIKE '%$sc%' OR b.penulis LIKE '%$sc%')";
if ($kid)
  $where .= " AND b.id_kategori=$kid";

$pp = 12;
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$off = ($hal - 1) * $pp;
$join = "FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori";
$total = (int) mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT COUNT(*) n $join $where"))['n'];
$tpg = max(1, (int) ceil($total / $pp));
$data = mysqli_query($mysqli, "SELECT b.*,k.nama_kategori $join $where ORDER BY b.id_buku DESC LIMIT $pp OFFSET $off");

// Kategori untuk dropdown
$kategori = [];
$r = mysqli_query($mysqli, "SELECT * FROM kategori ORDER BY nama_kategori");
if ($r)
  while ($row = mysqli_fetch_assoc($r))
    $kategori[] = $row;

$tot_buku = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT COUNT(*) n FROM buku"))['n'];

$warna_list = ['primary', 'success', 'danger', 'warning', 'info', 'secondary', 'dark', 'primary', 'success', 'danger'];
$qp = http_build_query(array_filter(['cari' => $cari, 'kategori' => $kid ?: null]));
$bu = 'katalog_buku.php?' . ($qp ? "$qp&" : '');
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

  <div class="d-flex" style="min-height:100vh">
    <?php $aktif = 'katalog';
    include 'sidebar.php'; ?>

    <div class="flex-fill p-4" style="margin-left:260px">

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-0"><i class="bi bi-book-fill me-2 text-warning"></i>Katalog Buku</h4>
          <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
        </div>
      </div>

      <?php
      // FIX #1: typo 'succes' diperbaiki menjadi 'success'
      $msg = [
        'tambahKategori' => ['success', 'Kategori berhasil ditambahkan!'],
        'tambah'         => ['success', 'Buku berhasil ditambahkan!'],
        'edit'           => ['success', 'Data buku berhasil diperbarui!'],
        'hapus'          => ['danger',  'Buku berhasil dihapus!'],
      ];
      if (isset($_GET['pesan']) && isset($msg[$_GET['pesan']])):
        [$tp, $tx] = $msg[$_GET['pesan']]; ?>
        <div class="alert alert-<?= $tp ?> alert-dismissible d-flex gap-2 align-items-center rounded-3">
          <i class="bi bi-<?= $tp === 'success' ? 'check-circle-fill' : 'trash-fill' ?>"></i>
          <small class="fw-semibold"><?= $tx ?></small>
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
      <?php endif;
      if (isset($err)): ?>
        <div class="alert alert-danger rounded-3"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
              <div class="rounded-3 bg-warning-subtle d-inline-flex p-2 mb-2">
                <i class="bi bi-book fs-5 text-warning"></i>
              </div>
              <h4 class="fw-bold mb-0"><?= $tot_buku ?></h4>
              <small class="text-muted">Total Koleksi</small>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
          <form method="GET" action="katalog_buku.php" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="max-width:300px">
              <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
              <input type="text" name="cari" class="form-control" placeholder="Cari judul atau penulis…"
                value="<?= htmlspecialchars($cari) ?>">
            </div>
            <select name="kategori" class="form-select" style="width:auto" onchange="this.form.submit()">
              <option value="">Semua Kategori</option>
              <?php foreach ($kategori as $k): ?>
                <option value="<?= $k['id_kategori'] ?>" <?= $kid == (int) $k['id_kategori'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-dark fw-semibold"><i class="bi bi-search me-1"></i>Cari</button>
            <?php if ($cari || $kid): ?>
              <a href="katalog_buku.php" class="btn btn-secondary fw-semibold"><i class="bi bi-x me-1"></i>Reset</a>
            <?php endif; ?>
            <!-- FIX #4: hanya tombol terakhir yang pakai ms-auto agar tidak tumpang tindih -->
            <button type="button" class="btn btn-warning fw-semibold ms-auto" data-bs-toggle="modal"
              data-bs-target="#mTambahKategori">
              <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
            </button>
            <button type="button" class="btn btn-warning fw-semibold" data-bs-toggle="modal"
              data-bs-target="#mTambahBuku">
              <i class="bi bi-plus-lg me-1"></i> Tambah Buku
            </button>
          </form>
        </div>
      </div>


      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="px-4 py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">#</th>
                <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Buku</th>
                <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Penulis</th>
                <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Kategori</th>
                <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Tahun</th>
                <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = $off;
              if (!$data || mysqli_num_rows($data) == 0): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-book display-6 d-block mb-2 opacity-25"></i>
                    <strong>Belum ada data buku</strong>
                  </td>
                </tr>
              <?php else:
                while ($b = mysqli_fetch_assoc($data)):
                  $no++;
                  $warna = $warna_list[($no - 1) % count($warna_list)];
                  $img = htmlspecialchars($b['gambar'] ?? '', ENT_QUOTES);
                  $jd = htmlspecialchars($b['judul_buku'] ?? '', ENT_QUOTES);
                  $pn = htmlspecialchars($b['penulis'] ?? '', ENT_QUOTES);
                  $th = htmlspecialchars($b['tahun_terbit'] ?? '', ENT_QUOTES);
                  $ds = htmlspecialchars($b['deskripsi'] ?? '', ENT_QUOTES);
                  $ik = (int) $b['id_kategori'];
                  $kat = htmlspecialchars($b['nama_kategori'] ?? '-');
                  ?>
                  <tr>
                    <td class="px-4 text-muted fw-semibold" style="font-size:12px"><?= str_pad($no, 3, '0', STR_PAD_LEFT) ?>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <?php if (!empty($b['gambar'])): ?>
                          <img src="uploads/<?= $img ?>" alt="<?= $jd ?>"
                            class="rounded-2 flex-shrink-0 object-fit-cover"
                            style="width:36px;height:48px;object-fit:cover;border:1px solid #e2e8f0"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                          <div class="rounded-2 bg-<?= $warna ?> d-none align-items-center justify-content-center text-white flex-shrink-0"
                            style="width:36px;height:48px"><i class="bi bi-book-fill" style="font-size:16px"></i></div>
                        <?php else: ?>
                          <div class="rounded-2 bg-<?= $warna ?> d-flex align-items-center justify-content-center text-white flex-shrink-0"
                            style="width:36px;height:48px"><i class="bi bi-book-fill" style="font-size:16px"></i></div>
                        <?php endif; ?>
                        <div class="fw-semibold"
                          style="font-size:13px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
                          title="<?= $jd ?>">
                          <?= htmlspecialchars($b['judul_buku'] ?? '-') ?>
                        </div>
                      </div>
                    </td>
                    <td style="font-size:13px"><?= htmlspecialchars($b['penulis'] ?? '-') ?></td>
                    <td><span
                        class="badge bg-<?= $warna ?> bg-opacity-10 text-<?= $warna ?> fw-semibold rounded-pill"><?= $kat ?></span>
                    </td>
                    <td style="font-size:13px"><?= htmlspecialchars($b['tahun_terbit'] ?? '-') ?></td>
                    <td>
                      <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-light border" title="Detail"
                          onclick="lihatDetail('<?= $jd ?>','<?= $pn ?>','<?= $th ?>','<?= $ds ?>','<?= $kat ?>','<?= $warna ?>')">
                          <i class="bi bi-eye"></i>
                        </button>
                        <!-- FIX #5: kirim gambar_lama agar gambar tidak hilang saat edit tanpa upload ulang -->
                        <button class="btn btn-sm btn-light border" title="Edit"
                          onclick="bukaEdit(<?= $b['id_buku'] ?>,'<?= $jd ?>','<?= $pn ?>','<?= $th ?>','<?= $ds ?>',<?= $ik ?>,'<?= $img ?>')">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <a href="katalog_buku.php?hapus=<?= $b['id_buku'] ?>" class="btn btn-sm btn-light border text-danger"
                          title="Hapus" onclick="return confirm('Hapus buku <?= $jd ?>?')">
                          <i class="bi bi-trash"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>


        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 px-4">
          <small class="text-muted">Menampilkan <?= $total > 0 ? $off + 1 : 0 ?>–<?= min($off + $pp, $total) ?> dari
            <strong><?= $total ?></strong> buku</small>
          <nav>
            <ul class="pagination pagination-sm mb-0 gap-1">
              <li class="page-item <?= $hal <= 1 ? 'disabled' : '' ?>">
                <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $hal - 1 ?>"><i class="bi bi-chevron-left"></i></a>
              </li>
              <?php for ($h = 1; $h <= $tpg; $h++): ?>
                <li class="page-item <?= $h == $hal ? 'active' : '' ?>">
                  <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $h ?>"><?= $h ?></a>
                </li>
              <?php endfor; ?>
              <li class="page-item <?= $hal >= $tpg ? 'disabled' : '' ?>">
                <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $hal + 1 ?>"><i class="bi bi-chevron-right"></i></a>
              </li>
            </ul>
          </nav>
        </div>
      </div>

    </div>
  </div>

  <!-- FIX #2 & #3: judul modal diperbaiki & textarea diganti input text -->
  <div class="modal fade" id="mTambahKategori" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-tags-fill text-warning me-2"></i>Tambah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="katalog_buku.php">
          <div class="modal-body px-4 py-3">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label fw-semibold small">Nama Kategori</label>
                <input type="text" name="nama_kategori" class="form-control rounded-3"
                  placeholder="Contoh: Fiksi, Non-Fiksi, dll" required>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0 gap-2">
            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="tambahKategori" class="btn btn-warning fw-bold rounded-3">
              <i class="bi bi-floppy me-1"></i> Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="mTambahBuku" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-book-fill text-warning me-2"></i>Tambah Buku</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="katalog_buku.php" enctype="multipart/form-data">
          <div class="modal-body px-4 py-3">
            <div class="row g-3">
              <div class="col-12"><label class="form-label fw-semibold small">Judul Buku *</label>
                <input type="text" name="judul" class="form-control rounded-3" placeholder="Judul buku" required>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Penulis *</label>
                <input type="text" name="penulis" class="form-control rounded-3" placeholder="Nama penulis" required>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Tahun Terbit</label>
                <input type="text" name="tahun" class="form-control rounded-3" placeholder="2024">
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Kategori</label>
                <select name="id_kategori" class="form-select rounded-3">
                  <option value="0">-- Pilih Kategori --</option>
                  <?php foreach ($kategori as $k): ?>
                    <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Gambar Buku</label>
                <input type="file" name="gambar" class="form-control rounded-3" accept=".jpg,.jpeg,.png">
              </div>
              <div class="col-12"><label class="form-label fw-semibold small">Deskripsi</label>
                <textarea name="deskripsi" class="form-control rounded-3" rows="3"
                  placeholder="Sinopsis singkat buku..."></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0 gap-2">
            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="tambah" class="btn btn-warning fw-bold rounded-3">
              <i class="bi bi-floppy me-1"></i> Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="mEdit" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Buku</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="katalog_buku.php" enctype="multipart/form-data">
          <input type="hidden" name="id" id="eId">
          <!-- FIX #5: field hidden gambar_lama ditambahkan -->
          <input type="hidden" name="gambar_lama" id="eGambarLama">
          <div class="modal-body px-4 py-3">
            <div class="row g-3">
              <div class="col-12"><label class="form-label fw-semibold small">Judul Buku *</label>
                <input type="text" name="judul" id="eJudul" class="form-control rounded-3" required>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Penulis *</label>
                <input type="text" name="penulis" id="ePenulis" class="form-control rounded-3" required>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Tahun Terbit</label>
                <input type="text" name="tahun" id="eTahun" class="form-control rounded-3">
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Kategori</label>
                <select name="id_kategori" id="eKategori" class="form-select rounded-3">
                  <option value="0">-- Pilih Kategori --</option>
                  <?php foreach ($kategori as $k): ?>
                    <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label fw-semibold small">Ganti Gambar <span class="text-muted fw-normal"></span></label>
                <input type="file" name="gambar" class="form-control rounded-3" accept=".jpg,.jpeg,.png">
              </div>
              <div class="col-12"><label class="form-label fw-semibold small">Deskripsi</label>
                <textarea name="deskripsi" id="eDeskripsi" class="form-control rounded-3" rows="3"></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0 gap-2">
            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="edit" class="btn btn-warning fw-bold rounded-3">
              <i class="bi bi-floppy me-1"></i> Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="mDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-book text-warning me-2"></i>Detail Buku</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body px-4" id="isiDetail"></div>
        <div class="modal-footer border-0">
          <button class="btn btn-light rounded-3" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function lihatDetail(judul, penulis, tahun, deskripsi, kategori, warna) {
      document.getElementById('isiDetail').innerHTML = `
    <div class="rounded-4 p-4 d-flex align-items-center gap-3 mb-3" style="background:#0f172a">
      <div class="rounded-3 bg-${warna} d-flex align-items-center justify-content-center text-white flex-shrink-0"
           style="width:60px;height:80px"><i class="bi bi-book-half fs-3"></i></div>
      <div>
        <div class="text-white fw-bold mb-1">${judul}</div>
        <div class="text-white-50 small mb-2">${penulis} · ${tahun}</div>
        <span class="badge bg-warning text-dark">${kategori}</span>
      </div>
    </div>
    <div class="pb-2 small">
      <div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Sinopsis</div>
      <div>${deskripsi || 'Tidak ada deskripsi.'}</div>
    </div>`;
      new bootstrap.Modal(document.getElementById('mDetail')).show();
    }

    // FIX #5: tambah parameter gambarLama dan isi eGambarLama
    function bukaEdit(id, judul, penulis, tahun, deskripsi, idKat, gambarLama) {
      document.getElementById('eId').value = id;
      document.getElementById('eJudul').value = judul;
      document.getElementById('ePenulis').value = penulis;
      document.getElementById('eTahun').value = tahun;
      document.getElementById('eDeskripsi').value = deskripsi;
      document.getElementById('eKategori').value = idKat;
      document.getElementById('eGambarLama').value = gambarLama;
      new bootstrap.Modal(document.getElementById('mEdit')).show();
    }
  </script>
</body>

</html>