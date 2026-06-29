<?php
// Koneksi Database
$host = "localhost"; $user = "root"; $pass = ""; $db = "inventaris";
$koneksi = mysqli_connect($host, $user, $pass, $db) or die("Koneksi gagal");
session_start();

function cekLogin() {
    if (!isset($_SESSION['login'])) { header("Location: ?modul=login"); exit; }
}

// Proses Login
$aksi = $_POST['aksi'] ?? '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $aksi == 'login') {
    $u = mysqli_real_escape_string($koneksi, $_POST['username'] ?? '');
    $p = mysqli_real_escape_string($koneksi, $_POST['password'] ?? '');
    $cek = mysqli_query($koneksi, "SELECT * FROM user WHERE username='$u' AND password='$p'");
    if (mysqli_num_rows($cek) > 0) {
        $d = mysqli_fetch_assoc($cek);
        $_SESSION['login'] = true; $_SESSION['nama'] = $d['nama_lengkap'];
        header("Location: ?modul=dashboard"); exit;
    } else { $pesan_login = "<div class='alert alert-danger'>❌ Username atau Password salah!</div>"; }
}

// Logout
if (isset($_GET['modul']) && $_GET['modul'] == 'logout') { session_destroy(); header("Location: ?modul=login"); exit; }

// Proses ambil data nama barang untuk barang keluar
if (isset($_POST['ambil_data'])) {
    $k = mysqli_real_escape_string($koneksi, $_POST['ambil_data']);
    $res = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT nama_barang FROM inventaris WHERE kode_barang='$k'"));
    echo $res ? $res['nama_barang'] : ''; exit;
}

// Proses CRUD & Transaksi
if (isset($_POST['proses'])) {
    $proses = $_POST['proses'] ?? '';
    extract($_POST);
    if ($proses == 'tambah') {
        $cek = mysqli_query($koneksi, "SELECT kode_barang FROM inventaris WHERE kode_barang='$kode'");
        if (mysqli_num_rows($cek)) { echo "<script>alert('Kode barang sudah terdaftar!'); history.back();</script>"; exit; }
        $sql = "INSERT INTO inventaris VALUES (NULL, '$kode', '$nama', '$jumlah', '$kondisi', '$lokasi', '$tgl')";
        mysqli_query($koneksi, $sql); header("Location: ?modul=dashboard&pesan=sukses"); exit;
    }
    if ($proses == 'edit') {
        $sql = "UPDATE inventaris SET kode_barang='$kode', nama_barang='$nama', jumlah='$jumlah', kondisi='$kondisi', lokasi='$lokasi', tanggal_masuk='$tgl' WHERE id_barang='$id'";
        mysqli_query($koneksi, $sql); header("Location: ?modul=dashboard&pesan=sukses"); exit;
    }
    if ($proses == 'pengadaan') {
        mysqli_query($koneksi, "INSERT INTO pengadaan_barang VALUES (NULL, '$id_barang', '$tgl', '$tambah', '$ket')");
        mysqli_query($koneksi, "UPDATE inventaris SET jumlah = jumlah + $tambah WHERE id_barang='$id_barang'");
        header("Location: ?modul=transaksi&aksi=pengadaan&pesan=sukses"); exit;
    }
    if ($proses == 'keluar') {
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT jumlah FROM inventaris WHERE kode_barang='$kode'"));
        if (!$cek || $cek['jumlah'] < $jml) { echo "<script>alert('Stok tidak mencukupi!'); history.back();</script>"; exit; }
        mysqli_query($koneksi, "INSERT INTO barang_keluar VALUES (NULL, '$kode', '$nama', '$jml', '$tujuan', '$penerima', '$tgl')");
        mysqli_query($koneksi, "UPDATE inventaris SET jumlah = jumlah - $jml WHERE kode_barang='$kode'");
        header("Location: ?modul=transaksi&aksi=keluar&pesan=sukses"); exit;
    }
    if ($proses == 'pinjam') {
        $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT jumlah FROM inventaris WHERE id_barang='$id_barang'"));
        if (!$cek || $cek['jumlah'] < 1) { echo "<script>alert('Stok barang tidak tersedia!'); history.back();</script>"; exit; }
        mysqli_query($koneksi, "INSERT INTO peminjaman_barang VALUES (NULL, '$id_barang', '$peminjam', '$tgl_pinjam', '$tgl_kembali', 'dipinjam')");
        mysqli_query($koneksi, "UPDATE inventaris SET jumlah = jumlah - 1 WHERE id_barang='$id_barang'");
        header("Location: ?modul=transaksi&aksi=pinjam&pesan=sukses"); exit;
    }
}

