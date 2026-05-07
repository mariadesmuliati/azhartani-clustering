<?php
// includes/kmeans_engine.php
// Engine K-Means manual — 

/**
 * Normalisasi Min-Max
 * Formula: (x - min) / (max - min)
 */
function normalisasiMinMax(array $data, string $kolom): array {
    $values = array_column($data, $kolom);
    
    // Tambah ini — cegah error kalau data kosong
    if (empty($values)) {
        foreach ($data as &$row) {
            $row[$kolom . '_norm'] = 0.0;
        }
        return [$data, 0, 0];
    }
    
    $min = min($values);
    $max = max($values);
    $range = $max - $min;
    foreach ($data as &$row) {
        $row[$kolom . '_norm'] = $range > 0
            ? ($row[$kolom] - $min) / $range
            : 0.0;
    }
    return [$data, $min, $max];
}

/**
 * Jarak Euclidean antara dua titik 2D
 */
function jarakEuclidean(float $x1, float $y1, float $x2, float $y2): float {
    return sqrt(pow($x1 - $x2, 2) + pow($y1 - $y2, 2));
}

/**
 * K-Means manual — 3 cluster
 *
 * @param array  $data          Array produk dengan qty_norm & total_norm
 * @param array  $centroids_awal [[qty_norm, total_norm], ...]  3 centroid
 * @param int    $max_iter      Maksimum iterasi (default 10)
 * @return array [label, centroid_akhir, jarak_matrix, log_iterasi, sse_history]
 */
function kmeansManaual(array $data, array $centroids_awal, ?int $max_iter = 10): array {
    $max_iter   = $max_iter ?? 10;   // fallback kalau null
    $centroids  = $centroids_awal;
    $k          = count($centroids);
    $n          = count($data);
    $log_iter   = [];
    $sse_history = [];

    for ($iter = 1; $iter <= $max_iter; $iter++) {
        // ── Hitung jarak semua produk ke semua centroid ──
        $jarak = [];
        foreach ($data as $i => $row) {
            $jarak[$i] = [];
            for ($j = 0; $j < $k; $j++) {
                $jarak[$i][$j] = jarakEuclidean(
                    $row['qty_norm'], $row['total_norm'],
                    $centroids[$j][0], $centroids[$j][1]
                );
            }
        }

        // ── Assign cluster (indeks 1-based: c1, c2, c3) ──
        $label = [];
        foreach ($jarak as $i => $jrk) {
            $min_idx = array_keys($jrk, min($jrk))[0];
            $label[$i] = $min_idx + 1; // 1, 2, 3
        }

        // ── Hitung SSE per cluster & total ──
        $sse_per = [];
        $sse_total = 0;
        for ($j = 0; $j < $k; $j++) {
            $sse_cl = 0;
            foreach ($data as $i => $row) {
                if ($label[$i] === $j + 1) {
                    $sse_cl += pow($row['qty_norm']   - $centroids[$j][0], 2)
                             + pow($row['total_norm'] - $centroids[$j][1], 2);
                }
            }
            $sse_per[$j] = round($sse_cl, 4);
            $sse_total  += $sse_cl;
        }
        $sse_total = round($sse_total, 4);
        $sse_history[] = $sse_total;

        // ── Hitung jumlah anggota per cluster ──
        $jumlah = [0, 0, 0];
        foreach ($label as $lbl) $jumlah[$lbl - 1]++;

        // ── Update centroid baru ──
        $centroid_baru = [];
        for ($j = 0; $j < $k; $j++) {
            $members_qty   = [];
            $members_total = [];
            foreach ($data as $i => $row) {
                if ($label[$i] === $j + 1) {
                    $members_qty[]   = $row['qty_norm'];
                    $members_total[] = $row['total_norm'];
                }
            }
            if (count($members_qty) > 0) {
                $centroid_baru[$j] = [
                    array_sum($members_qty)   / count($members_qty),
                    array_sum($members_total) / count($members_total),
                ];
            } else {
                $centroid_baru[$j] = $centroids[$j];
            }
        }

        // ── Simpan log iterasi ──
        $log_iter[] = [
            'iterasi'      => $iter,
            'centroid_masuk' => $centroids,
            'sse_per'      => $sse_per,
            'sse_total'    => $sse_total,
            'jumlah'       => $jumlah,
            'centroid_baru'=> $centroid_baru,
        ];

        // ── Cek konvergensi ──
        $konvergen = true;
        for ($j = 0; $j < $k; $j++) {
            if (abs($centroids[$j][0] - $centroid_baru[$j][0]) > 1e-6 ||
                abs($centroids[$j][1] - $centroid_baru[$j][1]) > 1e-6) {
                $konvergen = false;
                break;
            }
        }
        $centroids = $centroid_baru;
        if ($konvergen) break;
    }

    return [
        'label'          => $label,
        'centroid_akhir' => $centroids,
        'jarak'          => $jarak,
        'log_iterasi'    => $log_iter,
        'sse_history'    => $sse_history,
    ];
}

