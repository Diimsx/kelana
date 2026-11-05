<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink">Pengaturan Sistem & LLM</h1>
            <p class="text-xs text-ink-soft">Konfigurasi parameter operasional model dan kuota harian pengguna.</p>
        </div>
        <a href="<?= site_url('/admin') ?>" class="px-4 py-2 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Dashboard Admin</span>
        </a>
    </div>

    <!-- Gemini Diagnostic Status Banner -->
    <div class="bg-surface rounded-card p-6 border border-line shadow-soft space-y-3">
        <h3 class="text-xs font-display font-bold text-ink uppercase tracking-wider">Status Integrasi Gemini API</h3>
        
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-canvas border border-line">
                <span class="text-ink-faint text-[11px]">Kunci API (.env):</span>
                <p class="font-bold mt-0.5 <?= $hasKey ? 'text-success-500' : 'text-amber-600' ?>">
                    <?= $hasKey ? '✔ Terkonfigurasi' : '✖ Belum Diatur (Otomatis Mock)' ?>
                </p>
            </div>
            <div class="p-3.5 rounded-2xl bg-canvas border border-line">
                <span class="text-ink-faint text-[11px]">Model Aktif:</span>
                <p class="font-bold text-ink mt-0.5 font-mono text-xs"><?= esc($model) ?></p>
            </div>
        </div>

        <p class="text-[11px] text-ink-faint leading-relaxed">
            Nilai kunci API disimpan secara aman di berkas lingkungan server (<code>.env</code>) dan tidak pernah ditampilkan ke antarmuka demi kepatuhan keamanan.
        </p>
    </div>

    <!-- Main Settings Form -->
    <form action="<?= site_url('/admin/settings') ?>" method="post" class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6">
        <?= csrf_field() ?>

        <!-- LLM Mode Toggle -->
        <div>
            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Mode Penyedia LLM</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="p-4 rounded-2xl border cursor-pointer transition flex items-start gap-3
                              <?= $llmMode === 'gemini' ? 'border-brand-500 bg-brand-50/60 ring-1 ring-brand-500' : 'border-line bg-canvas hover:border-brand-300' ?>">
                    <input type="radio" name="llm_mode" value="gemini" <?= $llmMode === 'gemini' ? 'checked' : '' ?> class="mt-0.5 text-brand-500 focus:ring-brand-500">
                    <div>
                        <span class="font-bold text-xs text-ink block">Gemini API (Google AI Studio)</span>
                        <p class="text-[11px] text-ink-soft mt-0.5 leading-relaxed">Memakai LLM asli dengan fallback otomatis ke mock jika jaringan padam atau kuota habis.</p>
                    </div>
                </label>

                <label class="p-4 rounded-2xl border cursor-pointer transition flex items-start gap-3
                              <?= $llmMode === 'mock' ? 'border-brand-500 bg-brand-50/60 ring-1 ring-brand-500' : 'border-line bg-canvas hover:border-brand-300' ?>">
                    <input type="radio" name="llm_mode" value="mock" <?= $llmMode === 'mock' ? 'checked' : '' ?> class="mt-0.5 text-brand-500 focus:ring-brand-500">
                    <div>
                        <span class="font-bold text-xs text-ink block">Mock Provider (100% Offline)</span>
                        <p class="text-[11px] text-ink-soft mt-0.5 leading-relaxed">Paksa mode offline simulasi untuk demo lokal tanpa ketergantungan koneksi internet.</p>
                    </div>
                </label>
            </div>
        </div>

        <!-- Daily Quota Limit -->
        <div>
            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1">
                Batas Kuota Harian Pengguna (0 s/d 50 Generate Berhasil / Hari)
            </label>
            <p class="text-[11px] text-ink-faint mb-3">Menjaga batas laju panggilan agar tidak melampaui batas paket gratis Google AI Studio.</p>
            <div class="flex items-center gap-4">
                <input type="number" name="daily_quota" value="<?= $dailyQuota ?>" min="0" max="50" required
                       class="w-32 px-4 py-2.5 rounded-xl bg-canvas border border-line font-bold text-ink text-sm focus:ring-2 focus:ring-brand-500">
                <span class="text-xs text-ink-soft">Panggilan generate berhasil per hari per akun</span>
            </div>
        </div>

        <div class="pt-4 border-t border-line flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                Simpan Perubahan Pengaturan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
