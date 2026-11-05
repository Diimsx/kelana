<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $destPhoto = ($snapshot && !empty($snapshot['trip']['destination']))
        ? \Config\Destinations::getPhoto($snapshot['trip']['destination'])
        : null;
?>

<div class="max-w-2xl mx-auto space-y-6">
    <a href="<?= site_url('/feed') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1.5 transition">
        <i class="fa-solid fa-arrow-left text-[11px]"></i>
        <span>Kembali ke Feed Komunitas</span>
    </a>

    <!-- Post Card -->
    <div class="bg-surface rounded-card border border-line shadow-soft overflow-hidden">
        <div class="p-6 flex justify-between items-center border-b border-line/60">
            <a href="<?= site_url('/u/' . $post['username']) ?>" class="flex items-center gap-3 group">
                <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft">
                    <?= strtoupper(substr($post['username'], 0, 1)) ?>
                </span>
                <div>
                    <h4 class="font-bold text-xs text-ink group-hover:text-brand-600 transition"><?= esc($post['display_name'] ?? $post['username']) ?></h4>
                    <p class="text-[10px] text-ink-faint">@<?= esc($post['username']) ?> &bull; <?= date('d M Y H:i', strtotime($post['created_at'])) ?></p>
                </div>
            </a>
        </div>

        <?php if (! empty($post['caption'])): ?>
            <div class="px-6 py-4 text-xs text-ink-soft leading-relaxed">
                <?= nl2br(esc($post['caption'])) ?>
            </div>
        <?php endif; ?>

        <?php if (! empty($post['photo'])): ?>
            <div class="bg-canvas max-h-96 overflow-hidden flex items-center justify-center border-y border-line">
                <img src="<?= site_url('/uploads/posts/' . $post['photo']) ?>" alt="Foto Post" class="w-full object-cover">
            </div>
        <?php endif; ?>

        <?php if ($snapshot && ! empty($snapshot['trip'])): ?>
            <div class="relative mx-6 mb-6 rounded-2xl overflow-hidden border border-brand-200/80 shadow-soft">
                <?php if ($destPhoto): ?>
                    <div class="relative h-28 overflow-hidden">
                        <img src="<?= esc($destPhoto) ?>" alt="<?= esc($snapshot['trip']['destination']) ?>" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/40 to-transparent"></div>
                        <div class="absolute bottom-3 left-4 right-4 flex justify-between items-end text-white">
                            <div>
                                <span class="px-2 py-0.5 rounded-full bg-brand-500 text-white font-extrabold text-[9px] uppercase tracking-wider">
                                    Snapshot Itinerary
                                </span>
                                <h4 class="font-display font-extrabold text-lg text-white mt-0.5"><?= esc($snapshot['trip']['destination']) ?></h4>
                            </div>
                            <form action="<?= site_url('/posts/' . $post['id'] . '/copy') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-3.5 py-1.5 bg-white text-brand-600 hover:bg-brand-50 font-bold text-xs rounded-full shadow-soft transition flex items-center gap-1.5">
                                    <i class="fa-regular fa-copy"></i>
                                    <span>Salin (0 Kuota)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="p-5 bg-gradient-to-b from-brand-50/50 to-canvas space-y-3">
                    <?php if (! $destPhoto): ?>
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="px-2 py-0.5 rounded-full bg-brand-100 text-brand-800 font-extrabold text-[9px] uppercase tracking-wider">
                                    Snapshot Itinerary
                                </span>
                                <h4 class="font-display font-extrabold text-base text-ink mt-1"><?= esc($snapshot['trip']['destination']) ?></h4>
                            </div>
                            <form action="<?= site_url('/posts/' . $post['id'] . '/copy') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-3.5 py-1.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition flex items-center gap-1.5">
                                    <i class="fa-regular fa-copy"></i>
                                    <span>Salin (0 Kuota)</span>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-ink-soft">
                        <?php if (empty($post['hide_dates'])): ?>
                            <span class="flex items-center gap-1"><i class="fa-regular fa-calendar text-brand-500 text-[11px]"></i> <?= esc($snapshot['trip']['start_date']) ?> s/d <?= esc($snapshot['trip']['end_date']) ?></span>
                        <?php endif; ?>
                        <?php if (empty($post['hide_budget'])): ?>
                            <span class="font-bold text-brand-600 flex items-center gap-1"><i class="fa-solid fa-coins text-amber-500 text-[11px]"></i> <?= esc($snapshot['trip']['currency']) ?> <?= number_format((float)$snapshot['trip']['budget'], 0, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>

                    <p class="text-xs text-ink-soft italic bg-surface/70 p-3 rounded-xl border border-line">
                        &ldquo;<?= esc($snapshot['version']['summary'] ?? 'Rencana perjalanan terkurasi.') ?>&rdquo;
                    </p>

                    <!-- Itinerary Items brief list -->
                    <?php if (! empty($snapshot['itinerary'])): ?>
                        <div class="border-t border-line/60 pt-3 space-y-1.5 text-xs">
                            <span class="font-bold text-[10px] uppercase text-brand-600 tracking-wider">Highlight Agenda:</span>
                            <?php foreach (array_slice($snapshot['itinerary'], 0, 5) as $act): ?>
                                <div class="flex items-center justify-between text-ink-soft py-0.5">
                                    <span><strong>H<?= $act['day'] ?> <?= esc($act['time']) ?></strong> &bull; <?= esc($act['title']) ?></span>
                                    <span class="font-bold text-ink"><?= esc($snapshot['trip']['currency']) ?> <?= number_format((float)$act['estimated_cost'], 0, ',', '.') ?></span>
                                </div>
                            <?php endforeach; ?>
                            <?php if (count($snapshot['itinerary']) > 5): ?>
                                <p class="text-[10px] text-brand-600 font-bold pt-1">+<?= count($snapshot['itinerary']) - 5 ?> agenda lainnya</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Comments Section -->
        <div class="p-6 border-t border-line bg-canvas/60 space-y-4">
            <h4 class="font-display font-bold text-xs text-ink uppercase tracking-wider">
                Komentar (<?= count($comments) ?>)
            </h4>

            <!-- Add comment form -->
            <form action="<?= site_url('/posts/' . $post['id'] . '/comment') ?>" method="post" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="text" name="body" required placeholder="Tulis komentar inspiratif..."
                       class="flex-1 px-4 py-2.5 text-xs rounded-xl bg-surface border border-line focus:ring-2 focus:ring-brand-500 text-ink">
                <button type="submit" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl transition shadow-soft">
                    Kirim
                </button>
            </form>

            <!-- Comments List -->
            <div class="space-y-3 pt-2">
                <?php if (empty($comments)): ?>
                    <p class="text-xs text-ink-faint text-center py-4 italic">Belum ada komentar. Jadilah yang pertama berkomentar!</p>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <div class="p-3.5 bg-surface rounded-2xl border border-line flex justify-between items-start text-xs shadow-soft">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="font-bold text-ink"><?= esc($c['display_name'] ?? $c['username'] ?? 'Pengguna terhapus') ?></span>
                                    <span class="text-[10px] text-ink-faint"><?= date('d M H:i', strtotime($c['created_at'])) ?></span>
                                </div>
                                <p class="text-ink-soft"><?= esc($c['body']) ?></p>
                            </div>

                            <?php if ($c['user_id'] == auth()->id() || $post['user_id'] == auth()->id() || auth()->user()->inGroup('moderator', 'superadmin')): ?>
                                <form action="<?= site_url('/comments/' . $c['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus komentar ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="text-ink-faint hover:text-danger-500 p-1 transition" title="Hapus">
                                        <i class="fa-regular fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