if (isset($_GET['hapus'])) {
    mysqli_query($koneksi, "DELETE FROM inventaris WHERE id_barang='{$_GET['hapus']}'");
    header("Location: ?modul=dashboard&pesan=sukses"); exit;
}

if (isset($_GET['kembali'])) {
    $id_pinjam = (int)$_GET['kembali'];
    $p = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_barang FROM peminjaman_barang WHERE id_pinjam='$id_pinjam' AND status='dipinjam'"));
    if ($p) {
        mysqli_query($koneksi, "UPDATE peminjaman_barang SET status='dikembalikan' WHERE id_pinjam='$id_pinjam'");
        mysqli_query($koneksi, "UPDATE inventaris SET jumlah = jumlah + 1 WHERE id_barang='{$p['id_barang']}'");
    }
    header("Location: ?modul=transaksi&aksi=kembali&pesan=sukses"); exit;
}

if (isset($_GET['modul']) && $_GET['modul'] == 'cetak') {
    cekLogin(); $jenis = $_GET['jenis'] ?? 'inventaris';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Inventaris</title>
    <style>
        * {margin:0; padding:0; box-sizing:border-box; font-family:Arial, sans-serif;}
        body {padding:30px; color:#121212;}
        .kop {text-align:center; margin-bottom:25px; padding-bottom:10px; border-bottom:2px solid #0A2342;}
        h2 {color:#0A2342; margin-bottom:8px;}
        table {width:100%; border-collapse:collapse; margin-top:15px;}
        th, td {border:1px solid #121212; padding:10px; text-align:left; font-size:14px;}
        th {background:#0A2342; color:#FFFFFF;}
    </style>
</head>
<body>
    <div class="kop">
        <h2>RSUD H. BACHTIAR DJAFAR</h2>
        <p>Sistem Inventaris Barang</p>
        <p>Dicetak pada: <?= date('d F Y H:i') ?></p>
    </div>
    <?php if ($jenis == 'inventaris'): ?>
    <h3>LAPORAN DAFTAR INVENTARIS</h3>
    <table>
        <tr><th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah</th><th>Kondisi</th><th>Lokasi</th><th>Tanggal Masuk</th></tr>
        <?php $no=1; $q=mysqli_query($koneksi, "SELECT * FROM inventaris ORDER BY tanggal_masuk DESC");
        while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no</td><td>{$d['kode_barang']}</td><td>{$d['nama_barang']}</td><td>{$d['jumlah']}</td><td>{$d['kondisi']}</td><td>{$d['lokasi']}</td><td>".date('d/m/Y',strtotime($d['tanggal_masuk']))."</td></tr>", $no++; ?>
    </table>
    <?php elseif ($jenis == 'keluar'): ?>
    <h3>LAPORAN BARANG KELUAR</h3>
    <table>
        <tr><th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah</th><th>Tujuan</th><th>Penerima</th><th>Tanggal Keluar</th></tr>
        <?php $no=1; $q=mysqli_query($koneksi, "SELECT * FROM barang_keluar ORDER BY tanggal_keluar DESC");
        while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no</td><td>{$d['kode_barang']}</td><td>{$d['nama_barang']}</td><td>{$d['jumlah_keluar']}</td><td>{$d['tujuan']}</td><td>{$d['penerima']}</td><td>".date('d/m/Y',strtotime($d['tanggal_keluar']))."</td></tr>", $no++; ?>
    </table>
    <?php elseif ($jenis == 'pinjam'): ?>
    <h3>LAPORAN PEMINJAMAN BARANG</h3>
    <table>
        <tr><th>No</th><th>Nama Barang</th><th>Peminjam</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Status</th></tr>
        <?php $no=1; $q=mysqli_query($koneksi, "SELECT p.*,i.nama_barang FROM peminjaman_barang p JOIN inventaris i ON p.id_barang=i.id_barang ORDER BY tanggal_pinjam DESC");
        while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no</td><td>{$d['nama_barang']}</td><td>{$d['nama_peminjam']}</td><td>".date('d/m/Y',strtotime($d['tanggal_pinjam']))."</td><td>".date('d/m/Y',strtotime($d['tanggal_kembali']))."</td><td>{$d['status']}</td></tr>", $no++; ?>
    </table>
    <?php endif; ?>
    <script>window.print();</script>
</body>
</html>
<?php exit; } ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris RSUD</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        :root {
            --hitam: #121212;
            --biru-dongker: #0A2342;
            --biru-terang: #153A6B;
            --merah-maroon: #8B0000;
            --merah-terang: #9E1B32;
            --putih: #FFFFFF;
            --abu: #F8F9FA;
            --teks: #212529;
        }
        * {margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Roboto, Arial, sans-serif;}
        body {background:var(--abu); color:var(--teks); line-height:1.6;}
        .app {display:flex; min-height:100vh;}
        /* Sidebar */
        .sidebar {width:260px; background:var(--biru-dongker); color:var(--putih); position:fixed; height:100vh; padding:25px 0; box-shadow:2px 0 8px rgba(0,0,0,0.15);}
        .sidebar-header {padding:0 20px 20px; border-bottom:1px solid rgba(255,255,255,0.15); margin-bottom:20px;}
        .sidebar-header h2 {font-size:22px; font-weight:600; text-align:center;}
        .sidebar-menu a {display:block; color:rgba(255,255,255,0.8); padding:12px 20px; margin:5px 15px; border-radius:6px; text-decoration:none; font-weight:500; transition:all 0.2s;}
        .sidebar-menu a:hover, .sidebar-menu a.active {background:var(--merah-maroon); color:var(--putih); box-shadow:0 2px 4px rgba(0,0,0,0.2);}
        /* Konten Utama */
        .main {margin-left:260px; width:calc(100% - 260px); padding:30px;}
        .card {background:var(--putih); border-radius:8px; box-shadow:0 3px 10px rgba(0,0,0,0.1); padding:25px; margin-bottom:25px; border-top:4px solid var(--biru-dongker);}
        .card-header {margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid #eee;}
        .card-header h2 {color:var(--biru-dongker); font-size:22px; font-weight:600;}
        /* Pesan */
        .alert {padding:12px 15px; border-radius:6px; margin-bottom:18px; font-weight:500;}
        .alert-success {background:#ECF7EE; color:#0F5132; border-left:4px solid #198754;}
        .alert-danger {background:#FDEDED; color:#842029; border-left:4px solid var(--merah-maroon);}
        /* Tombol */
        .btn {padding:9px 16px; border:none; border-radius:6px; text-decoration:none; cursor:pointer; font-size:14px; font-weight:500; transition:0.2s;}
        .btn:hover {transform:translateY(-1px); box-shadow:0 3px 6px rgba(0,0,0,0.15);}
        .btn-primary {background:var(--biru-dongker); color:var(--putih);}
        .btn-primary:hover {background:var(--biru-terang);}
        .btn-success {background:#198754; color:var(--putih);}
        .btn-danger {background:var(--merah-maroon); color:var(--putih);}
        .btn-secondary {background:#6C757D; color:var(--putih);}
        /* Form */
        .form-group {margin-bottom:18px;}
        .form-group label {display:block; margin-bottom:6px; font-weight:500; color:var(--teks);}
        .form-control {width:100%; padding:10px 12px; border:1px solid #CED4DA; border-radius:6px; font-size:15px;}
        .form-control:focus {outline:none; border-color:var(--biru-dongker); box-shadow:0 0 0 3px rgba(10, 35, 66, 0.15);}
        /* Tabel */
        .table-responsive {overflow-x:auto; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1);}
        table {width:100%; border-collapse:collapse; background:var(--putih);}
        th, td {padding:14px; text-align:left; border-bottom:1px solid #E9ECEF;}
        th {background:var(--biru-dongker); color:var(--putih); font-weight:500;}
        tr:hover {background:#F8F9FA;}
        /* Halaman Login */
        .login-page {display:flex; align-items:center; justify-content:center; min-height:100vh; background:linear-gradient(135deg, var(--biru-dongker) 0%, var(--hitam) 100%);}
        .login-card {background:var(--putih); padding:35px; border-radius:10px; width:100%; max-width:380px; box-shadow:0 8px 24px rgba(0,0,0,0.2);}
        .login-header {text-align:center; margin-bottom:25px;}
        .login-header h2 {color:var(--biru-dongker); margin-bottom:8px;}
        .login-header p {color:#6C757D;}
        .btn-block {width:100%; padding:12px; font-size:16px;}
        .text-center {text-align:center; padding:30px; color:#6C757D; font-style:italic;}
    </style>
</head>
<body>
<?php
$modul = $_GET['modul'] ?? 'login';
$aksi = $_GET['aksi'] ?? '';
$pesan = isset($_GET['pesan']) ? "<div class='alert alert-success'>✅ Proses berhasil dilakukan!</div>" : '';

// ===================== HALAMAN LOGIN =====================
if ($modul == 'login'):
?>
<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h2>SISTEM INVENTARIS</h2>
            <p>RSUD H. BACHTIAR DJAFAR</p>
        </div>
        <?= $pesan_login ?? '' ?>
        <form method="POST">
            <input type="hidden" name="aksi" value="login">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Masuk ke Sistem</button>
        </form>
    </div>
</div>

<?php
// ===================== HALAMAN DASHBOARD =====================
elseif ($modul == 'dashboard'):
cekLogin();
?>
<div class="app">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>INVENTARIS</h2>
        </div>
        <div class="sidebar-menu">
            <a href="?modul=dashboard" class="active">📊 Beranda</a>
            <a href="?modul=transaksi&aksi=tambah">➕ Tambah Barang</a>
            <a href="?modul=transaksi&aksi=pengadaan">📦 Pengadaan</a>
            <a href="?modul=transaksi&aksi=keluar">📤 Barang Keluar</a>
            <a href="?modul=transaksi&aksi=pinjam">🤝 Peminjaman</a>
            <a href="?modul=transaksi&aksi=kembali">↩️ Pengembalian</a>
            <a href="?modul=laporan">📑 Laporan</a>
            <a href="?modul=logout">🚪 Keluar Sistem</a>
        </div>
    </div>
    <div class="main">
        <div class="card">
            <div class="card-header">
                <h2>Daftar Inventaris Barang</h2>
                <p style="margin-top:5px; color:#6C757D;">Selamat datang, <strong><?= $_SESSION['nama'] ?></strong></p>
            </div>
            <?= $pesan ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Jumlah</th><th>Kondisi</th><th>Lokasi</th><th>Tanggal Masuk</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php $no=1; $data = mysqli_query($koneksi, "SELECT * FROM inventaris ORDER BY tanggal_masuk DESC");
                        while($b = mysqli_fetch_assoc($data)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $b['kode_barang'] ?></td>
                            <td><?= $b['nama_barang'] ?></td>
                            <td><?= $b['jumlah'] ?></td>
                            <td><?= $b['kondisi'] ?></td>
                            <td><?= $b['lokasi'] ?></td>
                            <td><?= date('d/m/Y', strtotime($b['tanggal_masuk'])) ?></td>
                            <td>
                                <a href="?modul=transaksi&aksi=edit&id=<?= $b['id_barang'] ?>" class="btn btn-primary" style="padding:5px 10px; font-size:12px;">Ubah</a>
                                <a href="?hapus=<?= $b['id_barang'] ?>" class="btn btn-danger" style="padding:5px 10px; font-size:12px;" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// ===================== HALAMAN TRANSAKSI =====================
elseif ($modul == 'transaksi'):
cekLogin();
$id = $_GET['id'] ?? 0;
$edit = ($aksi == 'edit' && $id) ? mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM inventaris WHERE id_barang='$id'")) : null;
?>
<div class="app">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>INVENTARIS</h2>
        </div>
        <div class="sidebar-menu">
            <a href="?modul=dashboard">📊 Beranda</a>
            <a href="?modul=transaksi&aksi=tambah" <?= $aksi=='tambah'?'class="active"':'' ?>>➕ Tambah Barang</a>
            <a href="?modul=transaksi&aksi=pengadaan" <?= $aksi=='pengadaan'?'class="active"':'' ?>>📦 Pengadaan</a>
            <a href="?modul=transaksi&aksi=keluar" <?= $aksi=='keluar'?'class="active"':'' ?>>📤 Barang Keluar</a>
            <a href="?modul=transaksi&aksi=pinjam" <?= $aksi=='pinjam'?'class="active"':'' ?>>🤝 Peminjaman</a>
            <a href="?modul=transaksi&aksi=kembali" <?= $aksi=='kembali'?'class="active"':'' ?>>↩️ Pengembalian</a>
            <a href="?modul=laporan">📑 Laporan</a>
            <a href="?modul=logout">🚪 Keluar Sistem</a>
        </div>
    </div>
    <div class="main">
        <?= $pesan ?>

        <?php if ($aksi == 'tambah'): ?>
        <div class="card">
            <div class="card-header"><h2>Tambah Barang Baru</h2></div>
            <form method="POST">
                <input type="hidden" name="proses" value="tambah">
                <div class="form-group"><label>Kode Barang</label><input type="text" name="kode" class="form-control" required></div>
                <div class="form-group"><label>Nama Barang</label><input type="text" name="nama" class="form-control" required></div>
                <div class="form-group"><label>Jumlah</label><input type="number" name="jumlah" min="1" class="form-control" required></div>
                <div class="form-group"><label>Kondisi Barang</label><select name="kondisi" class="form-control" required><option value="Baik">Baik</option><option value="Rusak Ringan">Rusak Ringan</option><option value="Rusak Berat">Rusak Berat</option></select></div>
                <div class="form-group"><label>Lokasi Penyimpanan</label><input type="text" name="lokasi" class="form-control" required></div>
                <div class="form-group"><label>Tanggal Masuk</label><input type="date" name="tgl" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <button type="submit" class="btn btn-success">Simpan Data</button>
                <a href="?modul=dashboard" class="btn btn-secondary">Batal</a>
            </form>
        </div>

        <?php elseif ($aksi == 'edit' && $edit): ?>
        <div class="card">
            <div class="card-header"><h2>Ubah Data Barang</h2></div>
            <form method="POST">
                <input type="hidden" name="proses" value="edit">
                <input type="hidden" name="id" value="<?= $edit['id_barang'] ?>">
                <div class="form-group"><label>Kode Barang</label><input type="text" name="kode" class="form-control" value="<?= $edit['kode_barang'] ?>" required></div>
                <div class="form-group"><label>Nama Barang</label><input type="text" name="nama" class="form-control" value="<?= $edit['nama_barang'] ?>" required></div>
                <div class="form-group"><label>Jumlah</label><input type="number" name="jumlah" class="form-control" value="<?= $edit['jumlah'] ?>" required></div>
                <div class="form-group"><label>Kondisi Barang</label><select name="kondisi" class="form-control" required><option value="Baik" <?= $edit['kondisi']=='Baik'?'selected':'' ?>>Baik</option><option value="Rusak Ringan" <?= $edit['kondisi']=='Rusak Ringan'?'selected':'' ?>>Rusak Ringan</option><option value="Rusak Berat" <?= $edit['kondisi']=='Rusak Berat'?'selected':'' ?>>Rusak Berat</option></select></div>
                <div class="form-group"><label>Lokasi Penyimpanan</label><input type="text" name="lokasi" class="form-control" value="<?= $edit['lokasi'] ?>" required></div>
                <div class="form-group"><label>Tanggal Masuk</label><input type="date" name="tgl" class="form-control" value="<?= $edit['tanggal_masuk'] ?>" required></div>
                <button type="submit" class="btn btn-primary">Perbarui Data</button>
                <a href="?modul=dashboard" class="btn btn-secondary">Batal</a>
            </form>
        </div>

        <?php elseif ($aksi == 'pengadaan'): ?>
        <div class="card">
            <div class="card-header"><h2>Pengadaan / Tambah Stok</h2></div>
            <form method="POST">
                <input type="hidden" name="proses" value="pengadaan">
                <div class="form-group"><label>Pilih Barang</label><select name="id_barang" class="form-control" required><option value="">-- Pilih Barang --</option><?php $q=mysqli_query($koneksi, "SELECT * FROM inventaris ORDER BY nama_barang"); while($r=mysqli_fetch_assoc($q)) echo "<option value='{$r['id_barang']}'>{$r['kode_barang']} - {$r['nama_barang']} (Stok: {$r['jumlah']})</option>"; ?></select></div>
                <div class="form-group"><label>Jumlah Ditambahkan</label><input type="number" name="tambah" min="1" class="form-control" required></div>
                <div class="form-group"><label>Keterangan</label><input type="text" name="ket" class="form-control" placeholder="Contoh: Pembelian, Donasi" required></div>
                <div class="form-group"><label>Tanggal</label><input type="date" name="tgl" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <button type="submit" class="btn btn-success">Proses Pengadaan</button>
            </form>
        </div>

        <?php elseif ($aksi == 'keluar'): ?>
        <div class="card">
            <div class="card-header"><h2>Transaksi Barang Keluar</h2></div>
            <form method="POST">
                <input type="hidden" name="proses" value="keluar">
                <div class="form-group">
                    <label>Kode Barang</label>
                    <select name="kode" id="kode" class="form-control" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php $q=mysqli_query($koneksi, "SELECT * FROM inventaris WHERE jumlah>0 ORDER BY kode_barang");
                        while($r=mysqli_fetch_assoc($q)): ?>
                            <option value="<?= $r['kode_barang'] ?>"><?= $r['kode_barang'] ?> - <?= $r['nama_barang'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="nama" id="nama" class="form-control" readonly placeholder="Nama barang akan muncul otomatis">
                </div>
                <div class="form-group">
                    <label>Jumlah Keluar</label>
                    <input type="number" name="jml" min="1" class="form-control" required placeholder="Masukkan jumlah">
                </div>
                <div class="form-group">
                    <label>Tujuan Penggunaan</label>
                    <input type="text" name="tujuan" class="form-control" required placeholder="Contoh: Perawatan, Pindah Ruangan">
                </div>
                <div class="form-group">
                    <label>Nama Penerima</label>
                    <input type="text" name="penerima" class="form-control" required placeholder="Nama lengkap penerima">
                </div>
                <div class="form-group">
                    <label>Tanggal Keluar</label>
                    <input type="date" name="tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <button type="submit" class="btn btn-danger">Proses Barang Keluar</button>
            </form>
            <script>
            $(document).ready(function(){
                $('#kode').on('change', function(){
                    let kode = $(this).val();
                    if(kode != ''){
                        $.ajax({
                            url: '',
                            type: 'POST',
                            data: {ambil_data: kode},
                            success: function(res){
                                $('#nama').val(res);
                            }
                        });
                    } else {
                        $('#nama').val('');
                    }
                });
            });
            </script>
        </div>

        <?php elseif ($aksi == 'pinjam'): ?>
        <div class="card">
            <div class="card-header"><h2>Peminjaman Barang</h2></div>
            <form method="POST">
                <input type="hidden" name="proses" value="pinjam">
                <div class="form-group"><label>Pilih Barang</label><select name="id_barang" class="form-control" required><option value="">-- Pilih Barang --</option><?php $q=mysqli_query($koneksi, "SELECT * FROM inventaris WHERE jumlah>0 ORDER BY nama_barang"); while($r=mysqli_fetch_assoc($q)) echo "<option value='{$r['id_barang']}'>{$r['nama_barang']} (Stok: {$r['jumlah']})</option>"; ?></select></div>
                <div class="form-group"><label>Nama Peminjam</label><input type="text" name="peminjam" class="form-control" required></div>
                <div class="form-group"><label>Tanggal Pinjam</label><input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label>Tanggal Kembali</label><input type="date" name="tgl_kembali" class="form-control" required></div>
                <button type="submit" class="btn btn-success">Simpan Peminjaman</button>
            </form>
        </div>

        <?php elseif ($aksi == 'kembali'): ?>
        <div class="card">
            <div class="card-header"><h2>Daftar Barang Sedang Dipinjam</h2></div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>No</th><th>Nama Barang</th><th>Peminjam</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $no=1;
                        $q = mysqli_query($koneksi, "SELECT p.*, i.nama_barang 
                                                      FROM peminjaman_barang p 
                                                      JOIN inventaris i ON p.id_barang = i.id_barang 
                                                      WHERE p.status = 'dipinjam' 
                                                      ORDER BY p.tanggal_pinjam DESC");
                        if(mysqli_num_rows($q) > 0):
                            while($r = mysqli_fetch_assoc($q)):
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $r['nama_barang'] ?></td>
                            <td><?= $r['nama_peminjam'] ?></td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal_kembali'])) ?></td>
                            <td>
                                <a href="?kembali=<?= $r['id_pinjam'] ?>" class="btn btn-success" style="padding:5px 10px; font-size:12px;" onclick="return confirm('Konfirmasi barang sudah dikembalikan?')">Kembalikan</a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center">Tidak ada barang yang sedang dipinjam</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
// ===================== HALAMAN LAPORAN =====================
elseif ($modul == 'laporan'):
cekLogin();
$jenis = $_GET['jenis'] ?? 'inventaris';
?>
<div class="app">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>INVENTARIS</h2>
        </div>
        <div class="sidebar-menu">
            <a href="?modul=dashboard">📊 Beranda</a>
            <a href="?modul=transaksi&aksi=tambah">➕ Tambah Barang</a>
            <a href="?modul=transaksi&aksi=pengadaan">📦 Pengadaan</a>
            <a href="?modul=transaksi&aksi=keluar">📤 Barang Keluar</a>
            <a href="?modul=transaksi&aksi=pinjam">🤝 Peminjaman</a>
            <a href="?modul=transaksi&aksi=kembali">↩️ Pengembalian</a>
            <a href="?modul=laporan" class="active">📑 Laporan</a>
            <a href="?modul=logout">🚪 Keluar Sistem</a>
        </div>
    </div>
    <div class="main">
        <div class="card">
            <div class="card-header"><h2>Laporan Data Inventaris</h2></div>
            <div style="margin-bottom:20px;">
                <a href="?modul=laporan&jenis=inventaris" class="btn btn-primary">Daftar Inventaris</a>
                <a href="?modul=laporan&jenis=keluar" class="btn btn-danger">Barang Keluar</a>
                <a href="?modul=laporan&jenis=pinjam" class="btn btn-success">Peminjaman</a>
                <a href="?modul=cetak&jenis=<?= $jenis ?>" target="_blank" class="btn btn-secondary">🖨️ Cetak Laporan</a>
            </div>
            <div class="table-responsive">
                <?php if ($jenis == 'inventaris'): ?>
                <table><tr><th>No</th><th>Kode</th><th>Nama</th><th>Jumlah</th><th>Kondisi</th><th>Lokasi</th><th>Tanggal</th></tr>
                <?php $no=1; $q=mysqli_query($koneksi, "SELECT * FROM inventaris ORDER BY tanggal_masuk DESC"); while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no++</td><td>{$d['kode_barang']}</td><td>{$d['nama_barang']}</td><td>{$d['jumlah']}</td><td>{$d['kondisi']}</td><td>{$d['lokasi']}</td><td>".date('d/m/Y',strtotime($d['tanggal_masuk']))."</td></tr>"; ?>
                </table>
                <?php elseif ($jenis == 'keluar'): ?>
                <table><tr><th>No</th><th>Kode</th><th>Nama</th><th>Jumlah</th><th>Tujuan</th><th>Penerima</th><th>Tanggal</th></tr>
                <?php $no=1; $q=mysqli_query($koneksi, "SELECT * FROM barang_keluar ORDER BY tanggal_keluar DESC"); while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no++</td><td>{$d['kode_barang']}</td><td>{$d['nama_barang']}</td><td>{$d['jumlah_keluar']}</td><td>{$d['tujuan']}</td><td>{$d['penerima']}</td><td>".date('d/m/Y',strtotime($d['tanggal_keluar']))."</td></tr>"; ?>
                </table>
                <?php elseif ($jenis == 'pinjam'): ?>
                <table><tr><th>No</th><th>Nama Barang</th><th>Peminjam</th><th>Pinjam</th><th>Kembali</th><th>Status</th></tr>
                <?php $no=1; $q=mysqli_query($koneksi, "SELECT p.*,i.nama_barang FROM peminjaman_barang p JOIN inventaris i ON p.id_barang=i.id_barang ORDER BY tanggal_pinjam DESC"); while($d=mysqli_fetch_assoc($q)) echo "<tr><td>$no++</td><td>{$d['nama_barang']}</td><td>{$d['nama_peminjam']}</td><td>".date('d/m/Y',strtotime($d['tanggal_pinjam']))."</td><td>".date('d/m/Y',strtotime($d['tanggal_kembali']))."</td><td>{$d['status']}</td></tr>"; ?>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</body></html>