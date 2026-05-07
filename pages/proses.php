<?php
require_once '../includes/auth.php';
require_once '../includes/kmeans_engine.php';
$active_page     = 'proses';
$page_title      = 'Proses Clustering';
$page_breadcrumb = 'Azhar Tani Mandiri / Proses Clustering';

// Centroid default dari skripsi
$CENTROID_DEFAULT = [
    [0.6157, 0.1505],  // C1
    [0.1116, 0.0322],  // C2
    [0.0207, 0.0056],  // C3
];

$msg     = '';
$type    = '';
$hasil   = null;
$sesi    = null;

// Ambil sesi_id dari parameter atau session
$sesi_id = intval($_GET['sesi_id'] ?? $_POST['sesi_id'] ?? 0);

// Jika tidak ada, ambil sesi terakhir yang belum selesai
if (!$sesi_id) {
    $s = dbFetchOne($conn, "SELECT id FROM tb_sesi WHERE status='proses' ORDER BY created_at DESC LIMIT 1");
    $sesi_id = $s ? $s['id'] : 0;
}

if ($sesi_id) {
    $sesi = dbFetchOne($conn, "SELECT * FROM tb_sesi WHERE id=?", [$sesi_id], 'i');
}

// ── Proses clustering saat form disubmit ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sesi_id) {
    // Ambil centroid dari form
    $mode = $_POST['mode_centroid'] ?? 'default';
    if ($mode === 'manual') {
        $centroids_awal = [
            [floatval($_POST['c1_qty']), floatval($_POST['c1_total'])],
            [floatval($_POST['c2_qty']), floatval($_POST['c2_total'])],
            [floatval($_POST['c3_qty']), floatval($_POST['c3_total'])],
        ];
    } else {
        $centroids_awal = $CENTROID_DEFAULT;
    }

    // 1. Ambil data mentah dari DB
    $raw = dbFetchAll($conn,
        "SELECT nama_barang, qty, harga, total, tanggal FROM tb_upload WHERE sesi_id=?",
        [$sesi_id], 'i'
    );

    // 2. Cleaning
    $bersih = cleaningData($raw);
    $jml_bersih = count($bersih);

    // 3. Pivot
    $pivot = pivotData($bersih);
    $jml_produk = count($pivot);

    // 4. Normalisasi Min-Max
    [$pivot, $qty_min, $qty_max]     = normalisasiMinMax($pivot, 'qty');
    [$pivot, $total_min, $total_max] = normalisasiMinMax($pivot, 'total');

    // 5. Simpan pivot ke DB (hapus dulu jika ada)
    $conn->query("DELETE FROM tb_pivot WHERE sesi_id=$sesi_id");
    foreach ($pivot as $p) {
        dbInsert($conn,
            "INSERT INTO tb_pivot (sesi_id,no,nama_barang,qty,total,qty_norm,total_norm)
             VALUES (?,?,?,?,?,?,?)",
            [$sesi_id, $p['no'], $p['nama_barang'],
             $p['qty'], $p['total'], $p['qty_norm'], $p['total_norm']],
            'iisdddd'
        );
    }

    // 6. Jalankan K-Means
    $kmeans = kmeansManaual($pivot, $centroids_awal, $max_iter);
    $label          = $kmeans['label'];
    $centroid_akhir = $kmeans['centroid_akhir'];
    $jarak          = $kmeans['jarak'];
    $log_iterasi    = $kmeans['log_iterasi'];
    $sse_history    = $kmeans['sse_history'];
    $total_iterasi  = count($log_iterasi);
    $sse_akhir      = end($sse_history);

    // 7. Hitung Silhouette Score
    $sil_score = silhouetteScore($pivot, $label);

    // 8. Label kategori
    $peta_label = labelKategori($centroid_akhir);

    // 9. Simpan log iterasi
    $conn->query("DELETE FROM tb_iterasi WHERE sesi_id=$sesi_id");
    foreach ($log_iterasi as $log) {
        $j = $log['iterasi'] - 1;
        dbInsert($conn,
            "INSERT INTO tb_iterasi
             (sesi_id,iterasi,sse_total,sse_c1,sse_c2,sse_c3,
              jumlah_c1,jumlah_c2,jumlah_c3,centroid_c1,centroid_c2,centroid_c3)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $sesi_id, $log['iterasi'],
                $log['sse_total'],
                $log['sse_per'][0], $log['sse_per'][1], $log['sse_per'][2],
                $log['jumlah'][0],  $log['jumlah'][1],  $log['jumlah'][2],
                json_encode($log['centroid_baru'][0]),
                json_encode($log['centroid_baru'][1]),
                json_encode($log['centroid_baru'][2]),
            ],
            'iiddddiiisss'
        );
    }

    // 10. Simpan hasil cluster ke tb_hasil
    $conn->query("DELETE FROM tb_hasil WHERE sesi_id=$sesi_id");
    foreach ($pivot as $i => $p) {
        $cl  = 'c' . $label[$i];
        $kat = $peta_label[$cl] ?? 'tidak diketahui';
        dbInsert($conn,
            "INSERT INTO tb_hasil
             (sesi_id,no,nama_barang,qty,total,qty_norm,total_norm,
              jarak_c1,jarak_c2,jarak_c3,jarak_min,cluster,kategori)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $sesi_id, $p['no'], $p['nama_barang'],
                $p['qty'], $p['total'], $p['qty_norm'], $p['total_norm'],
                $jarak[$i][0], $jarak[$i][1], $jarak[$i][2],
                min($jarak[$i]), $cl, $kat,
            ],
            'iisddddddddss'
        );
    }

    // 11. Update sesi
    $conn->query(
        "UPDATE tb_sesi SET
           jumlah_data_bersih=$jml_bersih,
           jumlah_produk=$jml_produk,
           centroid_awal='" . $conn->real_escape_string(json_encode($centroids_awal)) . "',
           centroid_akhir='" . $conn->real_escape_string(json_encode($centroid_akhir)) . "',
           total_iterasi=$total_iterasi,
           sse_akhir=$sse_akhir,
           silhouette_score=$sil_score,
           status='selesai'
         WHERE id=$sesi_id"
    );

    $msg  = "✓ Clustering selesai! $total_iterasi iterasi, SSE akhir $sse_akhir, Silhouette $sil_score";
    $type = 'success';
    // Redirect ke hasil
    header("Location: hasil.php?sesi_id=$sesi_id&done=1");
    exit;
}

