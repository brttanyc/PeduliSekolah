<?php
require 'config.php';

$allowedCategories = ['Kebersihan', 'Fasilitas rusak', 'Keamanan lingkungan', 'Ketertiban', 'Lainnya'];
$allowedStatuses = ['Menunggu', 'Diproses', 'Selesai'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $nama = trim($_POST['nama_pelapor'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '' || $lokasi === '' || $deskripsi === '' || !in_array($kategori, $allowedCategories, true)) {
        $error = 'Mohon lengkapi semua kolom dengan benar.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO laporan (nama_pelapor, kategori, lokasi, deskripsi) VALUES (?, ?, ?, ?)');
        $stmt->execute([$nama, $kategori, $lokasi, $deskripsi]);
        header('Location: index.php?success=1');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($id && in_array($status, $allowedStatuses, true)) {
        $stmt = $pdo->prepare('UPDATE laporan SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare('DELETE FROM laporan WHERE id = ?');
        $stmt->execute([$id]);
    }
    header('Location: index.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? 'Semua';
$sql = 'SELECT * FROM laporan WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (nama_pelapor LIKE ? OR kategori LIKE ? OR lokasi LIKE ? OR deskripsi LIKE ?)';
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term);
}
if (in_array($filter, $allowedStatuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY tanggal_dibuat DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$total = (int)$pdo->query('SELECT COUNT(*) FROM laporan')->fetchColumn();
$waiting = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'Menunggu'")->fetchColumn();
$finished = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'Selesai'")->fetchColumn();

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PeduliSekolah</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f5f7fb;color:#172033}
header{background:linear-gradient(120deg,#172554,#2563eb);color:white;padding:28px max(20px,calc((100% - 1050px)/2))}
header small{letter-spacing:1.5px;text-transform:uppercase;opacity:.8}header h1{margin:9px 0;font-size:30px}header p{color:#dbeafe;max-width:650px;line-height:1.5}
main{max-width:1050px;margin:24px auto;padding:0 18px}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
.stat,.panel{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 4px 16px #0f172a08}
.stat small{color:#64748b}.stat strong{display:block;font-size:27px;margin-top:7px}
.layout{display:grid;grid-template-columns:minmax(280px,.9fr) minmax(360px,1.4fr);gap:18px}h2{font-size:18px;margin:0 0 15px}
.field{margin:12px 0}.field label{display:block;font-size:13px;font-weight:bold;margin-bottom:6px}
input,select,textarea{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;background:white}
textarea{min-height:95px;resize:vertical}button{border:0;border-radius:8px;padding:10px 13px;background:#2563eb;color:white;font-weight:bold;cursor:pointer}
button:hover{filter:brightness(.94)}.secondary{background:#e2e8f0;color:#1e293b}.danger{background:#fee2e2;color:#991b1b}
.toolbar{display:flex;gap:8px;margin-bottom:12px}.toolbar input{flex:1;min-width:120px}
.item{border:1px solid #e2e8f0;border-radius:10px;padding:13px;margin:10px 0}.top{display:flex;justify-content:space-between;gap:8px}
.pill{font-size:11px;border-radius:20px;padding:5px 9px;background:#dbeafe;color:#1d4ed8}.waiting{background:#fef3c7;color:#92400e}.done{background:#dcfce7;color:#166534}
.item h3{font-size:15px;margin:9px 0 5px}.item p{font-size:13px;color:#475569;line-height:1.45;margin:5px 0}
.inline{display:flex;gap:7px;align-items:center;margin-top:10px}.inline select{max-width:145px;padding:8px}.inline button{font-size:12px;padding:8px}
.alert{padding:11px;border-radius:8px;margin-bottom:12px;background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}
.empty{text-align:center;color:#64748b;padding:25px}.hint{font-size:12px;color:#64748b;line-height:1.5}
footer{text-align:center;color:#64748b;font-size:12px;padding:25px}
@media(max-width:750px){.layout{grid-template-columns:1fr}.stats{gap:8px}.stat{padding:13px}.stat strong{font-size:22px}header h1{font-size:25px}.toolbar{flex-direction:column}.inline{flex-wrap:wrap}}
</style>
</head>
<body>
<header><small>Aplikasi aspirasi warga sekolah</small><h1>PeduliSekolah</h1>
<p>Laporkan masalah di lingkungan sekolah dan pantau tindak lanjutnya. Sekolah nyaman dimulai dari kepedulian bersama.</p></header>
<main>
<section class="stats">
<div class="stat"><small>Total laporan</small><strong><?= $total ?></strong></div>
<div class="stat"><small>Menunggu tindak lanjut</small><strong><?= $waiting ?></strong></div>
<div class="stat"><small>Selesai ditangani</small><strong><?= $finished ?></strong></div>
</section>
<div class="layout">
<section class="panel">
<h2>＋ Buat laporan</h2>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['success'])): ?><div class="alert">Laporan berhasil disimpan ke database!</div><?php endif; ?>
<form method="post">
<input type="hidden" name="action" value="create">
<div class="field"><label>Nama pelapor</label><input name="nama_pelapor" maxlength="100" required placeholder="Contoh: Andi"></div>
<div class="field"><label>Kategori masalah</label><select name="kategori" required><option value="">Pilih kategori</option><?php foreach($allowedCategories as $cat): ?><option value="<?= e($cat) ?>"><?= e($cat) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Lokasi</label><input name="lokasi" maxlength="150" required placeholder="Contoh: Toilet lantai 2"></div>
<div class="field"><label>Deskripsi masalah</label><textarea name="deskripsi" maxlength="2000" required placeholder="Jelaskan masalah secara singkat dan jelas..."></textarea></div>
<button type="submit">Kirim laporan</button>
</form>
<p class="hint">Demo pembelajaran. Untuk penggunaan sungguhan, akses pengelolaan laporan sebaiknya dibatasi untuk petugas/guru melalui login.</p>
</section>
<section class="panel">
<h2>Daftar laporan</h2>
<form class="toolbar" method="get">
<input name="search" value="<?= e($search) ?>" placeholder="Cari laporan...">
<select name="status"><option value="Semua">Semua status</option><?php foreach($allowedStatuses as $s): ?><option value="<?= e($s) ?>" <?= $filter===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select>
<button type="submit">Cari</button>
</form>
<?php if (!$reports): ?><div class="empty">Belum ada laporan yang cocok.</div><?php endif; ?>
<?php foreach($reports as $r): ?>
<article class="item">
<div class="top"><span class="pill"><?= e($r['kategori']) ?></span><span class="pill <?= $r['status']==='Selesai'?'done':($r['status']==='Menunggu'?'waiting':'') ?>"><?= e($r['status']) ?></span></div>
<h3><?= e($r['lokasi']) ?></h3><p><?= nl2br(e($r['deskripsi'])) ?></p>
<p>Pelapor: <?= e($r['nama_pelapor']) ?> · <?= e(date('d-m-Y H:i', strtotime($r['tanggal_dibuat']))) ?></p>
<form class="inline" method="post">
<input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select name="status"><?php foreach($allowedStatuses as $s): ?><option value="<?= e($s) ?>" <?= $r['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select>
<button class="secondary" type="submit">Ubah status</button>
</form>
<form class="inline" method="post" onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="danger" type="submit">Hapus laporan</button>
</form>
</article>
<?php endforeach; ?>
</section>
</div>
</main><footer>PeduliSekolah · Aplikasi pembelajaran PHP & MySQL</footer>
</body></html>
