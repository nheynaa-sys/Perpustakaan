<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') { header("location:index.php"); exit; }

// HAPUS
if(isset($_GET['hapus'])){
  mysqli_query($mysqli,"DELETE FROM user WHERE id_user=".(int)$_GET['hapus']);
  header("location:data_anggota.php?pesan=hapus"); exit;
}
// TAMBAH
if(isset($_POST['tambah'])){
  $nm = mysqli_real_escape_string($mysqli,trim($_POST['nama']));
  $un = mysqli_real_escape_string($mysqli,trim($_POST['username']));
  $pw = mysqli_real_escape_string($mysqli,trim($_POST['password']));
  $hp = mysqli_real_escape_string($mysqli,trim($_POST['hp']));
  $em = mysqli_real_escape_string($mysqli,trim($_POST['email']));
  $al = mysqli_real_escape_string($mysqli,trim($_POST['alamat']));
  mysqli_query($mysqli,"INSERT INTO user(nama_lengkap,username,password,no_handphone,email,alamat,level) VALUES('$nm','$un','$pw','$hp','$em','$al','anggota')")
    ? header("location:data_anggota.php?pesan=tambah") && exit
    : $err = mysqli_error($mysqli);
}
// EDIT
if(isset($_POST['edit'])){
  $id = (int)$_POST['id'];
  $nm = mysqli_real_escape_string($mysqli,trim($_POST['nama']));
  $un = mysqli_real_escape_string($mysqli,trim($_POST['username']));
  $hp = mysqli_real_escape_string($mysqli,trim($_POST['hp']));
  $em = mysqli_real_escape_string($mysqli,trim($_POST['email']));
  $al = mysqli_real_escape_string($mysqli,trim($_POST['alamat']));
  $lv = mysqli_real_escape_string($mysqli,$_POST['level']);
  $pw_sql = !empty($_POST['password']) ? ",password='".mysqli_real_escape_string($mysqli,trim($_POST['password']))."'" : '';
  mysqli_query($mysqli,"UPDATE user SET nama_lengkap='$nm',username='$un'$pw_sql,no_handphone='$hp',email='$em',alamat='$al',level='$lv' WHERE id_user=$id")
    ? header("location:data_anggota.php?pesan=edit") && exit
    : $err = mysqli_error($mysqli);
}

// FILTER & PAGINATION
$cari  = trim($_GET['cari']  ?? '');
$level = trim($_GET['level'] ?? '');
$sc    = mysqli_real_escape_string($mysqli,$cari);
$sl    = mysqli_real_escape_string($mysqli,$level);
$where = "WHERE level='anggota'";
if($cari)  $where .= " AND (nama_lengkap LIKE '%$sc%' OR username LIKE '%$sc%' OR email LIKE '%$sc%')";
if($level) $where  = "WHERE level='$sl'";