// Ambil semua sesi untuk dropdown
$semua_sesi = dbFetchAll($conn, "SELECT * FROM tb_sesi ORDER BY created_at DESC");
// Info sesi terpilih
if ($sesi_id && !$sesi) {
    $sesi = dbFetchOne($conn, "SELECT * FROM tb_sesi WHERE id=?", [$sesi_id], 'i');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Proses Clustering — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <?php if ($msg): ?>
      <div class="alert alert-<?= $type === 'success' ? 'success' : 'error' ?> mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
        <div class="alert-text"><?= htmlspecialchars($msg) ?></div>
      </div>
      <?php endif; ?>

      <form method="POST" id="formProses">
        <input type="hidden" name="sesi_id" value="<?= $sesi_id ?>">

        <div class="grid-2" style="align-items:start">

          <!-- Kiri: pilih data + centroid -->
          <div style="display:flex;flex-direction:column;gap:14px">

            <!-- Pilih sesi/data -->
            <div class="card">
              <div class="card-head"><div class="card-title">Pilih data yang akan diproses</div></div>
              <div class="card-body">
                <select name="sesi_id_sel" id="sesiSelect"
                        style="width:100%;padding:10px 12px;border:1px solid var(--border);
                               border-radius:9px;font-size:13px;color:var(--text1);outline:none"
                        onchange="window.location.href='proses.php?sesi_id='+this.value">
                  <option value="">-- Pilih periode data --</option>
                  <?php foreach ($semua_sesi as $s): ?>
                  <option value="<?= $s['id'] ?>"
                          <?= $sesi_id == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nama_periode']) ?>
                    (<?= $s['jumlah_data_mentah'] ?> baris ·
                    <?= date('d M Y', strtotime($s['created_at'])) ?>)
                    <?= $s['status'] === 'selesai' ? ' ✓' : '' ?>
                  </option>
                  <?php endforeach; ?>
                </select>

                <?php if ($sesi): ?>
                <div style="margin-top:12px;display:grid;grid-template-columns:1fr 1fr;gap:8px">
                  <?php $info = [
                    ['Data mentah', $sesi['jumlah_data_mentah'].' baris'],
                    ['Status', ucfirst($sesi['status'])],
                    ['Upload', date('d M Y, H.i', strtotime($sesi['created_at']))],
                    ['File', htmlspecialchars($sesi['nama_file'] ?? '—')],
                  ];
                  foreach ($info as $inf): ?>
                  <div style="background:var(--bg);border-radius:8px;padding:8px 10px">
                    <div style="font-size:10px;color:var(--text3)"><?= $inf[0] ?></div>
                    <div style="font-size:12px;font-weight:500;color:var(--text1);margin-top:2px"><?= $inf[1] ?></div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Centroid awal -->
            <div class="card">
              <div class="card-head">
                <div>
                  <div class="card-title">Centroid awal</div>
                  <div style="font-size:11px;color:var(--text3);margin-top:2px">Titik awal pengelompokan K-Means</div>
                </div>
              </div>
              <div class="card-body">
                <input type="hidden" name="mode_centroid" value="default">
                <div class="alert alert-info mb-16">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <div class="alert-text">Menggunakan centroid awal untuk konsistensi hasil antar periode.</div>
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:12px">
                  <thead>
                    <tr>
                      <th style="text-align:left;padding:7px 10px;font-size:11px;color:var(--text2);border-bottom:0.5px solid var(--border)">Cluster</th>
                      <th style="text-align:left;padding:7px 10px;font-size:11px;color:var(--text2);border-bottom:0.5px solid var(--border)">Kategori</th>
                      <th style="padding:7px 10px;font-size:11px;color:var(--text2);border-bottom:0.5px solid var(--border);text-align:center">Qty_Norm</th>
                      <th style="padding:7px 10px;font-size:11px;color:var(--text2);border-bottom:0.5px solid var(--border);text-align:center">Total_Norm</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ([
                      ['C1','#2d6a4f','Paling laris','badge-green',0.6157,0.1505],
                      ['C2','#f59e0b','Cukup laris', 'badge-amber',0.1116,0.0322],
                      ['C3','#94a3b8','Kurang laris','badge-gray', 0.0207,0.0056],
                    ] as $cl): ?>
                    <tr>
                      <td style="padding:9px 10px;border-bottom:0.5px solid var(--border)">
                        <span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:<?= $cl[1] ?>;margin-right:6px;vertical-align:middle"></span>
                        <strong><?= $cl[0] ?></strong>
                      </td>
                      <td style="padding:9px 10px;border-bottom:0.5px solid var(--border)">
                        <span class="badge <?= $cl[3] ?>"><?= $cl[2] ?></span>
                      </td>
                      <td style="padding:9px 10px;border-bottom:0.5px solid var(--border);text-align:center;font-family:monospace;font-size:12px"><?= $cl[4] ?></td>
                      <td style="padding:9px 10px;border-bottom:0.5px solid var(--border);text-align:center;font-family:monospace;font-size:12px"><?= $cl[5] ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
                <div style="margin-top:8px;text-align:right;font-size:10px;color:var(--text3)">Sumber: penelitian skripsi 2026</div>
              </div>
            </div>

            <!-- Pengaturan iterasi -->
            <div class="card">
              <div class="card-head"><div class="card-title">Pengaturan iterasi</div></div>
              <div class="card-body">
                <label style="font-size:12px;color:var(--text2);display:block;margin-bottom:6px">Maksimum iterasi</label>
                <select name="max_iter"
                        style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:9px;font-size:13px;color:var(--text1);outline:none">
                  <option value="10" selected>10 iterasi (rekomendasi)</option>
                  <option value="5">5 iterasi</option>
                  <option value="20">20 iterasi</option>
                  <option value="50">50 iterasi</option>
                </select>
                <div style="font-size:10px;color:var(--text3);margin-top:6px">
                  Proses berhenti otomatis saat centroid tidak berubah (konvergen)
                </div>
              </div>
            </div>
          </div>

          <!-- Kanan: tombol proses + info -->
          <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card">
              <div class="card-head"><div class="card-title">Ringkasan sebelum proses</div></div>
              <div class="card-body">
                <?php if (!$sesi_id): ?>
                <div style="text-align:center;padding:30px 0;color:var(--text3)">
                  <div style="font-size:13px">Pilih data terlebih dahulu</div>
                  <div style="font-size:11px;margin-top:4px">atau <a href="upload.php" style="color:var(--g2)">upload data baru</a></div>
                </div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px">
                  <?php $proses_info = [
                    ['Periode', htmlspecialchars($sesi['nama_periode'] ?? '—')],
                    ['Metode', 'K-Means Manual (K=3)'],
                    ['Normalisasi', 'Min-Max Normalization'],
                    ['Centroid awal', 'Default dari skripsi'],
                    ['Validasi', 'SSE + Silhouette Score'],
                  ];
                  foreach ($proses_info as $pi): ?>
                  <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:0.5px solid var(--border)">
                    <span style="font-size:11px;color:var(--text2)"><?= $pi[0] ?></span>
                    <span style="font-size:11px;font-weight:500;color:var(--text1)"><?= $pi[1] ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>

                <!-- Loading indicator -->
                <div id="loadingWrap" style="display:none;margin-bottom:14px">
                  <div class="progress-label">
                    <span id="loadingText">Menjalankan clustering...</span>
                    <span id="loadingPct">0%</span>
                  </div>
                  <div class="progress-track">
                    <div class="progress-fill" id="loadingBar" style="width:0%"></div>
                  </div>
                  <div style="font-size:10px;color:var(--text3);margin-top:6px" id="loadingStep">
                    Mempersiapkan data...
                  </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full" id="btnProses"
                        <?= !$sesi_id ? 'disabled' : '' ?>>
                  <svg viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                  Jalankan K-Means Clustering
                </button>

                <?php if ($sesi && $sesi['status'] === 'selesai'): ?>
                <div class="alert alert-success mt-12">
                  <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                  <div class="alert-text">
                    Data ini sudah pernah diproses. Menjalankan ulang akan menimpa hasil sebelumnya.
                    <br><a href="hasil.php?sesi_id=<?= $sesi_id ?>" style="color:var(--g2);font-weight:500">Lihat hasil sebelumnya →</a>
                  </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>

            <!-- Penjelasan proses untuk dosen -->
            <div class="card">
              <div class="card-head"><div class="card-title">Alur proses sistem</div></div>
              <div class="card-body">
                <?php $steps = [
                  ['1','Cleaning data','Hapus baris kosong, duplikat, konversi tipe data'],
                  ['2','Pivot table','Groupby nama barang → sum Qty & Total'],
                  ['3','Normalisasi','Min-Max normalization ke skala 0–1'],
                  ['4','K-Means','Hitung jarak Euclidean, assign cluster, update centroid'],
                  ['5','Konvergensi','Iterasi berhenti jika centroid tidak berubah'],
                  ['6','Validasi','Hitung SSE & Silhouette Score'],
                ];
                foreach ($steps as $s): ?>
                <div style="display:flex;align-items:flex-start;gap:10px;padding:7px 0;border-bottom:0.5px solid var(--border)">
                  <div style="width:22px;height:22px;background:var(--g5);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:600;color:var(--g2);flex-shrink:0">
                    <?= $s[0] ?>
                  </div>
                  <div>
                    <div style="font-size:12px;font-weight:500;color:var(--text1)"><?= $s[1] ?></div>
                    <div style="font-size:10px;color:var(--text3);margin-top:1px"><?= $s[2] ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </form>

    </main>
    <footer class="app-footer">
      <div class="footer-left"><div class="online-dot"></div><?= APP_NAME ?> &copy; <?= date('Y') ?></div>
      <div class="footer-right"><div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div></div>
    </footer>
  </div>
</div>

<script>
const defaults = {
  c1_qty:0.6157,c1_total:0.1505,
  c2_qty:0.1116,c2_total:0.0322,
  c3_qty:0.0207,c3_total:0.0056
};
function setMode(mode) {
  document.getElementById('modeCentroid').value = mode;
  const isManual = mode === 'manual';
  document.querySelectorAll('.c-input').forEach(i => i.disabled = !isManual);
  document.getElementById('btnDefault').className = 'btn btn-sm ' + (isManual ? 'btn-secondary' : 'btn-primary');
  document.getElementById('btnManual').className  = 'btn btn-sm ' + (isManual ? 'btn-primary' : 'btn-secondary');
  document.getElementById('infoDefault').style.display = isManual ? 'none' : 'flex';
}
function resetDefault() {
  Object.entries(defaults).forEach(([id,val]) => {
    const el = document.getElementById(id);
    if (el) el.value = val;
  });
}
// Loading animasi saat submit
const steps = [
  'Membaca data dari database...',
  'Menjalankan data cleaning...',
  'Membangun pivot table...',
  'Normalisasi Min-Max...',
  'Menghitung jarak Euclidean...',
  'Iterasi K-Means berjalan...',
  'Menghitung SSE & Silhouette...',
  'Menyimpan hasil ke database...',
];
document.getElementById('formProses').addEventListener('submit', function() {
  document.getElementById('loadingWrap').style.display = 'block';
  document.getElementById('btnProses').disabled = true;
  let pct = 0, si = 0;
  const iv = setInterval(() => {
    pct = Math.min(pct + Math.random() * 12 + 3, 95);
    document.getElementById('loadingBar').style.width = pct + '%';
    document.getElementById('loadingPct').textContent = Math.round(pct) + '%';
    if (si < steps.length) {
      document.getElementById('loadingStep').textContent = steps[si++];
    }
  }, 400);
});
</script>
</body>
</html>
