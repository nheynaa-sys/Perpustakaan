<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · Perpustakaan 40</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #0f172a;
    --paper: #fdf6e3;
    --gold: #f5a623;
    --gold-light: #ffc84a;
    --rust: #c0392b;
    --muted: #64748b;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--ink);
    min-height: 100vh;
    display: flex;
    overflow: hidden;
  }

  /* ── LEFT PANEL – dekoratif buku ── */
  .left-panel {
    width: 55%;
    position: relative;
    background: linear-gradient(160deg, #0f172a 0%, #1e293b 50%, #0f2a1a 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 60px 48px;
    overflow: hidden;
  }

  /* Grid pola buku abstrak di background */
  .left-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      repeating-linear-gradient(90deg, rgba(245,166,35,.04) 0px, rgba(245,166,35,.04) 1px, transparent 1px, transparent 48px),
      repeating-linear-gradient(0deg, rgba(245,166,35,.04) 0px, rgba(245,166,35,.04) 1px, transparent 1px, transparent 48px);
    pointer-events: none;
  }

  /* Buku-buku SVG dekoratif */
  .book-shelf {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 180px;
    display: flex;
    align-items: flex-end;
    gap: 3px;
    padding: 0 24px;
    opacity: .18;
  }
  .book-spine {
    border-radius: 3px 3px 0 0;
    flex-shrink: 0;
    animation: bookRise 1.2s ease-out both;
  }
  @keyframes bookRise {
    from { transform: translateY(60px); opacity: 0; }
    to   { transform: translateY(0);    opacity: 1; }
  }

  .left-content {
    position: relative;
    z-index: 2;
    animation: fadeUp .8s ease-out both;
  }
  @keyframes fadeUp {
    from { transform: translateY(30px); opacity: 0; }
    to   { transform: translateY(0);    opacity: 1; }
  }

  .left-tagline {
    font-family: 'Playfair Display', serif;
    font-size: clamp(32px, 3.5vw, 52px);
    font-weight: 900;
    color: #fff;
    line-height: 1.1;
    letter-spacing: -.5px;
  }
  .left-tagline em {
    color: var(--gold);
    font-style: normal;
  }

  .left-sub {
    color: rgba(255,255,255,.55);
    font-size: 15px;
    margin-top: 16px;
    line-height: 1.6;
    max-width: 340px;
  }

  .left-stats {
    display: flex;
    gap: 32px;
    margin-top: 40px;
  }
  .stat-item { text-align: left; }
  .stat-num {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    font-weight: 700;
    color: var(--gold);
    line-height: 1;
  }
  .stat-lbl {
    font-size: 11px;
    color: rgba(255,255,255,.4);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-top: 4px;
  }

  /* Ornamen lingkaran besar */
  .orb {
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
  }
  .orb-1 {
    width: 420px; height: 420px;
    top: -120px; right: -100px;
    background: radial-gradient(circle, rgba(245,166,35,.12) 0%, transparent 70%);
  }
  .orb-2 {
    width: 300px; height: 300px;
    bottom: 80px; left: -80px;
    background: radial-gradient(circle, rgba(22,163,74,.1) 0%, transparent 70%);
  }

  /* ── RIGHT PANEL – form login ── */
  .right-panel {
    width: 45%;
    background: var(--paper);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 48px 40px;
    position: relative;
    overflow: hidden;
  }

  /* Texture kertas */
  .right-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='4' height='4'%3E%3Crect width='4' height='4' fill='%23fdf6e3'/%3E%3Ccircle cx='1' cy='1' r='.4' fill='rgba(0,0,0,.04)'/%3E%3C/svg%3E");
    pointer-events: none;
  }

  /* Garis dekoratif kiri */
  .right-panel::after {
    content: '';
    position: absolute;
    left: 0; top: 15%; bottom: 15%;
    width: 3px;
    background: linear-gradient(to bottom, transparent, var(--gold), transparent);
  }

  .login-box {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 360px;
    animation: fadeUp .8s .2s ease-out both;
  }

  .brand-mark {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 36px;
  }
  .brand-logo {
    width: 48px; height: 48px;
    border-radius: 12px;
    background: var(--ink);
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 16px rgba(15,23,42,.25);
    flex-shrink: 0;
    overflow: hidden;
  }
  .brand-logo img { width: 48px; border-radius: 12px; }
  .brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    font-weight: 700;
    color: var(--ink);
    line-height: 1.2;
  }
  .brand-school {
    font-size: 11px;
    color: var(--muted);
    font-weight: 400;
    margin-top: 1px;
  }

  h2.login-title {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    font-weight: 900;
    color: var(--ink);
    margin-bottom: 6px;
  }
  .login-hint {
    font-size: 13px;
    color: var(--muted);
    margin-bottom: 28px;
  }

  /* Alert error */
  .alert-login {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-left: 4px solid var(--rust);
    color: #991b1b;
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    animation: shake .4s ease-out;
  }
  @keyframes shake {
    0%,100%{transform:translateX(0)}
    20%{transform:translateX(-6px)}
    40%{transform:translateX(6px)}
    60%{transform:translateX(-4px)}
    80%{transform:translateX(4px)}
  }

  /* Form fields */
  .field-group { margin-bottom: 18px; }
  .field-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--ink);
    text-transform: uppercase;
    letter-spacing: .8px;
    margin-bottom: 7px;
  }
  .field-wrap {
    position: relative;
  }
  .field-icon {
    position: absolute;
    left: 14px; top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
    font-size: 15px;
    pointer-events: none;
    transition: color .2s;
  }
  .field-input {
    width: 100%;
    padding: 11px 14px 11px 40px;
    background: #fff;
    border: 1.5px solid #e2d9c9;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    color: var(--ink);
    outline: none;
    transition: border-color .2s, box-shadow .2s;
  }
  .field-input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(245,166,35,.15);
  }
  .field-input:focus + .field-icon { color: var(--gold); }
  .field-input::placeholder { color: #b8ad9e; }

  .btn-toggle-pwd {
    position: absolute;
    right: 12px; top: 50%;
    transform: translateY(-50%);
    background: none; border: none;
    color: var(--muted); cursor: pointer;
    font-size: 16px; padding: 4px;
    transition: color .2s;
  }
  .btn-toggle-pwd:hover { color: var(--ink); }

  /* Login button */
  .btn-login {
    width: 100%;
    padding: 13px;
    background: var(--ink);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    transition: transform .15s, box-shadow .15s;
    margin-top: 8px;
  }
  .btn-login::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.07), transparent);
    transform: translateX(-100%);
    transition: transform .5s;
  }
  .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(15,23,42,.3); }
  .btn-login:hover::before { transform: translateX(100%); }
  .btn-login:active { transform: translateY(0); }
  .btn-login .btn-accent {
    display: inline-block;
    background: var(--gold);
    color: var(--ink);
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 12px;
    font-weight: 700;
    margin-left: 8px;
    vertical-align: middle;
  }

  /* Divider role info */
  .role-info {
    margin-top: 24px;
    border-top: 1px dashed #d6cdbf;
    padding-top: 20px;
  }
  .role-info-title {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #b8ad9e;
    font-weight: 600;
    margin-bottom: 10px;
    text-align: center;
  }
  .role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #fff;
    border: 1px solid #e2d9c9;
    border-radius: 20px;
    padding: 5px 12px;
    font-size: 12px;
    color: var(--ink);
    font-weight: 500;
  }
  .role-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
  }

  /* Footer */
  .login-footer {
    margin-top: 28px;
    text-align: center;
    font-size: 12px;
    color: #b8ad9e;
  }

  /* RESPONSIVE: mobile stack */
  @media (max-width: 768px) {
    body { flex-direction: column; overflow: auto; }
    .left-panel { display: none; }
    .right-panel {
      width: 100%;
      min-height: 100vh;
      padding: 40px 24px;
    }
    .right-panel::after { display: none; }
  }
