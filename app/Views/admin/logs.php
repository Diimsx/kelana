<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-8" x-data="{ logTab: 'audit' }">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <span>Audit Log & Log Panggilan LLM</span>
            </h1>
            <p class="text-xs text-ink-soft">Catatan riwayat aksi administratif bersifat <em>append-only</em> dan tidak dapat disunting demi integritas audit dan kepatuhan sistem.</p>
        </div>
        <a href="<?= site_url('/admin') ?>" class="px-4 py-2 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Dashboard Admin</span>
        </a>
    </div>

    <!-- Tab switcher -->
    <div class="border-b border-line">
        <nav class="flex space-x-6 text-xs font-bold">
            <button type="button" @click="logTab = 'audit'"
                    :class="logTab === 'audit' ? 'text-brand-600 border-b-2 border-brand-500' : 'text-ink-soft hover:text-ink'"
                    class="py-3 px-1 transition flex items-center gap-2">
                <i class="fa-solid fa-clipboard-check"></i>
                <span>Audit Logs Sistem (<?= count($auditLogs) ?>)</span>
            </button>
            <button type="button" @click="logTab = 'llm'"
                    :class="logTab === 'llm' ? 'text-brand-600 border-b-2 border-brand-500' : 'text-ink-soft hover:text-ink'"
                    class="py-3 px-1 transition flex items-center gap-2">
                <i class="fa-solid fa-microchip"></i>
                <span>Panggilan API LLM (<?= count($llmLogs) ?>)</span>
            </button>
        </nav>
    </div>

    <div x-show="logTab === 'audit'" class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-xs text-left">
            <thead class="bg-canvas text-ink-soft uppercase font-bold text-[11px] border-b border-line">
                <tr>
                    <th class="p-4">Aktor</th>
                    <th class="p-4">Tindakan (Action)</th>
                    <th class="p-4">Target</th>
                    <th class="p-4">Catatan / Alasan</th>
                    <th class="p-4">IP Address</th>
                    <th class="p-4">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line font-mono text-[11px]">
                <?php foreach ($auditLogs as $al): ?>
                    <tr class="hover:bg-canvas transition">
                        <td class="p-4 font-bold text-ink font-sans">@<?= esc($al['actor_username'] ?? 'System') ?></td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-50 text-brand-700 font-bold text-[10px] border border-brand-200">
                                <?= esc($al['action']) ?>
                            </span>
                        </td>
                        <td class="p-4 text-ink-soft"><?= esc($al['target_type']) ?> #<?= $al['target_id'] ?? '-' ?></td>
                        <td class="p-4 text-ink font-sans"><?= esc($al['note'] ?? '-') ?></td>
                        <td class="p-4 text-ink-faint"><?= esc($al['ip_address'] ?? '127.0.0.1') ?></td>
                        <td class="p-4 text-ink-faint"><?= date('d M Y H:i:s', strtotime($al['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div x-show="logTab === 'llm'" x-cloak class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-xs text-left">
            <thead class="bg-canvas text-ink-soft uppercase font-bold text-[11px] border-b border-line">
                <tr>
                    <th class="p-4">Provider</th>
                    <th class="p-4">Model</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Tokens</th>
                    <th class="p-4">Durasi</th>
                    <th class="p-4">Detail Galat</th>
                    <th class="p-4">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line font-mono text-[11px]">
                <?php foreach ($llmLogs as $ll): ?>
                    <tr class="hover:bg-canvas transition">
                        <td class="p-4 font-bold uppercase text-ink"><?= esc($ll['provider']) ?></td>
                        <td class="p-4 text-ink-soft"><?= esc($ll['model']) ?></td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $ll['status'] === 'success' ? 'bg-success-50 text-success-500' : 'bg-danger-50 text-danger-500' ?>">
                                <?= strtoupper($ll['status']) ?>
                            </span>
                        </td>
                        <td class="p-4 text-ink-soft"><?= (int)$ll['prompt_tokens'] ?> / <?= (int)$ll['completion_tokens'] ?></td>
                        <td class="p-4 text-ink-soft"><?= (int)$ll['duration_ms'] ?> ms</td>
                        <td class="p-4 text-danger-500 font-sans text-xs max-w-xs truncate"><?= esc($ll['error_message'] ?? '-') ?></td>
                        <td class="p-4 text-ink-faint"><?= date('d M Y H:i:s', strtotime($ll['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
