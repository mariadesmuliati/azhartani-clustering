<?php
// test_excel.php — Taruh di C:\xampp\htdocs\azhar-tani\
// Akses: localhost/azhar-tani/test_excel.php
// Hapus file ini setelah debug selesai!

echo "<h2>Test Parse Excel</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $path = $_FILES['file']['tmp_name'];
    $name = $_FILES['file']['name'];
    echo "<p>File: <b>$name</b> | Size: " . $_FILES['file']['size'] . " bytes</p>";

    // Test 1: Bisa dibuka sebagai ZIP?
    $zip = new ZipArchive();
    $ok  = $zip->open($path);
    echo "<p>ZipArchive open: " . ($ok === true ? "✅ OK" : "❌ GAGAL (kode: $ok)") . "</p>";

    if ($ok === true) {
        // Test 2: Ada sharedStrings?
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        echo "<p>sharedStrings.xml: " . ($ss ? "✅ Ada (" . strlen($ss) . " bytes)" : "⚠️ Tidak ada") . "</p>";

        // Test 3: Ada sheet1?
        $sh = $zip->getFromName('xl/worksheets/sheet1.xml');
        echo "<p>sheet1.xml: " . ($sh ? "✅ Ada (" . strlen($sh) . " bytes)" : "❌ TIDAK ADA") . "</p>";

        $zip->close();

        if ($sh) {
            // Test 4: Parse baris pertama
            $xml = simplexml_load_string($sh);
            $strings = [];
            if ($ss) {
                $ssXml = simplexml_load_string($ss);
                foreach ($ssXml->si as $si) {
                    $t = '';
                    foreach ($si->xpath('.//t') as $node) $t .= (string)$node;
                    $strings[] = $t;
                }
            }

            echo "<h3>Isi 5 baris pertama:</h3><table border='1' cellpadding='5'>";
            $rowCount = 0;
            foreach ($xml->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $cell) {
                    $colLetter = preg_replace('/[0-9]/', '', (string)$cell['r']);
                    $type = (string)$cell['t'];
                    $val  = '';
                    if ($type === 's') {
                        $val = $strings[(int)(string)$cell->v] ?? '[idx error]';
                    } elseif (isset($cell->v)) {
                        $val = (string)$cell->v;
                    }
                    // Tampilkan tipe juga
                    $cells[] = htmlspecialchars($val) . " <small style='color:gray'>[t=$type]</small>";
                }
                echo "<tr><td>" . implode("</td><td>", $cells) . "</td></tr>";
                if (++$rowCount >= 5) break;
            }
            echo "</table>";
        }
    }
} else {
?>
<form method="POST" enctype="multipart/form-data">
    <p>Upload file Excel kamu di sini untuk test:</p>
    <input type="file" name="file" accept=".xlsx">
    <button type="submit">Test Parse</button>
</form>
<?php } ?>
