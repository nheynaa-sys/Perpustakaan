<?php
session_start();
include 'koneksi.php';
if(!isset($_SESSION['level']) || $_SESSION['level'] != 'admin') { header("location:index.php"); exit; }

// KEMBALIKAN
if(isset($_GET['kembalikan'])){
  $id=(int)$_GET['kembalikan'];
  mysqli_query($mysqli,"UPDATE peminjaman SET status_peminjaman='dikembalikan',tanggal_pengembalian='".date('Y-m-d')."' WHERE id_peminjaman=$id");
  header("location:peminjaman.php?pesan=kembali"); exit;
}
// HAPUS
if(isset($_GET['hapus'])){
  mysqli_query($mysqli,"DELETE FROM peminjaman WHERE id_peminjaman=".(int)$_GET['hapus']);
  header("location:peminjaman.php?pesan=hapus"); exit;
}
// TAMBAH
if(isset($_POST['simpan'])){
  $uid=(int)$_POST['id_user'];
  $bid=(int)$_POST['id_buku'];
  $tp=mysqli_real_escape_string($mysqli,$_POST['tgl_pinjam']);
  $tk=mysqli_real_escape_string($mysqli,$_POST['tgl_kembali']);
  mysqli_query($mysqli,"INSERT INTO peminjaman(id_user,id_buku,tanggal_peminjaman,tanggal_pengembalian,status_peminjaman) VALUES('$uid','$bid','$tp','$tk','dipinjam')")
    ? header("location:peminjaman.php?pesan=tambah") && exit
    : $err = mysqli_error($mysqli);
}

// FILTER & PAGINATION
$cari  = trim($_GET['cari']   ?? '');
$fstat = trim($_GET['status'] ?? '');
$sc = mysqli_real_escape_string($mysqli,$cari);
$ss = mysqli_real_escape_string($mysqli,$fstat);
$where = "WHERE 1=1".($cari?" AND (u.nama_lengkap LIKE '%$sc%' OR b.judul_buku LIKE '%$sc%')":'').($fstat?" AND p.status_peminjaman='$ss'":'');

$pp=8; $hal=max(1,(int)($_GET['hal']??1)); $off=($hal-1)*$pp;
$join="FROM peminjaman p LEFT JOIN user u ON p.id_user=u.id_user LEFT JOIN buku b ON p.id_buku=b.id_buku";
$total=(int)mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) n $join $where"))['n'];
$tpg=max(1,(int)ceil($total/$pp));
$rows=mysqli_query($mysqli,"SELECT p.*,u.nama_lengkap,u.username,b.judul_buku,b.penulis $join $where ORDER BY p.id_peminjaman DESC LIMIT $pp OFFSET $off");

// STATS
$st=mysqli_fetch_assoc(mysqli_query($mysqli,"SELECT COUNT(*) tot, SUM(status_peminjaman='dipinjam') dip, SUM(status_peminjaman='dikembalikan') kem, SUM(status_peminjaman='dipinjam' AND tanggal_pengembalian < CURDATE()) tlb FROM peminjaman"));

// DROPDOWN DATA
$anggota=[]; $r=mysqli_query($mysqli,"SELECT id_user,nama_lengkap FROM user WHERE level='anggota' ORDER BY nama_lengkap");
if($r) while($row=mysqli_fetch_assoc($r)) $anggota[]=$row;
$buku=[]; $r=mysqli_query($mysqli,"SELECT id_buku,judul_buku,penulis FROM buku ORDER BY judul_buku");
if($r) while($row=mysqli_fetch_assoc($r)) $buku[]=$row;
$buku_kosong = empty($buku);

