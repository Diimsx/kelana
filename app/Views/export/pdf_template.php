<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Itinerary <?= esc($trip['destination']) ?> - KELANA</title>
    <style>
        @page { margin: 25px 30px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #26170e; line-height: 1.4; background-color: #ffffff; }
        h1, h2, h3 { color: #26170e; margin-top: 0; }
        .header { border-bottom: 2px solid #ea580c; padding-bottom: 12px; margin-bottom: 15px; }
        .brand { font-size: 22px; font-weight: bold; color: #ea580c; letter-spacing: 1px; }
        .tagline { font-size: 10px; color: #876d5a; }
        .trip-meta { width: 100%; margin-top: 10px; margin-bottom: 15px; border-collapse: collapse; }
        .trip-meta td { padding: 4px 6px; font-size: 11px; }
        .meta-label { font-weight: bold; color: #5a4030; width: 18%; }
        .meta-val { color: #26170e; }
        .section-title { font-size: 13px; font-weight: bold; background: #fff7ed; color: #c2410c; padding: 6px 10px; border-left: 4px solid #ea580c; margin-top: 15px; margin-bottom: 10px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.data-table th { background: #fffaf5; color: #5a4030; font-weight: bold; text-align: left; padding: 6px; border-bottom: 1px solid #f5e6d8; font-size: 10px; text-transform: uppercase; }
        table.data-table td { padding: 6px; border-bottom: 1px solid #f5e6d8; vertical-align: top; font-size: 10px; }
        .badge { display: inline-block; padding: 2px 5px; font-size: 9px; font-weight: bold; border-radius: 3px; background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .disclaimer { margin-top: 25px; padding: 10px; background: #fffaf5; border: 1px solid #fed7aa; border-radius: 4px; font-size: 9px; color: #9a3412; }
        .page-break { page-break-before: always; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">KELANA</div>
        <div class="tagline">Smart Vacation Itinerary Planner &copy; <?= date('Y') ?></div>
    </div>

    <h2><?= esc($trip['destination']) ?></h2>
    <p style="color: #5a4030; font-style: italic; margin-bottom: 12px;">&ldquo;<?= esc($version['summary'] ?? '') ?>&rdquo;</p>

    <table class="trip-meta">
        <tr>
            <td class="meta-label">Periode:</td>
            <td class="meta-val"><?= esc($trip['start_date']) ?> s/d <?= esc($trip['end_date']) ?></td>
            <td class="meta-label">Total Anggaran:</td>
            <td class="meta-val"><?= esc($trip['currency']) ?> <?= number_format((float)$trip['budget'], 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Orang:</td>
            <td class="meta-val"><?= esc($trip['people_count']) ?> Orang</td>
            <td class="meta-label">Versi:</td>
            <td class="meta-val">Versi <?= esc($version['version_no']) ?> (<?= esc($version['source']) ?> - <?= esc($version['model']) ?>)</td>
        </tr>
    </table>

    <!-- 1. ITINERARY -->
    <div class="section-title">1. JADWAL PERJALANAN (ITINERARY)</div>
    <?php foreach ($itineraryByDay as $day => $items): ?>
        <h3 style="font-size: 11px; margin-bottom: 5px; color: #ea580c;">Hari ke-<?= $day ?></h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Waktu</th>
                    <th style="width: 28%;">Kegiatan</th>
                    <th style="width: 25%;">Lokasi</th>
                    <th style="width: 15%;">Kategori</th>
                    <th style="width: 20%;" class="text-right">Estimasi Biaya</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= esc($item['time']) ?></strong></td>
                        <td>
                            <strong><?= esc($item['title']) ?></strong>
                            <?php if (! empty($item['notes'])): ?>
                                <br><span style="color: #876d5a; font-size: 9px;"><?= esc($item['notes']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($item['location']) ?></td>
                        <td><span class="badge"><?= esc(ucfirst($item['category'])) ?></span></td>
                        <td class="text-right"><?= esc($trip['currency']) ?> <?= number_format((float)$item['estimated_cost'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>

    <!-- 2. WORST CASES -->
    <div class="section-title">2. SKENARIO CADANGAN (WORST CASE & BACKUP PLAN)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30%;">Skenario Risiko</th>
                <th style="width: 30%;">Dampak</th>
                <th style="width: 40%;">Rencana Cadangan (Backup Plan)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($worstCases as $wc): ?>
                <tr>
                    <td><strong style="color: #e11d48;"><?= esc($wc['scenario']) ?></strong></td>
                    <td><?= esc($wc['impact']) ?></td>
                    <td><strong style="color: #ea580c;"><?= esc($wc['backup_plan']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="page-break"></div>

    <!-- 3. SMART PACKING -->
    <div class="section-title">3. PANDUAN BAWAAN (SMART PACKING)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30%;">Kategori</th>
                <th style="width: 70%;">Nama Perlengkapan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($packingByCategory as $cat => $items): ?>
                <tr>
                    <td><strong><?= esc($cat) ?></strong></td>
                    <td><?= esc(implode(', ', $items)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- 4. SPENDING REKAP -->
    <div class="section-title">4. REKAPITULASI BIAYA (SPENDING)</div>
    <table class="data-table" style="width: 60%;">
        <thead>
            <tr>
                <th>Kategori Pengeluaran</th>
                <th class="text-right">Total Biaya</th>
            </tr>
        </thead>
        <tbody>
            <?php 
                $totalCalculated = 0;
                foreach ($spending as $sp): 
                    $totalCalculated += (int)$sp['total_amount'];
            ?>
                <tr>
                    <td><?= esc(ucfirst($sp['category'])) ?></td>
                    <td class="text-right"><?= esc($trip['currency']) ?> <?= number_format((float)$sp['total_amount'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr style="background: #fff7ed; font-weight: bold; color: #ea580c;">
                <td>TOTAL ESTIMASI</td>
                <td class="text-right"><?= esc($trip['currency']) ?> <?= number_format($totalCalculated, 0, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>

    <div class="disclaimer">
        <strong>Pemberitahuan & Disclaimer:</strong><br>
        Seluruh rincian estimasi biaya, jam operasional, dan rute perjalanan dihitung secara otomatis oleh sistem kurasi AI KELANA dan bersifat perkiraan awal. Kondisi cuaca, kebijakan pengelola tempat wisata, tarif musiman, dan ketersediaan dapat berubah sewaktu-waktu. Selalu pastikan pengecekan ulang sebelum keberangkatan.
    </div>
</body>
</html>
