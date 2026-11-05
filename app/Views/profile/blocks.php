<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink">Daftar Pengguna Diblokir</h1>
            <p class="text-xs text-ink-soft">Pengguna yang diblokir tidak dapat melihat profil atau berinteraksi dengan Anda.</p>
        </div>
        <a href="<?= site_url('/profile/edit') ?>" class="px-4 py-2 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Kembali</span>
        </a>
    </div>

    <?php if (empty($blocks)): ?>
        <div class="bg-surface rounded-card p-10 text-center border border-dashed border-line text-ink-faint text-xs shadow-soft">
            <i class="fa-solid fa-shield-cat text-3xl mb-2 text-ink-faint/60"></i>
            <p>Daftar blokir Anda kosong.</p>
        </div>
    <?php else: ?>
        <div class="bg-surface rounded-card border border-line divide-y divide-line overflow-hidden shadow-soft">
            <?php foreach ($blocks as $b): ?>
                <div class="p-4 flex items-center justify-between hover:bg-canvas transition">
                    <div>
                        <h4 class="font-bold text-xs text-ink"><?= esc($b['display_name'] ?? $b['username']) ?></h4>
                        <p class="text-[10px] text-ink-faint">@<?= esc($b['username']) ?></p>
                    </div>

                    <form action="<?= site_url('/profile/unblock/' . $b['blocked_id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-4 py-1.5 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 font-bold text-xs rounded-full border border-line transition shadow-soft">
                            Buka Blokir
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