// HELPERS
function ini2($n){$w=explode(' ',trim($n));$o='';foreach(array_slice($w,0,2)as$k)if($k)$o.=strtoupper($k[0]);return$o?:'?';}
function tgl2($d){if(!$d||$d=='0000-00-00')return'—';$b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];[$y,$m,$dd]=explode('-',$d);return"$dd {$b[(int)$m]} $y";}
function sisa2($d){if(!$d||$d=='0000-00-00')return 0;return(int)round((strtotime($d)-strtotime(date('Y-m-d')))/86400);}
$pal=['primary','success','danger','warning','info','secondary','dark'];
$qp=http_build_query(array_filter(['cari'=>$cari,'status'=>$fstat]));
$bu='peminjaman.php?'.($qp?"$qp&":'');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Peminjaman · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height:100vh">
  <?php $aktif='peminjaman'; include 'sidebar.php'; ?>

  <div class="flex-fill p-4" style="margin-left:260px">

    
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-warning"></i>Peminjaman Buku</h4>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?></small>
      </div>
    </div>

    <?php $msg=['tambah'=>['success','Peminjaman berhasil dicatat!'],'kembali'=>['success','Buku berhasil dikembalikan!'],'hapus'=>['danger','Data berhasil dihapus!']];
    if(isset($_GET['pesan'])&&isset($msg[$_GET['pesan']])): [$tp,$tx]=$msg[$_GET['pesan']]; ?>
    <div class="alert alert-<?=$tp?> alert-dismissible d-flex gap-2 align-items-center rounded-3">
      <i class="bi bi-<?=$tp==='success'?'check-circle-fill':'trash-fill'?>"></i>
      <small class="fw-semibold"><?=$tx?></small>
      <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; if(isset($err)): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <a href="peminjaman.php" class="text-decoration-none">
          <div class="card border-0 shadow-sm rounded-4 h-100 <?= !$fstat?'border border-warning':'' ?>">
            <div class="card-body">
              <div class="rounded-3 bg-primary-subtle d-inline-flex p-2 mb-2">
                <i class="bi bi-journal-bookmark-fill fs-5 text-primary"></i>
              </div>
              <h4 class="fw-bold mb-0"><?= $st['tot'] ?></h4>
              <small class="text-muted">Total</small>
            </div>
          </div>
        </a>
      </div>
      <div class="col-6 col-md-3">
        <a href="peminjaman.php?status=dipinjam" class="text-decoration-none">
          <div class="card border-0 shadow-sm rounded-4 h-100 <?= $fstat==='dipinjam'?'border border-warning':'' ?>">
            <div class="card-body">
              <div class="rounded-3 bg-warning-subtle d-inline-flex p-2 mb-2">
                <i class="bi bi-journal-arrow-up fs-5 text-warning"></i>
              </div>
              <h4 class="fw-bold mb-0"><?= $st['dip'] ?></h4>
              <small class="text-muted">Dipinjam</small>
            </div>
          </div>
        </a>
      </div>
      <div class="col-6 col-md-3">
        <a href="peminjaman.php?status=dikembalikan" class="text-decoration-none">
          <div class="card border-0 shadow-sm rounded-4 h-100 <?= $fstat==='dikembalikan'?'border border-warning':'' ?>">
            <div class="card-body">
              <div class="rounded-3 bg-success-subtle d-inline-flex p-2 mb-2">
                <i class="bi bi-journal-check fs-5 text-success"></i>
              </div>
              <h4 class="fw-bold mb-0"><?= $st['kem'] ?></h4>
              <small class="text-muted">Dikembalikan</small>
            </div>
          </div>
        </a>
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
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-3">
      <div class="card-body">
        <form method="GET" action="peminjaman.php" class="d-flex gap-2 flex-wrap align-items-center">
          <?php if($fstat):?><input type="hidden" name="status" value="<?= htmlspecialchars($fstat) ?>"><?php endif;?>
          <div class="input-group" style="max-width:300px">
            <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="cari" class="form-control" placeholder="Cari anggota atau judul buku…" value="<?= htmlspecialchars($cari) ?>">
          </div>
          <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="dipinjam"     <?= $fstat==='dipinjam'    ?'selected':'' ?>>Dipinjam</option>
            <option value="dikembalikan" <?= $fstat==='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
          </select>
          <button type="submit" class="btn btn-dark fw-semibold"><i class="bi bi-search me-1"></i>Cari</button>
          <?php if($cari||$fstat): ?>
          <a href="peminjaman.php" class="btn btn-secondary fw-semibold"><i class="bi bi-x me-1"></i>Reset</a>
          <?php endif; ?>
          <button type="button" class="btn btn-warning fw-semibold ms-auto" data-bs-toggle="modal" data-bs-target="#mTambah">
            <i class="bi bi-plus-lg me-1"></i> Catat Peminjaman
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
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Buku</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Tgl Pinjam</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Tgl Kembali</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Durasi</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Status</th>
              <th class="py-3 fw-semibold text-muted" style="font-size:11px;text-transform:uppercase">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php $no=$off;
          if(!$rows||mysqli_num_rows($rows)==0): ?>
          <tr><td colspan="8" class="text-center py-5 text-muted">
            <i class="bi bi-journal-x display-6 d-block mb-2 opacity-25"></i>
            <strong>Belum ada data peminjaman</strong><br>
            <small>Klik "Catat Peminjaman" untuk mulai</small>
          </td></tr>
          <?php else: while($p=mysqli_fetch_assoc($rows)):
            $no++;
            $warna = $pal[($no-1)%count($pal)];
            $ini   = ini2($p['nama_lengkap']??'?');
            $s     = sisa2($p['tanggal_pengembalian']);
            $late  = $p['status_peminjaman']==='dipinjam' && $s<0;

            if($p['status_peminjaman']==='dikembalikan'){
              $badge='bg-success'; $lbl='Dikembalikan';
              $durasi='<span class="text-success small fw-semibold"><i class="bi bi-check2-circle me-1"></i>Selesai</span>';
            } elseif($late){
              $badge='bg-danger'; $lbl='Terlambat';
              $durasi='<span class="text-danger small fw-semibold"><i class="bi bi-alarm-fill me-1"></i>'.abs($s).' hari terlambat</span>';
            } elseif($s<=3){
              $badge='bg-warning text-dark'; $lbl='Segera';
              $durasi='<span class="text-warning small fw-semibold"><i class="bi bi-clock-fill me-1"></i>'.$s.' hari lagi</span>';
            } else {
              $badge='bg-primary'; $lbl='Dipinjam';
              $durasi='<span class="text-success small fw-semibold"><i class="bi bi-clock me-1"></i>'.$s.' hari lagi</span>';
            }

            $nj=htmlspecialchars($p['nama_lengkap']??'',ENT_QUOTES);
            $bj=htmlspecialchars($p['judul_buku']??'',ENT_QUOTES);
            $pj=htmlspecialchars($p['penulis']??'',ENT_QUOTES);
            $tp=htmlspecialchars($p['tanggal_peminjaman']??'',ENT_QUOTES);
            $tk=htmlspecialchars($p['tanggal_pengembalian']??'',ENT_QUOTES);
          ?>
          <tr>
            <td class="px-4 text-muted fw-semibold" style="font-size:12px"><?= str_pad($no,3,'0',STR_PAD_LEFT) ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="rounded-2 bg-<?=$warna?> d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                     style="width:34px;height:34px;font-size:12px"><?= $ini ?></div>
                <div>
                  <div class="fw-semibold" style="font-size:13px"><?= htmlspecialchars($p['nama_lengkap']??'-') ?></div>
                  <small class="text-muted">@<?= htmlspecialchars($p['username']??'') ?></small>
                </div>
              </div>
            </td>
            <td>
              <div class="fw-semibold" style="font-size:13px;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?=$bj?>">
                <?= htmlspecialchars($p['judul_buku']??'-') ?>
              </div>
              <small class="text-muted"><?= htmlspecialchars($p['penulis']??'') ?></small>
            </td>
            <td style="font-size:12px;white-space:nowrap"><?= tgl2($p['tanggal_peminjaman']) ?></td>
            <td style="font-size:12px;white-space:nowrap"><?= tgl2($p['tanggal_pengembalian']) ?></td>
            <td><?= $durasi ?></td>
            <td><span class="badge rounded-pill <?= $badge ?>"><?= $lbl ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-light border" title="Detail"
                  onclick="showDetail('<?=$nj?>','<?=$bj?>','<?=$pj?>','<?=$tp?>','<?=$tk?>','<?=$lbl?>','<?=$badge?>','<?=$warna?>','<?=$ini?>')">
                  <i class="bi bi-eye"></i>
                </button>
                <?php if($p['status_peminjaman']==='dipinjam'): ?>
                <button class="btn btn-sm btn-light border text-success" title="Kembalikan"
                  onclick="if(confirm('Tandai buku &quot;<?=$bj?>&quot; sudah dikembalikan?')) location='peminjaman.php?kembalikan=<?=$p['id_peminjaman']?>'">
                  <i class="bi bi-arrow-return-left"></i>
                </button>
                <?php else: ?>
                <button class="btn btn-sm btn-light border text-muted" disabled title="Sudah dikembalikan">
                  <i class="bi bi-arrow-return-left"></i>
                </button>
                <?php endif; ?>
                <button class="btn btn-sm btn-light border text-danger" title="Hapus"
                  onclick="if(confirm('Hapus data peminjaman ini?')) location='peminjaman.php?hapus=<?=$p['id_peminjaman']?>'">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 px-4">
        <small class="text-muted">Menampilkan <?=$total>0?$off+1:0?>–<?=min($off+$pp,$total)?> dari <strong><?=$total?></strong> transaksi</small>
        <nav><ul class="pagination pagination-sm mb-0 gap-1">
          <li class="page-item <?=$hal<=1?'disabled':''?>">
            <a class="page-link rounded-2" href="<?=$bu?>hal=<?=$hal-1?>"><i class="bi bi-chevron-left"></i></a>
          </li>
          <?php for($h=1;$h<=$tpg;$h++): ?>
          <li class="page-item <?=$h==$hal?'active':''?>">
            <a class="page-link rounded-2" href="<?=$bu?>hal=<?=$h?>"><?=$h?></a>
          </li>
          <?php endfor; ?>
          <li class="page-item <?=$hal>=$tpg?'disabled':''?>">
            <a class="page-link rounded-2" href="<?=$bu?>hal=<?=$hal+1?>"><i class="bi bi-chevron-right"></i></a>
          </li>
        </ul></nav>
      </div>
    </div>

  </div>
