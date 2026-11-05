<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-xl mx-auto py-12 text-center space-y-6">
    <div class="bg-surface rounded-card p-8 sm:p-10 border border-line shadow-lift space-y-6">
        
        <div class="w-20 h-20 bg-danger-50 text-danger-500 rounded-full flex items-center justify-center text-3xl mx-auto shadow-soft">
            <i class="fa-solid fa-hand"></i>
        </div>

        <div>
            <span class="px-3 py-1 bg-danger-50 text-danger-500 rounded-full font-extrabold text-xs uppercase tracking-wider">
                Akses Dibatasi: <?= strtoupper($sanction['type']) ?>
            </span>
            <h1 class="text-2xl font-display font-extrabold text-ink mt-3">Akun Anda Sedang Dibatasi</h1>
            <p class="text-xs text-ink-soft mt-1">Sistem mendeteksi adanya pelanggaran pedoman komunitas pada akun Anda.</p>
        </div>

        <div class="p-4 bg-canvas rounded-2xl border border-line text-xs text-left space-y-2">
            <p><strong>Alasan Sanksi:</strong> <?= esc($sanction['reason']) ?></p>
            <?php if (! empty($sanction['end_at'])): ?>
                <p><strong>Berakhir Pada:</strong> <?= date('d M Y H:i:s', strtotime($sanction['end_at'])) ?> WIB</p>
                <p class="text-ink-faint text-[11px]">Akses akan otomatis dipulihkan kembali saat masa sanksi berakhir.</p>
            <?php else: ?>
                <p><strong>Masa Berlaku:</strong> Permanen</p>
            <?php endif; ?>
        </div>

        <!-- Appeals Section -->
        <div class="pt-4 border-t border-line text-left space-y-3">
            <h3 class="text-xs font-display font-bold text-ink uppercase tracking-wider">Pengajuan Banding Sanksi</h3>

            <?php if ($existingAppeal): ?>
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200/80 text-xs space-y-1">
                    <p class="font-bold text-amber-900">Status Banding: <?= strtoupper($existingAppeal['status']) ?></p>
                    <p class="text-amber-800">Argumen Anda: &ldquo;<?= esc($existingAppeal['reason']) ?>&rdquo;</p>
                    <?php if (! empty($existingAppeal['decision_note'])): ?>
                        <p class="mt-2 text-ink font-semibold">Tanggapan Admin: <?= esc($existingAppeal['decision_note']) ?></p>
                    <?php else: ?>
                        <p class="text-amber-700 text-[11px] mt-1">Permohonan banding Anda sedang ditinjau oleh Super Admin.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form action="<?= site_url('/appeals') ?>" method="post" class="space-y-3">
                    <?= csrf_field() ?>
                    <p class="text-[11px] text-ink-soft">Jika Anda merasa pembatasan ini terjadi karena kekeliruan, Anda berhak mengajukan 1 kali banding ke Super Admin:</p>
                    <textarea name="reason" rows="3" required placeholder="Jelaskan alasan atau pembelaan Anda..."
                              class="w-full p-3 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink"></textarea>
                    <button type="submit" class="w-full py-2.5 bg-ink hover:bg-ink/90 text-white font-bold text-xs rounded-full shadow-soft transition">
                        Kirim Permohonan Banding
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="pt-2">
            <a href="<?= site_url('/logout') ?>" class="text-xs text-danger-500 hover:text-danger-600 font-bold transition">
                <i class="fa-solid fa-arrow-right-from-bracket mr-1"></i> Keluar (Logout)
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
