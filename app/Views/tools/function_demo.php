<?php
helper(['url']);
$kasusUji = $kasusUji ?? [
    ['raw_plate' => '  b1234abc ', 'plate' => 'B 1234 ABC', 'plate_valid' => true, 'vehicle_type' => 'Mobil', 'type_valid' => true, 'duration' => '3', 'duration_valid' => true, 'cost' => 'Rp 15.000'],
    ['raw_plate' => 'f 5678 xyz', 'plate' => 'F 5678 XYZ', 'plate_valid' => true, 'vehicle_type' => 'Motor', 'type_valid' => true, 'duration' => '2', 'duration_valid' => true, 'cost' => 'Rp 4.000'],
    ['raw_plate' => 'B9012DEF', 'plate' => 'B 9012 DEF', 'plate_valid' => true, 'vehicle_type' => 'Mobil', 'type_valid' => true, 'duration' => '10', 'duration_valid' => true, 'cost' => 'Rp 45.000'],
    ['raw_plate' => '123', 'plate' => '123', 'plate_valid' => false, 'vehicle_type' => 'Truk', 'type_valid' => false, 'duration' => '0', 'duration_valid' => false, 'cost' => '-'],
];
$demoValues = $demoValues ?? ['B 1234 ABC', 3, 2.5, true, ['Motor', 'Mobil']];
$hasilPercobaan = $hasilPercobaan ?? [
    ['nilai' => 0, 'valid' => false],
    ['nilai' => 25, 'valid' => false],
    ['nilai' => 3, 'valid' => true],
];
$durasiDiterima = $durasiDiterima ?? 3;
$demoKendaraan = $demoKendaraan ?? ['plat' => 'B 1234 ABC', 'tipe' => 'Motor'];
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Tes Functions</title><style>body{font-family:Arial,sans-serif;padding:20px}table{border-collapse:collapse}th,td{border:1px solid #ccc;padding:8px 12px;font-size:13px}th{background:#f1f5f9}.ok{color:#166534}.gagal{color:#b91c1c}</style></head>
<body><p><a href="<?= site_url('/') ?>?beranda=1">← Kembali ke PARKIRKU</a></p><h2>Tes Function (PHP Developer A)</h2>
<table><tr><th>Input Plat</th><th>Plat Normal</th><th>Plat Valid?</th><th>Tipe</th><th>Tipe Valid?</th><th>Durasi</th><th>Durasi Valid?</th><th>Biaya</th></tr>
<?php foreach ($kasusUji as $case): ?><tr><td>"<?= esc($case['raw_plate'] ?? '') ?>"</td><td><?= esc($case['plate'] ?? '') ?></td><td class="<?= !empty($case['plate_valid'])?'ok':'gagal' ?>"><?= !empty($case['plate_valid'])?'Ya':'Tidak' ?></td><td><?= esc($case['vehicle_type'] ?? '') ?></td><td class="<?= !empty($case['type_valid'])?'ok':'gagal' ?>"><?= !empty($case['type_valid'])?'Ya':'Tidak' ?></td><td><?= esc($case['duration'] ?? '') ?></td><td class="<?= !empty($case['duration_valid'])?'ok':'gagal' ?>"><?= !empty($case['duration_valid'])?'Ya':'Tidak' ?></td><td><?= esc($case['cost'] ?? '-') ?></td></tr><?php endforeach; ?>
</table>
<h3>Demo Tipe Data</h3><pre><?php foreach (($demoValues ?? []) as $value) { var_dump($value); } ?></pre>
<h3>Demo DO-WHILE: Input Ulang Durasi</h3><p>Program mencoba durasi contoh secara berurutan sampai menemukan nilai valid.</p><table><tr><th>Percobaan</th><th>Durasi</th><th>Hasil Validasi</th></tr><?php foreach ($hasilPercobaan as $index=>$attempt): ?><tr><td><?= $index+1 ?></td><td><?= esc($attempt['nilai']) ?> jam</td><td class="<?= !empty($attempt['valid'])?'ok':'gagal' ?>"><?= !empty($attempt['valid'])?'Valid':'Tidak valid, coba ulang' ?></td></tr><?php endforeach; ?></table><p>Durasi valid yang diterima: <strong><?= esc($durasiDiterima ?? 'Belum ada') ?><?= isset($durasiDiterima) ? ' jam' : '' ?></strong></p>
<h3>Demo Class dan Object Kendaraan</h3><p>Object <?= esc($demoKendaraan['plat'] ?? '') ?> (<?= esc($demoKendaraan['tipe'] ?? '') ?>), durasi dihitung saat kendaraan keluar.</p>
</body></html>