$pp    = 8; $hal = max(1,(int)($_GET['hal']??1)); $off = ($hal-1)*$pp;
$total = (int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM user $where"))['n'];
$tpg   = max(1,(int)ceil($total/$pp));
$data  = mysqli_query($mysqli,"SELECT * FROM user $where ORDER BY id_user DESC LIMIT $pp OFFSET $off");

$tot_anggota = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM user WHERE level='anggota'"))['n'];
$tot_admin   = mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n FROM user WHERE level='admin'"))['n'];

function inisial($n){$w=explode(' ',trim($n));$o='';foreach(array_slice($w,0,2)as$k)if($k)$o.=strtoupper($k[0]);return$o?:'?';}
$pal=['primary','success','danger','warning','info','secondary','dark'];
$qp = http_build_query(array_filter(['cari'=>$cari,'level'=>$level]));
$bu = 'data_anggota.php?'.($qp?"$qp&":'');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Anggota · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height:100vh">
  <?php $aktif='anggota'; include 'sidebar.php'; ?>

  <div class="flex-fill p-4" style="margin-left:260px">

     
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-warning"></i>Data Anggota</h4>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
      </div>
    </div>

    <?php
    $msg = ['tambah'=>['success','Anggota berhasil ditambahkan!'],'edit'=>['success','Data anggota berhasil diperbarui!'],'hapus'=>['danger','Anggota berhasil dihapus!']];
    if(isset($_GET['pesan']) && isset($msg[$_GET['pesan']])): [$tp,$tx]=$msg[$_GET['pesan']]; ?>
    <div class="alert alert-<?= $tp ?> alert-dismissible d-flex gap-2 align-items-center rounded-3">
      <i class="bi bi-<?= $tp==='success'?'check-circle-fill':'trash-fill' ?>"></i>
      <small class="fw-semibold"><?= $tx ?></small>
      <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; if(isset($err)): ?>
    <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>
 
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body">
            <div class="rounded-3 bg-primary-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-people fs-5 text-primary"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $tot_anggota ?></h4>
            <small class="text-muted">Total Anggota</small>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body">
            <div class="rounded-3 bg-warning-subtle d-inline-flex p-2 mb-2">
              <i class="bi bi-shield-check fs-5 text-warning"></i>
            </div>
            <h4 class="fw-bold mb-0"><?= $tot_admin ?></h4>
            <small class="text-muted">Admin</small>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-3">
      <div class="card-body">
        <form method="GET" action="data_anggota.php" class="d-flex gap-2 flex-wrap align-items-center">
          <?php if($level):?><input type="hidden" name="level" value="<?= htmlspecialchars($level) ?>"><?php endif;?>
          <div class="input-group" style="max-width:320px">
            <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="cari" class="form-control" placeholder="Cari nama, username, email…" value="<?= htmlspecialchars($cari) ?>">
          </div>
          <select name="level" class="form-select" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua Role</option>
            <option value="anggota" <?= $level==='anggota'?'selected':'' ?>>Anggota</option>
            <option value="admin"   <?= $level==='admin'  ?'selected':'' ?>>Admin</option>
          </select>
          <button type="submit" class="btn btn-dark fw-semibold"><i class="bi bi-search me-1"></i>Cari</button>
          <?php if($cari||$level):?>
          <a href="data_anggota.php" class="btn btn-secondary fw-semibold"><i class="bi bi-x me-1"></i>Reset</a>
          <?php endif;?>
          <button type="button" class="btn btn-warning fw-semibold ms-auto" data-bs-toggle="modal" data-bs-target="#mTambah">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Anggota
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
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Anggota</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Email</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">No. HP</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Role</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php $no=$off;
          if(!$data||mysqli_num_rows($data)==0): ?>
          <tr><td colspan="6" class="text-center py-5 text-muted">
            <i class="bi bi-people display-6 d-block mb-2 opacity-25"></i>
            <strong>Belum ada data anggota</strong>
          </td></tr>
          <?php else: while($u=mysqli_fetch_assoc($data)):
            $no++;
            $warna = $pal[($no-1)%count($pal)];
            $ini = inisial($u['nama_lengkap']??'?');
            $nm = htmlspecialchars($u['nama_lengkap']??'',ENT_QUOTES);
            $un = htmlspecialchars($u['username']??'',ENT_QUOTES);
            $em = htmlspecialchars($u['email']??'',ENT_QUOTES);
            $hp = htmlspecialchars($u['no_handphone']??'',ENT_QUOTES);
            $al = htmlspecialchars($u['alamat']??'',ENT_QUOTES);
            $lv = htmlspecialchars($u['level']??'',ENT_QUOTES);
          ?>
          <tr>
            <td class="px-4 text-muted fw-semibold" style="font-size:12px"><?= str_pad($no,3,'0',STR_PAD_LEFT) ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="rounded-2 bg-<?= $warna ?> d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                     style="width:36px;height:36px;font-size:12px"><?= $ini ?></div>
                <div>
                  <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($u['nama_lengkap']??'-') ?></div>
                  <small class="text-muted">@<?= htmlspecialchars($u['username']??'') ?></small>
                </div>
              </div>
            </td>
            <td style="font-size:13px"><?= htmlspecialchars($u['email']??'-') ?></td>
            <td style="font-size:13px"><?= htmlspecialchars($u['no_handphone']??'-') ?></td>
            <td>
              <span class="badge rounded-pill <?= $u['level']==='admin'?'bg-warning text-dark':'bg-primary' ?>">
                <?= ucfirst($u['level']??'') ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-light border" title="Detail"
                  onclick="lihatDetail('<?=$nm?>','<?=$un?>','<?=$em?>','<?=$hp?>','<?=$al?>','<?=$lv?>','<?=$warna?>','<?=$ini?>')">
                  <i class="bi bi-eye"></i>
                </button>
                <button class="btn btn-sm btn-light border" title="Edit"
                  onclick="bukaEdit(<?=$u['id_user']?>,'<?=$nm?>','<?=$un?>','<?=$em?>','<?=$hp?>','<?=$al?>','<?=$lv?>')">
                  <i class="bi bi-pencil"></i>
                </button>
                <a href="data_anggota.php?hapus=<?=$u['id_user']?>" class="btn btn-sm btn-light border text-danger"
                   title="Hapus" onclick="return confirm('Hapus anggota <?=$nm?>?')">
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
        <small class="text-muted">Menampilkan <?= $total>0?$off+1:0 ?>–<?= min($off+$pp,$total) ?> dari <strong><?= $total ?></strong> anggota</small>
        <nav>
          <ul class="pagination pagination-sm mb-0 gap-1">
            <li class="page-item <?= $hal<=1?'disabled':'' ?>">
              <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $hal-1 ?>"><i class="bi bi-chevron-left"></i></a>
            </li>
            <?php for($h=1;$h<=$tpg;$h++): ?>
            <li class="page-item <?= $h==$hal?'active':'' ?>">
              <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $h ?>"><?= $h ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $hal>=$tpg?'disabled':'' ?>">
              <a class="page-link rounded-2" href="<?= $bu ?>hal=<?= $hal+1 ?>"><i class="bi bi-chevron-right"></i></a>
            </li>
          </ul>
        </nav>
      </div>
    </div>

  </div>
</div>

<div class="modal fade" id="mTambah" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow">
  <div class="modal-header border-0 pb-0">
    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-warning me-2"></i>Tambah Anggota</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <form method="POST" action="data_anggota.php">
  <div class="modal-body px-4 py-3">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label fw-semibold small">Nama Lengkap *</label>
        <input type="text" name="nama" class="form-control rounded-3" placeholder="Nama lengkap" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Username *</label>
        <input type="text" name="username" class="form-control rounded-3" placeholder="Username" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Password *</label>
        <input type="password" name="password" class="form-control rounded-3" placeholder="Password" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">No. Handphone</label>
        <input type="text" name="hp" class="form-control rounded-3" placeholder="08xxxxxxxxxx"></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Email</label>
        <input type="email" name="email" class="form-control rounded-3" placeholder="email@gmail.com"></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Alamat</label>
        <input type="text" name="alamat" class="form-control rounded-3" placeholder="Alamat lengkap"></div>
    </div>
  </div>
  <div class="modal-footer border-0 pt-0 gap-2">
    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
    <button type="submit" name="tambah" class="btn btn-warning fw-bold rounded-3">
      <i class="bi bi-floppy me-1"></i> Simpan
    </button>
  </div>
  </form>
</div></div></div>

<div class="modal fade" id="mEdit" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow">
  <div class="modal-header border-0 pb-0">
    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Anggota</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <form method="POST" action="data_anggota.php">
  <input type="hidden" name="id" id="eId">
  <div class="modal-body px-4 py-3">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label fw-semibold small">Nama Lengkap *</label>
        <input type="text" name="nama" id="eNama" class="form-control rounded-3" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Username *</label>
        <input type="text" name="username" id="eUname" class="form-control rounded-3" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Password Baru <small class="text-muted fw-normal">(kosongkan jika tidak diubah)</small></label>
        <input type="password" name="password" class="form-control rounded-3" placeholder="Password baru..."></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">No. Handphone</label>
        <input type="text" name="hp" id="eHp" class="form-control rounded-3"></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Email</label>
        <input type="email" name="email" id="eEmail" class="form-control rounded-3"></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Alamat</label>
        <input type="text" name="alamat" id="eAlamat" class="form-control rounded-3"></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Role</label>
        <select name="level" id="eLevel" class="form-select rounded-3">
          <option value="anggota">Anggota</option>
          <option value="admin">Admin</option>
        </select></div>
    </div>
  </div>
  <div class="modal-footer border-0 pt-0 gap-2">
    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
    <button type="submit" name="edit" class="btn btn-warning fw-bold rounded-3">
      <i class="bi bi-floppy me-1"></i> Simpan Perubahan
    </button>
  </div>
  </form>
</div></div></div>

<div class="modal fade" id="mDetail" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow">
  <div class="modal-header border-0 pb-0">
    <h5 class="modal-title fw-bold"><i class="bi bi-person-badge text-primary me-2"></i>Detail Anggota</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body px-4" id="isiDetail"></div>
  <div class="modal-footer border-0">
    <button class="btn btn-light rounded-3" data-bs-dismiss="modal">Tutup</button>
  </div>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
function lihatDetail(nama,un,em,hp,al,lv,warna,ini){
  const badge = lv==='admin'?'bg-warning text-dark':'bg-primary';
  document.getElementById('isiDetail').innerHTML=`
    <div class="rounded-4 p-4 d-flex align-items-center gap-3 mb-3" style="background:#0f172a">
      <div class="rounded-2 bg-${warna} d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0" style="width:52px;height:52px;font-size:18px">${ini}</div>
      <div>
        <div class="text-white fw-bold mb-1">${nama}</div>
        <div class="text-white-50 small mb-2">@${un}</div>
        <span class="badge ${badge}">${lv.charAt(0).toUpperCase()+lv.slice(1)}</span>
      </div>
    </div>
    <div class="row g-3 small pb-2">
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Email</div><div>${em||'-'}</div></div>
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">No. HP</div><div>${hp||'-'}</div></div>
      <div class="col-12"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Alamat</div><div>${al||'-'}</div></div>
    </div>`;
  new bootstrap.Modal(document.getElementById('mDetail')).show();
}
function bukaEdit(id,nm,un,em,hp,al,lv){
  document.getElementById('eId').value=id;
  document.getElementById('eNama').value=nm;
  document.getElementById('eUname').value=un;
  document.getElementById('eEmail').value=em;
  document.getElementById('eHp').value=hp;
  document.getElementById('eAlamat').value=al;
  document.getElementById('eLevel').value=lv;
  new bootstrap.Modal(document.getElementById('mEdit')).show();
}
</script>
</body>
</html>