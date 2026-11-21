<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-4xl mx-auto space-y-6" x-data="{
    searchClient: '<?= esc($search ?? '', 'js') ?>',
    filterUser(name, username) {
        if (!this.searchClient) return true;
        const q = this.searchClient.toLowerCase();
        return (name && name.toLowerCase().includes(q)) || (username && username.toLowerCase().includes(q));
    }
}">

    <!-- Page Header & Search Bar -->
    <div class="bg-surface rounded-card border border-line shadow-soft p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-display font-extrabold text-ink flex items-center gap-2">
                    <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-base shadow-sm">
                        <i class="fa-regular fa-envelope"></i>
                    </span>
                    <span>Direct Messages</span>
                </h1>
                <p class="text-xs text-ink-faint mt-0.5">Kirim pesan dan media ke teman traveler yang Anda ikuti</p>
            </div>
        </div>

        <!-- Search Form -->
        <form action="<?= site_url('/messages') ?>" method="get" class="relative">
            <input type="text"
                   name="q"
                   x-model="searchClient"
                   value="<?= esc($search ?? '') ?>"
                   placeholder="Cari nama akun atau username traveler..."
                   class="w-full pl-10 pr-10 py-2.5 bg-canvas border border-line rounded-xl text-xs text-ink placeholder:text-ink-faint focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-faint text-xs"></i>
            <template x-if="searchClient">
                <a href="<?= site_url('/messages') ?>" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-faint hover:text-ink text-xs p-1">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            </template>
        </form>
    </div>

    <!-- Server Search Results (When query is active) -->
    <?php if (! empty($search)): ?>
    <div class="bg-surface rounded-card border border-brand-200/80 shadow-soft p-5 space-y-3">
        <div class="flex items-center justify-between border-b border-line pb-2">
            <h3 class="font-display font-bold text-xs text-brand-800 uppercase tracking-wide flex items-center gap-1.5">
                <i class="fa-solid fa-user-tag text-brand-500"></i>
                <span>Hasil Pencarian Akun untuk &ldquo;<?= esc($search) ?>&rdquo;</span>
            </h3>
            <a href="<?= site_url('/messages') ?>" class="text-[11px] text-brand-600 font-bold hover:underline">Reset</a>
        </div>

        <?php if (empty($searchResults)): ?>
            <p class="text-xs text-ink-faint italic py-2">Tidak ditemukan traveler dengan nama atau username tersebut.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <?php foreach ($searchResults as $sUser): ?>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-canvas border border-line hover:border-brand-300 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <?php $suAvatar = avatar_url($sUser['avatar'] ?? null); ?>
                            <?php if (! empty($suAvatar)): ?>
                                <img src="<?= esc($suAvatar) ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0 border border-brand-200" alt=""
                                     onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0" style="display: none;">
                                    <?= strtoupper(substr($sUser['username'], 0, 1)) ?>
                                </span>
                            <?php else: ?>
                                <span class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                    <?= strtoupper(substr($sUser['username'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-ink truncate"><?= esc($sUser['display_name'] ?? $sUser['username']) ?></p>
                                <p class="text-[10px] text-ink-faint">@<?= esc($sUser['username']) ?></p>
                            </div>
                        </div>

                        <a href="<?= site_url('/messages/' . $sUser['id']) ?>"
                           class="px-3 py-1.5 bg-brand-500 hover:bg-brand-600 text-white rounded-full text-xs font-bold transition flex items-center gap-1.5 flex-shrink-0 shadow-xs">
                            <i class="fa-regular fa-paper-plane text-[10px]"></i>
                            <span>Chat</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Two Columns Layout: Followed Friends & Active Conversations -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Followed Friends (Orang yang Diikuti) -->
        <div class="md:col-span-5 space-y-4">
            <div class="bg-surface rounded-card border border-line shadow-soft p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-line pb-2.5">
                    <h3 class="font-display font-bold text-xs text-ink uppercase tracking-wide flex items-center gap-1.5">
                        <i class="fa-solid fa-users text-brand-500"></i>
                        <span>Teman yang Diikuti</span>
                    </h3>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-brand-50 text-brand-700">
                        <?= count($followingUsers ?? []) ?>
                    </span>
                </div>

                <?php if (empty($followingUsers)): ?>
                    <div class="p-4 text-center space-y-2">
                        <i class="fa-solid fa-user-plus text-2xl text-ink-faint/60"></i>
                        <p class="text-xs text-ink-faint leading-relaxed">
                            Belum ada teman yang diikuti. Temukan traveler di <a href="<?= site_url('/feed') ?>" class="text-brand-600 font-bold hover:underline">Feed</a> lalu klik "Ikuti" untuk mulai chat!
                        </p>
                    </div>
                <?php else: ?>
                    <div class="space-y-1.5 max-h-[28rem] overflow-y-auto scrollbar-thin">
                        <?php foreach ($followingUsers as $friend): ?>
                            <a href="<?= site_url('/messages/' . $friend['id']) ?>"
                               x-show="filterUser('<?= esc($friend['display_name'] ?? '', 'js') ?>', '<?= esc($friend['username'], 'js') ?>')"
                               class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl hover:bg-canvas transition group border border-transparent hover:border-brand-200/60">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <?php $fAvatar = avatar_url($friend['avatar'] ?? null); ?>
                                    <?php if (! empty($fAvatar)): ?>
                                        <img src="<?= esc($fAvatar) ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0 border border-brand-200" alt=""
                                             onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <span class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-sm" style="display: none;">
                                            <?= strtoupper(substr($friend['username'], 0, 1)) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-sm">
                                            <?= strtoupper(substr($friend['username'], 0, 1)) ?>
                                        </span>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-ink group-hover:text-brand-600 truncate transition">
                                            <?= esc($friend['display_name'] ?? $friend['username']) ?>
                                        </p>
                                        <p class="text-[10px] text-ink-faint truncate">@<?= esc($friend['username']) ?></p>
                                    </div>
                                </div>

                                <?php if (! empty($friend['is_mutual'])): ?>
                                    <span class="text-[9px] font-bold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full flex-shrink-0" title="Saling Mengikuti">
                                        Mutual
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Conversation List (Percakapan Terkini) -->
        <div class="md:col-span-7 space-y-4">
            <div class="bg-surface rounded-card border border-line shadow-soft overflow-hidden">
                <div class="p-4 border-b border-line flex items-center justify-between">
                    <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                        <i class="fa-regular fa-comments text-brand-500"></i>
                        <span>Percakapan Terkini</span>
                    </h3>
                    <span class="text-xs text-ink-faint"><?= count($conversations ?? []) ?> percakapan</span>
                </div>

                <?php if (empty($conversations)): ?>
                    <div class="p-10 text-center space-y-3">
                        <div class="w-14 h-14 rounded-full bg-canvas mx-auto flex items-center justify-center text-ink-faint/60 text-2xl">
                            <i class="fa-regular fa-comments"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-ink">Belum Ada Percakapan</p>
                            <p class="text-[11px] text-ink-faint mt-1 max-w-xs mx-auto">
                                Pilih teman dari daftar yang diikuti di sebelah kiri untuk memulai obrolan baru.
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-line">
                        <?php foreach ($conversations as $conv): ?>
                            <a href="<?= site_url('/messages/' . $conv['contact_id']) ?>"
                               x-show="filterUser('<?= esc($conv['display_name'] ?? '', 'js') ?>', '<?= esc($conv['username'], 'js') ?>')"
                               class="flex items-center gap-3.5 px-4 py-3.5 hover:bg-canvas transition group">
                                
                                <?php $cAvatar = avatar_url($conv['avatar'] ?? null); ?>
                                <?php if (! empty($cAvatar)): ?>
                                    <img src="<?= esc($cAvatar) ?>" class="w-11 h-11 rounded-full object-cover border border-brand-200 flex-shrink-0 shadow-xs" alt=""
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="w-11 h-11 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-soft" style="display: none;">
                                        <?= strtoupper(substr($conv['username'], 0, 1)) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="w-11 h-11 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-soft">
                                        <?= strtoupper(substr($conv['username'], 0, 1)) ?>
                                    </span>
                                <?php endif; ?>

                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-ink group-hover:text-brand-600 transition truncate">
                                            <?= esc($conv['display_name'] ?? $conv['username']) ?>
                                        </p>
                                        <span class="text-[10px] text-ink-faint flex-shrink-0 ml-2">
                                            <?= ! empty($conv['last_time']) ? date('d M H:i', strtotime($conv['last_time'])) : '' ?>
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-ink-soft truncate mt-0.5">
                                        <?= esc(mb_substr($conv['last_message'] ?: 'Belum ada pesan', 0, 70)) ?>
                                    </p>
                                </div>

                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="w-5 h-5 bg-brand-500 text-white rounded-full text-[10px] flex items-center justify-center font-bold flex-shrink-0 shadow-sm animate-pulse">
                                        <?= $conv['unread_count'] > 9 ? '9+' : $conv['unread_count'] ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>
<?= $this->endSection() ?>
