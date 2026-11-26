<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-3xl mx-auto space-y-6" x-data="{ showFollowersModal: false, showFollowingModal: false }">

    <!-- Profile Header Card -->
    <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
            <div class="flex items-center gap-4">
                <?php if (! empty($profile['avatar'])): ?>
                    <img src="<?= str_starts_with($profile['avatar'], 'http') ? esc($profile['avatar']) : site_url('/uploads/avatars/' . $profile['avatar']) ?>" alt="Avatar" class="w-16 h-16 rounded-full object-cover border-2 border-brand-500 shadow-soft"
                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <span class="w-16 h-16 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white items-center justify-center font-display font-extrabold text-2xl shadow-soft hidden">
                        <?= strtoupper(substr($user->username, 0, 1)) ?>
                    </span>
                <?php else: ?>
                    <span class="w-16 h-16 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-display font-extrabold text-2xl shadow-soft">
                        <?= strtoupper(substr($user->username, 0, 1)) ?>
                    </span>
                <?php endif; ?>

                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-display font-extrabold text-ink"><?= esc($profile['display_name'] ?? $user->username) ?></h1>
                        <?php if (! empty($profile['is_private'])): ?>
                            <i class="fa-solid fa-lock text-ink-faint text-xs" title="Akun Privat"></i>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-brand-600 font-semibold">@<?= esc($user->username) ?></p>

                    <div class="flex items-center gap-4 mt-3 text-xs text-ink-soft">
                        <button type="button" @click="showFollowersModal = true" class="hover:text-brand-600 transition cursor-pointer text-left">
                            <strong class="text-ink"><?= $followersCount ?></strong> Pengikut
                        </button>
                        <button type="button" @click="showFollowingModal = true" class="hover:text-brand-600 transition cursor-pointer text-left">
                            <strong class="text-ink"><?= $followingCount ?></strong> Mengikuti
                        </button>
                    </div>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <?php if ($isSelf): ?>
                    <a href="<?= site_url('/profile/edit') ?>" class="w-full sm:w-auto px-5 py-2.5 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full text-center transition shadow-soft flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                        <span>Edit Profil</span>
                    </a>
                <?php else: ?>
                    <!-- Follow / Unfollow / Pending -->
                    <?php if ($followStatus === 'accepted'): ?>
                        <form action="<?= site_url('/u/id/' . $user->id . '/unfollow') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="px-5 py-2.5 bg-canvas hover:bg-danger-50 text-ink-soft hover:text-danger-500 border border-line font-bold text-xs rounded-full transition shadow-soft">
                                Mengikuti (Batal)
                            </button>
                        </form>
                    <?php elseif ($followStatus === 'pending'): ?>
                        <button type="button" disabled class="px-5 py-2.5 bg-amber-50 text-amber-700 font-bold text-xs rounded-full cursor-default border border-amber-200">
                            Permintaan Terkirim
                        </button>
                    <?php else: ?>
                        <form action="<?= site_url('/u/id/' . $user->id . '/follow') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition flex items-center gap-1.5">
                                <i class="fa-solid fa-user-plus text-[11px]"></i>
                                <span>Ikuti</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Block user -->
                    <form action="<?= site_url('/u/id/' . $user->id . '/block') ?>" method="post" onsubmit="return confirm('Blokir pengguna ini? Hubungan mengikuti akan terputus dua arah.')">
                        <?= csrf_field() ?>
                        <button type="submit" class="p-2 text-ink-faint hover:text-danger-500 transition" title="Blokir Pengguna">
                            <i class="fa-solid fa-ban"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($profile['bio'])): ?>
            <div class="mt-4 pt-4 border-t border-line text-xs text-ink-soft leading-relaxed">
                <?= nl2br(esc($profile['bio'])) ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Posts Section -->
    <?php if (! $canViewPosts): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-line shadow-soft space-y-3">
            <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h3 class="font-display font-bold text-base text-ink">Akun Ini Bersifat Privat</h3>
            <p class="text-xs text-ink-soft max-w-sm mx-auto">Kirimkan permintaan mengikuti untuk melihat cerita dan itinerary liburan milik pengguna ini.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-ink uppercase tracking-wider">Postingan Liburan</h3>
                <span class="text-xs text-ink-faint"><?= count($posts) ?> Cerita</span>
            </div>

            <?php if (empty($posts)): ?>
                <div class="bg-surface rounded-card p-10 text-center border border-dashed border-line text-ink-faint text-xs">
                    <i class="fa-regular fa-compass text-3xl mb-2 text-ink-faint/60"></i>
                    <p>Pengguna belum membagikan postingan apa pun.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($posts as $p): ?>
                        <a href="<?= site_url('/posts/' . $p['id']) ?>" class="block p-5 bg-surface rounded-card border border-line shadow-soft hover:border-brand-300 hover:shadow-lift transition group">
                            <p class="text-xs text-ink leading-relaxed mb-2 group-hover:text-brand-600 transition"><?= nl2br(esc($p['caption'])) ?></p>
                            <span class="text-[10px] text-ink-faint flex items-center gap-1">
                                <i class="fa-regular fa-clock text-[10px]"></i>
                                <?= date('d M Y H:i', strtotime($p['created_at'])) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Followers Modal -->
    <div x-show="showFollowersModal" x-cloak x-transition
         class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4"
         @click.outside="showFollowersModal = false">
        <div class="bg-surface rounded-card border border-line max-w-sm w-full p-5 shadow-lift space-y-4" @click.stop>
            <div class="flex items-center justify-between border-b border-line pb-2.5">
                <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                    <i class="fa-solid fa-users text-brand-500"></i>
                    <span>Pengikut (<?= count($followersList ?? []) ?>)</span>
                </h3>
                <button type="button" @click="showFollowersModal = false" class="text-ink-faint hover:text-ink text-base">&times;</button>
            </div>
            <div class="max-h-72 overflow-y-auto space-y-2 pr-1">
                <?php if (empty($followersList)): ?>
                    <p class="text-xs text-ink-faint text-center py-6">Belum ada pengikut.</p>
                <?php else: ?>
                    <?php foreach ($followersList as $f): ?>
                        <?php $fAv = avatar_url($f['avatar'] ?? null); ?>
                        <a href="<?= profile_url($f['username'], (int) $f['id']) ?>" class="flex items-center justify-between p-2 hover:bg-canvas rounded-xl transition group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <?php if ($fAv): ?>
                                    <img src="<?= esc($fAv) ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200" alt="">
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                        <?= strtoupper(substr($f['username'], 0, 1)) ?>
                                    </span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ink group-hover:text-brand-600 truncate"><?= esc($f['display_name'] ?: $f['username']) ?></p>
                                    <p class="text-[10px] text-ink-faint truncate">@<?= esc($f['username']) ?></p>
                                </div>
                            </div>
                            <span class="text-[11px] text-brand-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Following Modal -->
    <div x-show="showFollowingModal" x-cloak x-transition
         class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4"
         @click.outside="showFollowingModal = false">
        <div class="bg-surface rounded-card border border-line max-w-sm w-full p-5 shadow-lift space-y-4" @click.stop>
            <div class="flex items-center justify-between border-b border-line pb-2.5">
                <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                    <i class="fa-solid fa-user-check text-brand-500"></i>
                    <span>Mengikuti (<?= count($followingList ?? []) ?>)</span>
                </h3>
                <button type="button" @click="showFollowingModal = false" class="text-ink-faint hover:text-ink text-base">&times;</button>
            </div>
            <div class="max-h-72 overflow-y-auto space-y-2 pr-1">
                <?php if (empty($followingList)): ?>
                    <p class="text-xs text-ink-faint text-center py-6">Belum mengikuti siapa pun.</p>
                <?php else: ?>
                    <?php foreach ($followingList as $f): ?>
                        <?php $fAv = avatar_url($f['avatar'] ?? null); ?>
                        <a href="<?= profile_url($f['username'], (int) $f['id']) ?>" class="flex items-center justify-between p-2 hover:bg-canvas rounded-xl transition group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <?php if ($fAv): ?>
                                    <img src="<?= esc($fAv) ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200" alt="">
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                        <?= strtoupper(substr($f['username'], 0, 1)) ?>
                                    </span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ink group-hover:text-brand-600 truncate"><?= esc($f['display_name'] ?: $f['username']) ?></p>
                                    <p class="text-[10px] text-ink-faint truncate">@<?= esc($f['username']) ?></p>
                                </div>
                            </div>
                            <span class="text-[11px] text-brand-600 font-bold group-hover:translate-x-0.5 transition">&rarr;</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>
