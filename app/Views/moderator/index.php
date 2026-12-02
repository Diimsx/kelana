<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-6" x-data="{ tab: 'queue' }">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <span>Panel Moderasi Komunitas</span>
            </h1>
            <p class="text-xs text-ink-soft">Tinjau laporan konten pengguna, kelola sanksi, dan pantau riwayat moderasi.</p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-line pb-3">
        <button type="button" @click="tab = 'queue'"
                class="px-4 py-2 rounded-full font-bold text-xs transition flex items-center gap-2 cursor-pointer"
                :class="tab === 'queue' ? 'bg-amber-500 text-white shadow-soft' : 'bg-surface hover:bg-canvas text-ink-soft border border-line'">
            <i class="fa-solid fa-inbox text-xs"></i>
            <span>Antrean Laporan</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                  :class="tab === 'queue' ? 'bg-white/20 text-white' : 'bg-canvas text-ink-soft'">
                <?= count($reports) ?>
            </span>
        </button>

        <button type="button" @click="tab = 'history'"
                class="px-4 py-2 rounded-full font-bold text-xs transition flex items-center gap-2 cursor-pointer"
                :class="tab === 'history' ? 'bg-amber-500 text-white shadow-soft' : 'bg-surface hover:bg-canvas text-ink-soft border border-line'">
            <i class="fa-solid fa-clock-rotate-left text-xs"></i>
            <span>Riwayat Tindakan & Batalkan Suspend</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                  :class="tab === 'history' ? 'bg-white/20 text-white' : 'bg-canvas text-ink-soft'">
                <?= count($sanctions ?? []) ?>
            </span>
        </button>
    </div>

    <!-- TAB 1: Reports Queue -->
    <div x-show="tab === 'queue'" class="space-y-6">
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
                                <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition cursor-pointer">
                                    Terapkan Keputusan &rarr;
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 2: History & Sanksi (Cancel Action / Unsuspend) -->
    <div x-show="tab === 'history'" class="space-y-8" x-cloak>
        
        <!-- Sub-section 1: Active Sanctions & Cancel Suspend -->
        <div class="space-y-4">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-display font-bold text-base text-ink flex items-center gap-2">
                        <i class="fa-solid fa-user-slash text-danger-500"></i>
                        <span>Daftar Sanksi & Pembatalan Suspend</span>
                    </h3>
                    <p class="text-xs text-ink-soft">Kelola sanksi aktif pengguna. Anda dapat membatalkan suspend jika diperlukan.</p>
                </div>
            </div>

            <?php if (empty($sanctions)): ?>
                <div class="bg-surface rounded-card p-8 text-center border border-dashed border-line text-ink-faint text-xs">
                    <p>Belum ada sanksi yang pernah diterbitkan.</p>
                </div>
            <?php else: ?>
                <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-canvas border-b border-line text-ink-faint uppercase font-bold text-[10px]">
                                <tr>
                                    <th class="p-3.5">Pengguna</th>
                                    <th class="p-3.5">Tipe Sanksi</th>
                                    <th class="p-3.5">Status & Masa Berlaku</th>
                                    <th class="p-3.5">Alasan / Catatan</th>
                                    <th class="p-3.5">Diberikan Oleh</th>
                                    <th class="p-3.5 text-right">Aksi Pembatalan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <?php foreach ($sanctions as $s): ?>
                                    <?php
                                        $now = time();
                                        $isActive = false;
                                        if ($s['type'] === 'ban') {
                                            $isActive = true;
                                        } elseif ($s['type'] === 'suspend' && ! empty($s['end_at'])) {
                                            $isActive = strtotime($s['end_at']) > $now;
                                        }
                                    ?>
                                    <tr class="hover:bg-canvas/50 transition">
                                        <td class="p-3.5 font-bold text-ink">
                                            @<?= esc($s['sanctioned_username'] ?? 'User #' . $s['user_id']) ?>
                                        </td>
                                        <td class="p-3.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                                <?= $s['type'] === 'ban' ? 'bg-danger-100 text-danger-800' : ($s['type'] === 'suspend' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') ?>">
                                                <?= strtoupper($s['type']) ?>
                                            </span>
                                        </td>
                                        <td class="p-3.5">
                                            <?php if ($isActive): ?>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="w-2 h-2 rounded-full bg-danger-500" aria-hidden="true"></span>
                                                    <span class="font-bold text-danger-500">Aktif</span>
                                                    <?php if (! empty($s['end_at'])): ?>
                                                        <span class="text-ink-faint">(s/d <?= date('d M Y H:i', strtotime($s['end_at'])) ?>)</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-ink-faint">Telah Berakhir</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-3.5 text-ink-soft max-w-xs truncate" title="<?= esc($s['reason']) ?>">
                                            <?= esc($s['reason']) ?>
                                        </td>
                                        <td class="p-3.5 text-ink-faint">
                                            @<?= esc($s['issuer_username'] ?? 'Sistem') ?>
                                            <div class="text-[10px]"><?= date('d M Y H:i', strtotime($s['created_at'])) ?></div>
                                        </td>
                                        <td class="p-3.5 text-right">
                                            <?php if ($isActive): ?>
                                                <form action="<?= site_url('/moderator/sanctions/' . $s['id'] . '/cancel') ?>" method="post"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin membatalkan sanksi ini untuk @<?= esc($s['sanctioned_username']) ?>? Akses akun pengguna akan segera dipulihkan.');" class="inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="px-3 py-1.5 bg-danger-50 hover:bg-danger-500 text-danger-600 hover:text-white border border-danger-200 text-xs font-bold rounded-full transition shadow-xs flex items-center gap-1 ml-auto cursor-pointer">
                                                        <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                                        <span>Batalkan Suspend</span>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-ink-faint text-[11px] italic">Tidak aktif</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sub-section 2: Handled Reports History -->
        <div class="space-y-4 pt-4 border-t border-line">
            <div>
                <h3 class="font-display font-bold text-base text-ink flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-brand-500"></i>
                    <span>Riwayat Laporan Selesai Ditinjau</span>
                </h3>
                <p class="text-xs text-ink-soft">Daftar laporan komunitas yang telah diputuskan oleh moderator.</p>
            </div>

            <?php if (empty($historyReports)): ?>
                <div class="bg-surface rounded-card p-8 text-center border border-dashed border-line text-ink-faint text-xs">
                    <p>Belum ada riwayat laporan yang diproses.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($historyReports as $hr): ?>
                        <div class="bg-surface rounded-card border border-line p-4 shadow-soft flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 text-xs">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        <?= $hr['status'] === 'handled' ? 'bg-success-100 text-success-800' : 'bg-canvas text-ink-soft border border-line' ?>">
                                        <?= strtoupper($hr['status']) ?>
                                    </span>
                                    <span class="font-bold text-ink">Laporan #<?= $hr['id'] ?> (<?= strtoupper($hr['content_type']) ?>)</span>
                                </div>
                                <p class="text-ink-soft">
                                    Pengguna Terlapor: <strong>@<?= esc($hr['reported_username'] ?? 'Tidak diketahui') ?></strong> &bull;
                                    Pelapor: <strong>@<?= esc($hr['reporter_username']) ?></strong> &bull;
                                    Alasan: <?= esc($hr['reason']) ?>
                                </p>
                                <?php if (! empty($hr['decision_note'])): ?>
                                    <p class="text-brand-800 bg-brand-50/70 p-2 rounded-xl text-[11px] border border-brand-200/50">
                                        <strong>Keputusan Moderator:</strong> <?= esc($hr['decision_note']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="text-right text-[11px] text-ink-faint shrink-0">
                                <div>Ditangani oleh: <strong>@<?= esc($hr['handler_username'] ?? 'Moderator') ?></strong></div>
                                <div><?= date('d M Y H:i', strtotime($hr['updated_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
<?= $this->endSection() ?>
