<?php
require_once '../includes/auth.php';
$active_page     = 'riwayat';
$page_title      = 'Riwayat Sesi';
$page_breadcrumb = 'Azhar Tani Mandiri / Riwayat Sesi';

// Hapus sesi jika diminta
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $hid = intval($_GET['hapus']);
    $conn->query("DELETE FROM tb_sesi WHERE id=$hid");
    header('Location: riwayat.php?msg=hapus');
    exit;
}

$msg = $_GET['msg'] ?? '';
$semua = dbFetchAll($conn, "SELECT * FROM tb_sesi ORDER BY created_at DESC");
$warna = ['c1'=>'#2d6a4f','c2'=>'#f59e0b','c3'=>'#94a3b8'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Riwayat Sesi — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <?php if ($msg === 'hapus'): ?>
      <div class="alert alert-success mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <div class="alert-text">Sesi berhasil dihapus.</div>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title">Semua riwayat sesi clustering</div>
            <div style="font-size:11px;color:var(--text3);margin-top:2px"><?= count($semua) ?> sesi tersimpan</div>
          </div>
          <a href="upload.php" class="btn btn-primary btn-sm">
            <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Upload data baru
          </a>
        </div>

        <?php if ($semua): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Periode</th>
                <th>Data mentah</th>
                <th>Produk unik</th>
                <th>Iterasi</th>
                <th>SSE akhir</th>
                <th>Silhouette</th>
                <th>C1</th><th>C2</th><th>C3</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($semua as $i => $s):
                // Ambil distribusi cluster
                $dist = dbFetchAll($conn,
                  "SELECT cluster, COUNT(*) as jml FROM tb_hasil WHERE sesi_id=? GROUP BY cluster",
                  [$s['id']], 'i'
                );
                $dc = ['c1'=>0,'c2'=>0,'c3'=>0];
                foreach ($dist as $d) $dc[$d['cluster']] = $d['jml'];
              ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td style="font-weight:500;max-width:160px"><?= htmlspecialchars($s['nama_periode']) ?></td>
                <td class="font-mono"><?= number_format($s['jumlah_data_mentah']) ?></td>
                <td class="font-mono"><?= $s['jumlah_produk'] ?: '—' ?></td>
                <td class="font-mono"><?= $s['total_iterasi'] ?: '—' ?></td>
                <td class="font-mono" style="color:var(--g2)"><?= $s['sse_akhir'] ?: '—' ?></td>
                <td class="font-mono"><?= $s['silhouette_score'] ?: '—' ?></td>
                <td style="color:var(--g2);font-weight:500"><?= $dc['c1'] ?: '—' ?></td>
                <td style="color:#b45309;font-weight:500"><?= $dc['c2'] ?: '—' ?></td>
                <td style="color:#64748b;font-weight:500"><?= $dc['c3'] ?: '—' ?></td>
                <td>
                  <span class="badge <?= $s['status']==='selesai'?'badge-green':($s['status']==='proses'?'badge-blue':'badge-red') ?>">
                    <?= ucfirst($s['status']) ?>
                  </span>
                </td>
                <td style="font-size:11px;color:var(--text3);white-space:nowrap">
                  <?= date('d M Y, H.i', strtotime($s['created_at'])) ?>
                </td>
                <td>
                  <div style="display:flex;gap:6px">
                    <?php if ($s['status'] === 'selesai'): ?>
                    <a href="hasil.php?sesi_id=<?= $s['id'] ?>" class="btn btn-sm btn-secondary" style="padding:4px 8px;font-size:10px">Hasil</a>
                    <a href="laporan.php?sesi_id=<?= $s['id'] ?>" class="btn btn-sm btn-secondary" style="padding:4px 8px;font-size:10px">Laporan</a>
                    <?php else: ?>
                    <a href="proses.php?sesi_id=<?= $s['id'] ?>" class="btn btn-sm btn-primary" style="padding:4px 8px;font-size:10px">Proses</a>
                    <?php endif; ?>
                    <a href="riwayat.php?hapus=<?= $s['id'] ?>"
                       class="btn btn-sm btn-danger" style="padding:4px 8px;font-size:10px"
                       onclick="return confirm('Hapus sesi ini? Data hasil juga akan terhapus.')">Hapus</a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:50px 0;color:var(--text3)">
          <div style="font-size:14px;font-weight:500;margin-bottom:8px">Belum ada riwayat</div>
          <div style="font-size:12px;margin-bottom:20px">Upload dan proses data pertama untuk memulai</div>
          <a href="upload.php" class="btn btn-primary">Upload data sekarang</a>
        </div>
        <?php endif; ?>
      </div>

    </main>
    <footer class="app-footer">
      <div class="footer-left"><div class="online-dot"></div><?= APP_NAME ?> &copy; <?= date('Y') ?></div>
      <div class="footer-right"><div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div></div>
    </footer>
  </div>
</div>
</body>
</html>