</style>
</head>
<body>

<!-- ══ LEFT PANEL ══ -->
<div class="left-panel">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>

  <div class="left-content">
    <!-- Ikon buku kecil -->
    <div class="mb-4">
      <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect width="48" height="48" rx="12" fill="rgba(245,166,35,.15)"/>
        <path d="M12 14h10a4 4 0 0 1 4 4v16a2 2 0 0 0-2-2H12V14z" fill="#f5a623"/>
        <path d="M36 14H26a4 4 0 0 0-4 4v16a2 2 0 0 1 2-2h12V14z" fill="#ffc84a"/>
        <path d="M22 34a2 2 0 0 1 2-2h12v2H22z" fill="#e8960f"/>
        <path d="M22 34a2 2 0 0 0-2-2H12v2h10z" fill="#d4850d"/>
      </svg>
    </div>

    <h1 class="left-tagline">
      Satu Tempat<br>
      Untuk Semua<br>
      <em>Koleksi Buku</em>
    </h1>
    <p class="left-sub">
      Sistem perpustakaan digital SMK Negeri 40 Jakarta.
      Kelola peminjaman, kembalikan buku, dan pantau koleksi dengan mudah.
    </p>

    <div class="left-stats">
      <div class="stat-item">
        <div class="stat-num">9+</div>
        <div class="stat-lbl">Koleksi Buku</div>
      </div>
      <div class="stat-item">
        <div class="stat-num">6+</div>
        <div class="stat-lbl">Anggota Aktif</div>
      </div>
      <div class="stat-item">
        <div class="stat-num">3</div>
        <div class="stat-lbl">Kategori</div>
      </div>
    </div>
  </div>

  <!-- Rak buku dekoratif bawah -->
  <div class="book-shelf" id="bookShelf"></div>