</div>

<div class="modal fade" id="mTambah" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow">
  <div class="modal-header border-0 pb-0">
    <h5 class="modal-title fw-bold"><i class="bi bi-journal-plus text-warning me-2"></i>Catat Peminjaman Baru</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <form method="POST" action="peminjaman.php">
  <div class="modal-body px-4 py-3 d-flex flex-column gap-3">

   
    <div>
      <label class="form-label fw-semibold small">Anggota *</label>
      <select name="id_user" id="selAnggota" class="form-select rounded-3" required onchange="cekForm()">
        <option value="">— Pilih Anggota —</option>
        <?php foreach($anggota as $a): ?>
        <option value="<?=$a['id_user']?>"><?= htmlspecialchars($a['nama_lengkap']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    
    <div>
      <label class="form-label fw-semibold small">
        Buku *
        <span id="bukuOk" class="text-success ms-1" style="display:none"><i class="bi bi-check-circle-fill"></i> Dipilih</span>
      </label>
      <?php if($buku_kosong): ?>
      <div class="alert alert-warning rounded-3 py-2 mb-0">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <small class="fw-semibold">Tabel buku kosong. Tambahkan buku di <a href="katalog_buku.php" class="alert-link">Katalog Buku</a> dulu.</small>
      </div>
      <input type="hidden" name="id_buku" id="hidBuku">
      <?php else: ?>
      <div class="position-relative">
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
          <input type="text" id="inpBuku" class="form-control rounded-end-3" placeholder="Ketik judul buku…"
                 autocomplete="off" oninput="cariBuku(this.value)" onfocus="tampilBuku()">
        </div>
        <input type="hidden" name="id_buku" id="hidBuku">
        
        <div id="bkList" class="dropdown-menu w-100 shadow" style="display:none;max-height:220px;overflow-y:auto;position:absolute;z-index:9999;top:100%"></div>
      </div>
    
      <div id="bukuTag" class="mt-2" style="display:none">
        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-3 d-inline-flex align-items-center gap-2 px-3 py-2">
          <i class="bi bi-book-fill"></i>
          <span id="bukuTagTxt"></span>
          <span onclick="resetBuku()" class="ms-1 text-danger" style="cursor:pointer;font-size:14px">×</span>
        </span>
      </div>
      <?php endif; ?>
    </div>

    <div class="row g-3">
      <div class="col-6">
        <label class="form-label fw-semibold small">Tanggal Pinjam *</label>
        <input type="date" name="tgl_pinjam" id="tgP" class="form-control rounded-3"
               value="<?= date('Y-m-d') ?>" required oninput="hitungDurasi()">
      </div>
      <div class="col-6">
        <label class="form-label fw-semibold small">Harus Kembali *</label>
        <input type="date" name="tgl_kembali" id="tgK" class="form-control rounded-3"
               value="<?= date('Y-m-d',strtotime('+7 days')) ?>" required oninput="hitungDurasi()">
      </div>
    </div>

    <!-- Info durasi -->
    <div id="durInfo" class="alert alert-success rounded-3 py-2 mb-0 d-flex align-items-center gap-2">
      <i class="bi bi-hourglass-split"></i>
      <small class="fw-semibold">Durasi peminjaman: <strong id="durNum">7</strong> hari</small>
    </div>

  </div>
  <div class="modal-footer border-0 pt-0 gap-2">
    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
    <button type="submit" name="simpan" id="btnSave" class="btn btn-warning fw-bold rounded-3" disabled>
      <i class="bi bi-floppy me-1"></i> Simpan
    </button>
  </div>
  </form>
</div></div></div>

<div class="modal fade" id="mDetail" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content rounded-4 border-0 shadow">
  <div class="modal-header border-0 pb-0">
    <h5 class="modal-title fw-bold">Detail Peminjaman</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body px-4" id="detailBody"></div>
  <div class="modal-footer border-0">
    <button class="btn btn-light rounded-3" data-bs-dismiss="modal">Tutup</button>
  </div>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
const BUKU = <?= json_encode($buku) ?>;

//LIVE SEARCH BUKU 
function cariBuku(q){
  const val=q.toLowerCase().trim();
  renderBuku(val?BUKU.filter(b=>b.judul_buku.toLowerCase().includes(val)||(b.penulis&&b.penulis.toLowerCase().includes(val))):BUKU);
}
function tampilBuku(){
  if(!document.getElementById('hidBuku').value) renderBuku(BUKU);
}
function renderBuku(arr){
  const list=document.getElementById('bkList');
  list.innerHTML='';
  if(!arr.length){
    list.innerHTML='<span class="dropdown-item text-muted">Buku tidak ditemukan</span>';
  } else {
    arr.forEach(b=>{
      const d=document.createElement('a');
      d.href='#'; d.className='dropdown-item py-2';
      d.innerHTML=`<div class="fw-semibold small">${b.judul_buku}</div><div class="text-muted" style="font-size:11px">${b.penulis||'—'}</div>`;
      d.onclick=(e)=>{e.preventDefault();pilihBuku(b.id_buku,b.judul_buku);};
      list.appendChild(d);
    });
  }
  list.style.display='block';
}
function pilihBuku(id,judul){
  document.getElementById('hidBuku').value=id;
  document.getElementById('inpBuku').value=judul;
  document.getElementById('bukuTagTxt').textContent=judul;
  document.getElementById('bukuTag').style.display='block';
  document.getElementById('bukuOk').style.display='inline';
  document.getElementById('bkList').style.display='none';
  cekForm();
}
function resetBuku(){
  document.getElementById('hidBuku').value='';
  document.getElementById('inpBuku').value='';
  document.getElementById('bukuTag').style.display='none';
  document.getElementById('bukuOk').style.display='none';
  cekForm();
}
document.addEventListener('click',e=>{
  const el=document.getElementById('bkList');
  if(el&&!e.target.closest('#inpBuku')&&!e.target.closest('#bkList')) el.style.display='none';
});

//DURASI OTOMATIS 
function hitungDurasi(){
  const tp=document.getElementById('tgP').value;
  const tk=document.getElementById('tgK').value;
  if(!tp||!tk)return;
  const d=Math.round((new Date(tk)-new Date(tp))/86400000);
  document.getElementById('durNum').textContent=d;
  const el=document.getElementById('durInfo');
  el.className='alert rounded-3 py-2 mb-0 d-flex align-items-center gap-2 alert-'+(d<0?'danger':d<=3?'warning':'success');
  cekForm();
}


function cekForm(){
  const ok=document.getElementById('selAnggota').value&&
           document.getElementById('hidBuku').value&&
           document.getElementById('tgP').value&&
           document.getElementById('tgK').value;
  document.getElementById('btnSave').disabled=!ok;
}
document.getElementById('selAnggota').addEventListener('change',cekForm);

// Reset modal
document.getElementById('mTambah').addEventListener('hidden.bs.modal',()=>{
  resetBuku&&resetBuku();
  document.getElementById('selAnggota').value='';
  document.getElementById('tgP').value='<?= date("Y-m-d") ?>';
  document.getElementById('tgK').value='<?= date("Y-m-d",strtotime("+7 days")) ?>';
  document.getElementById('durNum').textContent='7';
  document.getElementById('btnSave').disabled=true;
});

function fTgl(d){
  if(!d||d==='0000-00-00')return'—';
  const b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
  const[y,m,dd]=d.split('-');return`${dd} ${b[+m]} ${y}`;
}

function showDetail(nama,judul,penulis,tp,tk,status,badge,warna,ini){
  const hari=tp&&tk?Math.max(0,Math.round((new Date(tk)-new Date(tp))/86400000)):0;
  const lewat=tp?Math.min(hari,Math.max(0,Math.round((new Date()-new Date(tp))/86400000))):0;
  const pct=hari>0?Math.min(100,Math.round(lewat/hari*100)):100;
  const progColor=pct>=100?'bg-danger':pct>=70?'bg-warning':'bg-success';

  document.getElementById('detailBody').innerHTML=`
    <div class="rounded-4 p-4 d-flex align-items-center gap-3 mb-3" style="background:#0f172a">
      <div class="rounded-2 bg-${warna} d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
           style="width:50px;height:50px;font-size:18px">${ini}</div>
      <div>
        <div class="text-white fw-bold mb-1">${nama}</div>
        <div class="text-white-50 small mb-2"><i class="bi bi-book me-1"></i>${judul}</div>
        <span class="badge ${badge}">${status}</span>
      </div>
    </div>
    <div class="row g-3 small mb-3">
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Penulis</div><div>${penulis||'—'}</div></div>
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Status</div><div><span class="badge ${badge}">${status}</span></div></div>
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Tgl Pinjam</div><div>${fTgl(tp)}</div></div>
      <div class="col-6"><div class="text-muted fw-bold mb-1" style="font-size:10px;text-transform:uppercase">Tgl Kembali</div><div>${fTgl(tk)}</div></div>
    </div>
    <div class="d-flex justify-content-between small text-muted fw-semibold mb-1">
      <span>Progress Peminjaman</span><span>${pct}%</span>
    </div>
    <div class="progress rounded-3" style="height:6px">
      <div class="progress-bar ${progColor}" style="width:${pct}%"></div>
    </div>
    <div class="d-flex justify-content-between mt-1" style="font-size:10px;color:#94a3b8">
      <span>${fTgl(tp)}</span><span>${fTgl(tk)}</span>
    </div>`;
  new bootstrap.Modal(document.getElementById('mDetail')).show();
}
</script>
</body>
</html>