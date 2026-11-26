<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-8">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-crown"></i>
                </span>
                <span>Panel Super Admin KELANA</span>
            </h1>
            <p class="text-xs text-ink-soft">Pusat kendali parameter LLM, audit log, pengguna, dan eskalasi sistem.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= site_url('/admin/settings') ?>" class="px-4 py-2 bg-surface border border-line hover:bg-canvas text-ink-soft font-bold text-xs rounded-full shadow-soft transition">
                <i class="fa-solid fa-sliders mr-1 text-brand-500"></i> Pengaturan
            </a>
            <a href="<?= site_url('/admin/users') ?>" class="px-4 py-2 bg-surface border border-line hover:bg-canvas text-ink-soft font-bold text-xs rounded-full shadow-soft transition">
                <i class="fa-solid fa-users mr-1 text-brand-500"></i> Pengguna
            </a>
            <a href="<?= site_url('/admin/appeals') ?>" class="px-4 py-2 bg-surface border border-line hover:bg-canvas text-ink-soft font-bold text-xs rounded-full shadow-soft transition flex items-center gap-1.5">
                <i class="fa-solid fa-gavel text-brand-500"></i>
                <span>Banding</span>
                <?php if (! empty($pendingAppealsCount)): ?>
                    <span class="px-1.5 py-0.2 rounded-full bg-danger-500 text-white text-[10px] font-extrabold animate-pulse">
                        <?= $pendingAppealsCount ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="<?= site_url('/admin/logs') ?>" class="px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                <i class="fa-solid fa-list-check mr-1"></i> Audit & LLM Logs
            </a>
        </div>
    </div>

    <!-- 4 Metrics Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-surface p-5 rounded-card border border-line shadow-soft">
            <span class="text-[11px] text-ink-faint font-bold uppercase tracking-wider">Total Pengguna</span>
            <p class="text-2xl font-display font-extrabold text-ink mt-1"><?= $totalUsers ?></p>
        </div>
        <div class="bg-surface p-5 rounded-card border border-line shadow-soft">
            <span class="text-[11px] text-ink-faint font-bold uppercase tracking-wider">Total Itinerary Dibuat</span>
            <p class="text-2xl font-display font-extrabold text-brand-600 mt-1"><?= $totalTrips ?></p>
        </div>
        <div class="bg-surface p-5 rounded-card border border-line shadow-soft">
            <span class="text-[11px] text-ink-faint font-bold uppercase tracking-wider">Laporan Terbuka / Eskalasi</span>
            <p class="text-2xl font-display font-extrabold text-amber-600 mt-1"><?= $openReports ?></p>
        </div>
        <div class="bg-surface p-5 rounded-card border border-line shadow-soft">
            <span class="text-[11px] text-ink-faint font-bold uppercase tracking-wider">Panggilan API LLM</span>
            <p class="text-2xl font-display font-extrabold text-brand-500 mt-1"><?= $totalLlmCalls ?></p>
        </div>
    </div>

    <!-- Quick Status Box -->
    <div class="p-6 bg-gradient-to-r from-ink to-brand-900 rounded-card text-white shadow-lift flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <span class="text-xs font-semibold text-brand-300 uppercase tracking-wider">Status Mode Model Saat Ini:</span>
            <h3 class="text-xl font-display font-extrabold mt-0.5 uppercase tracking-wide flex items-center gap-2">
                <span class="w-3 h-3 rounded-full <?= $llmMode === 'gemini' ? 'bg-success-400 animate-pulse' : 'bg-amber-400' ?>"></span>
                <span><?= esc($llmMode) ?></span>
            </h3>
            <p class="text-xs text-white/80 mt-1">Kuota Harian Default: <?= $dailyQuota ?> generate / pengguna.</p>
        </div>

        <a href="<?= site_url('/admin/settings') ?>" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition">
            Kelola Pengaturan & Kuota &rarr;
        </a>
    </div>

    <!-- Recent LLM Calls Table -->
    <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
        <div class="p-5 border-b border-line flex justify-between items-center">
            <h3 class="font-display font-bold text-sm text-ink">Aktivitas Panggilan LLM Terbaru</h3>
            <a href="<?= site_url('/admin/logs') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 transition">Lihat Log Lengkap &rarr;</a>
        </div>

        <table class="w-full text-xs text-left">
            <thead class="bg-canvas text-ink-faint font-bold text-[10px] uppercase border-b border-line">
                <tr>
                    <th class="p-4">Provider</th>
                    <th class="p-4">Model</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Durasi</th>
                    <th class="p-4">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($recentLlmCalls as $call): ?>
                    <tr class="hover:bg-canvas transition">
                        <td class="p-4 font-bold uppercase text-ink"><?= esc($call['provider']) ?></td>
                        <td class="p-4 text-ink-soft font-mono"><?= esc($call['model']) ?></td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $call['status'] === 'success' ? 'bg-success-50 text-success-500' : 'bg-danger-50 text-danger-500' ?>">
                                <?= strtoupper($call['status']) ?>
                            </span>
                        </td>
                        <td class="p-4 text-ink-soft"><?= $call['duration_ms'] ?> ms</td>
                        <td class="p-4 text-ink-faint"><?= date('d M H:i:s', strtotime($call['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
