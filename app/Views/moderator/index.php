<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <span>Panel Moderasi Komunitas</span>
            </h1>
            <p class="text-xs text-ink-soft">Tinjau laporan konten pengguna dan terapkan sanksi sesuai pedoman komunitas.</p>
        </div>
    </div>

    <!-- Reports Queue -->
    <?php if (empty($reports)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line text-ink-faint text-xs shadow-soft">
            <div class="w-12 h-12 rounded-full bg-success-50 text-success-500 flex items-center justify-center mx-auto text-xl mb-3">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h3 class="font-display font-bold text-ink text-sm">Tidak Ada Laporan Tertunda</h3>
            <p class="text-ink-faint mt-1">Seluruh laporan komunitas telah selesai ditinjau.</p>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($reports as $r): ?>
                <?php $snapshot = ! empty($r['content_snapshot']) ? json_decode($r['content_snapshot'], true) : null; ?>
                <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
                    <div class="flex justify-between items-start gap-4">
                        <div>
                            <span class="px-2.5 py-1 text-[10px] font-bold rounded-full 
                                <?= $r['status'] === 'escalated' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800' ?>">
                                Status: <?= strtoupper($r['status']) ?>
                            </span>
                            <h3 class="font-display font-bold text-ink text-sm mt-2">
                                Laporan #<?= $r['id'] ?>: Konten <?= strtoupper($r['content_type']) ?>
                            </h3>
                            <p class="text-xs text-ink-soft">
                                Dilaporkan oleh: <strong>@<?= esc($r['reporter_username']) ?></strong> &bull;
                                Pengguna terlapor: <strong>@<?= esc($r['reported_username'] ?? 'Tidak diketahui') ?></strong> &bull;
                                Waktu: <?= date('d M Y H:i', strtotime($r['created_at'])) ?>
                            </p>
                        </div>
                    </div>

                    <!-- Report Reason & Description -->
                    <div class="p-3.5 bg-amber-50/70 rounded-2xl border border-amber-200/80 text-xs text-amber-900 space-y-1">
                        <p><strong>Alasan:</strong> <?= esc($r['reason']) ?></p>
                        <?php if (! empty($r['description'])): ?>
                            <p><strong>Keterangan Tambahan:</strong> <?= esc($r['description']) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Snapshot Evidence Box -->
                    <?php if ($snapshot): ?>
                        <div class="p-4 bg-canvas rounded-2xl border border-line text-xs space-y-2">
                            <span class="font-bold text-ink-faint uppercase text-[10px] tracking-wider">Bukti Snapshot Konten:</span>
                            <?php if (isset($snapshot['caption'])): ?>
                                <p class="text-ink bg-surface p-3 rounded-xl border border-line font-mono text-[11px]"><?= esc($snapshot['caption']) ?></p>
                            <?php elseif (isset($snapshot['body'])): ?>
                                <p class="text-ink bg-surface p-3 rounded-xl border border-line font-mono text-[11px]"><?= esc($snapshot['body']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Action Decision Form -->
                    <form action="<?= site_url('/moderator/reports/' . $r['id'] . '/action') ?>" method="post" class="pt-3 border-t border-line space-y-3">
                        <?= csrf_field() ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block font-bold text-ink mb-1">Pilih Keputusan Tindakan:</label>
                                <select name="decision" required class="w-full p-2.5 rounded-xl bg-canvas border border-line font-bold text-ink focus:ring-2 focus:ring-brand-500">
                                    <option value="dismiss">Abaikan Laporan (Dismiss)</option>
                                    <option value="warning">Tingkat 1: Hapus Konten & Beri Peringatan</option>
                                    <option value="suspend">Tingkat 2: Suspend Pengguna (1-30 Hari)</option>
                                    <option value="escalate">Eskalasi ke Super Admin</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-ink mb-1">Durasi Suspend (Khusus Tingkat 2):</label>
                                <input type="number" name="days" value="7" min="1" max="30" class="w-full p-2.5 rounded-xl bg-canvas border border-line font-bold text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink mb-1">Catatan Keputusan (Wajib untuk Audit Log) <span class="text-danger-500">*</span></label>
                            <input type="text" name="decision_note" required placeholder="Jelaskan alasan atau pertimbangan keputusan ini..."
                                   class="w-full p-2.5 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink">
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                                Terapkan Keputusan &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