</div>

<!-- ══ RIGHT PANEL ══ -->
<div class="right-panel">
  <div class="login-box">

    <!-- Brand -->
    <div class="brand-mark">
      <div class="brand-logo">
        <img src="Adobe Express - file.png" alt="Logo"
             onerror="this.parentElement.innerHTML='<i class=\'bi bi-book-half text-warning fs-4\'></i>'">
      </div>
      <div>
        <div class="brand-name">Perpustakaan 40</div>
        <div class="brand-school">SMK Negeri 40 Jakarta</div>
      </div>
    </div>

    <!-- Judul -->
    <h2 class="login-title">Selamat Datang</h2>
    <p class="login-hint">Masuk untuk melanjutkan ke sistem perpustakaan</p>

    <!-- Alert error -->
    <?php if(isset($_GET['pesan']) && $_GET['pesan']==='gagal'): ?>
    <div class="alert-login">
      <i class="bi bi-exclamation-triangle-fill"></i>
      Email atau password salah. Periksa kembali akunmu.
    </div>
    <?php endif; ?>

    <!-- Form -->
    <form action="cek_login.php" method="POST" id="loginForm">

      <div class="field-group">
        <label class="field-label" for="email">Email</label>
        <div class="field-wrap">
          <input type="email" name="email" id="email" class="field-input"
                 placeholder="contoh@email.com" required autocomplete="email">
          <i class="bi bi-envelope field-icon" style="pointer-events:none;position:absolute;left:14px;top:50%;transform:translateY(-50%)"></i>
        </div>
      </div>

      <div class="field-group">
        <label class="field-label" for="pwd">Password</label>
        <div class="field-wrap">
          <input type="password" name="password" id="pwd" class="field-input"
                 placeholder="••••••••" required autocomplete="current-password"
                 style="padding-right:44px">
          <i class="bi bi-lock field-icon" style="pointer-events:none;position:absolute;left:14px;top:50%;transform:translateY(-50%)"></i>
          <button type="button" class="btn-toggle-pwd" id="togglePwd" tabindex="-1">
            <i class="bi bi-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-login" id="btnLogin">
        <i class="bi bi-box-arrow-in-right me-2"></i>
        Masuk
        <span class="btn-accent">→</span>
      </button>
    </form>

    <!-- Role info -->
    <div class="role-info">
      <div class="role-info-title">Akses Sistem</div>
      <div class="d-flex justify-content-center gap-2 flex-wrap">
        <span class="role-badge">
          <span class="role-dot" style="background:#f5a623"></span>
          Admin — Kelola semua data
        </span>
        <span class="role-badge">
          <span class="role-dot" style="background:#16a34a"></span>
          Anggota — Pinjam & kembalikan
        </span>
      </div>
    </div>

    <div class="login-footer">
      © 2026 SMK Negeri 40 Jakarta · Sistem Perpustakaan
    </div>

  </div>
</div>

<script>
// Toggle password visibility
document.getElementById('togglePwd').addEventListener('click', function() {
  const inp = document.getElementById('pwd');
  const ico = document.getElementById('eyeIcon');
  if(inp.type === 'password') {
    inp.type = 'text';
    ico.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    ico.className = 'bi bi-eye';
  }
});

// Loading state saat submit
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('btnLogin');
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Memproses…';
  btn.disabled = true;
});

// Generate dekoratif rak buku
(function() {
  const shelf = document.getElementById('bookShelf');
  const colors = ['#f5a623','#ffc84a','#16a34a','#0d6efd','#dc3545','#6c757d','#0dcaf0','#e83e8c','#fd7e14','#198754'];
  const widths = [18,22,16,24,20,18,26,16,22,20,18,24,16,22,20,18,14,26,20,22,18,16,24];
  const heights = [120,140,100,150,130,115,145,105,135,125,110,140,120,138,115,130,100,145,120,140,110,125,145];
  widths.forEach((w, i) => {
    const el = document.createElement('div');
    el.className = 'book-spine';
    el.style.cssText = `width:${w}px;height:${heights[i%heights.length]}px;background:${colors[i%colors.length]};animation-delay:${i*0.04}s`;
    shelf.appendChild(el);
  });
})();
</script>
</body>
</html>