/**
 * Labeling kategori otomatis berdasarkan nilai Qty_Norm centroid
 * Centroid dengan Qty_Norm tertinggi = paling laris
 */
function labelKategori(array $centroid_akhir): array {
    $scores = [];
    foreach ($centroid_akhir as $j => $c) {
        $scores[$j] = $c[0]; // pakai qty_norm sebagai acuan
    }
    arsort($scores);
    $urutan = array_keys($scores);
    return [
        'c' . ($urutan[0] + 1) => 'paling laris',
        'c' . ($urutan[1] + 1) => 'cukup laris',
        'c' . ($urutan[2] + 1) => 'kurang laris',
    ];
}

/**
 * Silhouette Score — validasi kualitas cluster
 * Nilai mendekati 1 = cluster sangat bagus
 */
function silhouetteScore(array $data, array $label): float {
    $n = count($data);
    if ($n < 2) return 0.0;

    $scores = [];
    foreach ($data as $i => $row) {
        $cluster_i = $label[$i];

        // a(i) = rata-rata jarak ke anggota cluster sendiri
        $same = []; $diff = [];
        foreach ($data as $j => $other) {
            if ($i === $j) continue;
            $d = jarakEuclidean($row['qty_norm'], $row['total_norm'],
                                $other['qty_norm'], $other['total_norm']);
            if ($label[$j] === $cluster_i) {
                $same[] = $d;
            } else {
                $diff[$label[$j]][] = $d;
            }
        }

        $a = count($same) > 0 ? array_sum($same) / count($same) : 0;

        // b(i) = rata-rata jarak terkecil ke cluster lain
        $b_vals = [];
        foreach ($diff as $cl => $dists) {
            $b_vals[] = array_sum($dists) / count($dists);
        }
        $b = count($b_vals) > 0 ? min($b_vals) : 0;

        $max_ab = max($a, $b);
        $scores[$i] = $max_ab > 0 ? round(($b - $a) / $max_ab, 4) : 0.0;
    }

    return round(array_sum($scores) / count($scores), 4);
}

/**
 * Cleaning data: hapus null, duplikat, konversi tipe
 * Sama persis dengan proses cleaning di Colab
 */
function cleaningData(array $rows): array {
    $bersih = [];
    $seen   = [];

    foreach ($rows as $row) {
        // Skip baris yang nama_barang kosong
        if (empty($row['nama_barang'])) continue;

        $qty   = floatval($row['qty']   ?? 0);
        $harga = floatval($row['harga'] ?? 0);
        $total = floatval($row['total'] ?? 0);

        // Skip baris yang qty atau total 0/kosong
        if ($qty <= 0 || $total <= 0) continue;

        $bersih[] = $row;
    }
    return $bersih;
}

/**
 * Pivot: groupby nama_barang, sum qty & total
 * Sama dengan pivot_table di Colab
 */
function pivotData(array $rows): array {
    $pivot = [];
    foreach ($rows as $row) {
        $nama = trim($row['nama_barang']);
        if (!isset($pivot[$nama])) {
            $pivot[$nama] = ['nama_barang' => $nama, 'qty' => 0, 'total' => 0];
        }
        $pivot[$nama]['qty']   += floatval($row['qty']);
        $pivot[$nama]['total'] += floatval($row['total']);
    }
    // Sort by total descending (sama dengan sort_values di Colab)
    usort($pivot, fn($a, $b) => $b['total'] <=> $a['total']);
    // Reset index & tambah no
    $result = [];
    foreach (array_values($pivot) as $i => $p) {
        $p['no'] = $i + 1;
        $result[] = $p;
    }
    return $result;
}