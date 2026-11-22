<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-display font-extrabold text-ink">Notifikasi</h1>
        <p class="text-xs text-ink-soft">Pemberitahuan aktivitas interaksi akun dan permintaan mengikuti.</p>
    </div>

    <!-- Pending Follow Requests (if any) -->
    <?php if (! empty($pendingRequests)): ?>
        <div class="bg-amber-50 rounded-card p-5 border border-amber-200/80 space-y-3 shadow-soft">
            <h3 class="text-xs font-bold text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-user-clock text-amber-600"></i>
                <span>Permintaan Mengikuti (<?= count($pendingRequests) ?>)</span>
            </h3>

            <div class="space-y-2">
                <?php foreach ($pendingRequests as $pr): ?>
                    <div class="p-3 bg-surface rounded-2xl border border-amber-200 flex items-center justify-between text-xs shadow-soft">
                        <div>
                            <span class="font-bold text-ink"><?= esc($pr['display_name'] ?? $pr['username']) ?></span>
                            <span class="text-ink-faint">(@<?= esc($pr['username']) ?>)</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <form action="<?= site_url('/notifications/accept/' . $pr['id']) ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-3 py-1.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm transition">
                                    Setuju
                                </button>
                            </form>
                            <form action="<?= site_url('/notifications/reject/' . $pr['id']) ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-3 py-1.5 bg-canvas hover:bg-line text-ink-soft font-bold text-xs rounded-full border border-line transition">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- All Notifications Stream -->
    <?php if (empty($notifications)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line text-ink-faint text-xs">
            <i class="fa-regular fa-bell-slash text-3xl mb-2 text-ink-faint/60"></i>
            <p>Belum ada notifikasi baru untuk Anda.</p>
        </div>
    <?php else: ?>
        <div class="bg-surface rounded-card border border-line divide-y divide-line overflow-hidden shadow-soft">
            <?php foreach ($notifications as $n): ?>
                <?php
                    $cData = !empty($n['data']) ? json_decode($n['data'], true) : [];
                    $clickUrl = null;
                    if (!empty($cData['post_id'])) {
                        $clickUrl = site_url('/posts/' . $cData['post_id']);
                    } elseif (!empty($cData['trip_id'])) {
                        $clickUrl = site_url('/trips/' . $cData['trip_id']);
                    } elseif (!empty($cData['username'])) {
                        $clickUrl = site_url('/u/' . $cData['username']);
                    } elseif (in_array($n['type'], ['follow', 'follow_accepted', 'follow_request']) || str_contains($n['message'], 'mengikuti')) {
                        $words = explode(' ', trim($n['message']));
                        if (!empty($words[0])) {
                            $clickUrl = site_url('/u/' . ltrim($words[0], '@'));
                        }
                    }
                ?>
                <div class="p-4 flex items-start gap-3 hover:bg-canvas transition group">
                    <span class="w-8 h-8 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center text-xs mt-0.5 shadow-sm shrink-0">
                        <?php if ($n['type'] === 'like'): ?>
                            <i class="fa-solid fa-heart text-danger-500"></i>
                        <?php elseif ($n['type'] === 'comment'): ?>
                            <i class="fa-solid fa-comment text-brand-500"></i>
                        <?php elseif (str_starts_with($n['type'], 'collab_')): ?>
                            <i class="fa-solid fa-users text-brand-500"></i>
                        <?php else: ?>
                            <i class="fa-solid fa-user-plus text-brand-600"></i>
                        <?php endif; ?>
                    </span>
                    <div class="flex-1 min-w-0">
                        <?php if ($clickUrl): ?>
                            <a href="<?= esc($clickUrl) ?>" class="text-xs text-ink leading-snug group-hover:text-brand-600 transition font-medium block">
                                <?= esc($n['message']) ?>
                            </a>
                        <?php else: ?>
                            <p class="text-xs text-ink leading-snug"><?= esc($n['message']) ?></p>
                        <?php endif; ?>

                        <?php if ($n['type'] === 'collab_invite' && !empty($cData['collaborator_id'])): ?>
                            <div class="flex items-center gap-2 mt-2">
                                <form action="<?= site_url('/collaborators/' . $cData['collaborator_id'] . '/accept') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-3 py-1 bg-brand-500 hover:bg-brand-600 text-white font-bold text-[11px] rounded-full shadow-2xs transition">
                                        <i class="fa-solid fa-check mr-1"></i> Terima
                                    </button>
                                </form>
                                <form action="<?= site_url('/collaborators/' . $cData['collaborator_id'] . '/reject') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-3 py-1 bg-canvas hover:bg-line text-ink-soft font-bold text-[11px] rounded-full border border-line transition">
                                        <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <span class="text-[10px] text-ink-faint mt-1 block flex items-center gap-1">
                            <i class="fa-regular fa-clock text-[9px]"></i>
                            <?= date('d M Y H:i', strtotime($n['created_at'])) ?>
                        </span>
                    </div>

                    <?php if ($clickUrl): ?>
                        <a href="<?= esc($clickUrl) ?>" class="text-ink-faint group-hover:text-brand-500 transition text-xs shrink-0 pt-0.5">
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
