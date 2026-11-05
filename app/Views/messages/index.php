<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto space-y-6">

    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-display font-extrabold text-ink flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm shadow-sm">
                <i class="fa-regular fa-envelope"></i>
            </span>
            <span>Direct Messages</span>
        </h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Left Sidebar: Mutual Contacts -->
        <div class="md:col-span-1">
            <div class="bg-surface rounded-card border border-line shadow-soft p-4">
                <h3 class="font-display font-bold text-xs text-ink uppercase tracking-wide mb-3 flex items-center gap-1.5">
                    <i class="fa-solid fa-user-group text-brand-500"></i>
                    <span>Teman Mutual</span>
                </h3>

                <?php if (empty($mutualFriends)): ?>
                    <p class="text-xs text-ink-faint italic leading-relaxed">Belum ada teman mutual. Ikuti pengguna lain dan tunggu mereka mengikuti balik.</p>
                <?php else: ?>
                    <div class="space-y-1.5 max-h-80 overflow-y-auto scrollbar-thin">
                        <?php foreach ($mutualFriends as $friend): ?>
                            <a href="<?= site_url('/messages/' . $friend['id']) ?>"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-canvas transition group">
                                <span class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-sm">
                                    <?= strtoupper(substr($friend['username'], 0, 1)) ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink group-hover:text-brand-600 truncate transition">
                                        <?= esc($friend['display_name'] ?? $friend['username']) ?>
                                    </p>
                                    <p class="text-[10px] text-ink-faint">@<?= esc($friend['username']) ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Conversation List -->
        <div class="md:col-span-2">
            <div class="bg-surface rounded-card border border-line shadow-soft overflow-hidden">
                <div class="p-4 border-b border-line">
                    <h3 class="font-display font-bold text-sm text-ink">Percakapan Terkini</h3>
                </div>

                <?php if (empty($conversations)): ?>
                    <div class="p-8 text-center">
                        <i class="fa-regular fa-comments text-4xl text-ink-faint/60 mb-3"></i>
                        <p class="text-xs text-ink-faint">Belum ada percakapan. Pilih teman mutual untuk memulai chat.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-line">
                        <?php foreach ($conversations as $conv): ?>
                            <a href="<?= site_url('/messages/' . $conv['contact_id']) ?>"
                               class="flex items-center gap-3 px-4 py-3.5 hover:bg-canvas transition group">
                                <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm flex-shrink-0 shadow-soft">
                                    <?= strtoupper(substr($conv['username'], 0, 1)) ?>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-ink group-hover:text-brand-600 transition truncate">
                                            <?= esc($conv['display_name'] ?? $conv['username']) ?>
                                        </p>
                                        <span class="text-[10px] text-ink-faint flex-shrink-0 ml-2">
                                            <?= ! empty($conv['last_time']) ? date('d M H:i', strtotime($conv['last_time'])) : '' ?>
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-ink-soft truncate mt-0.5"><?= esc(mb_substr($conv['last_message'], 0, 60)) ?></p>
                                </div>

                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="w-5 h-5 bg-brand-500 text-white rounded-full text-[10px] flex items-center justify-center font-bold flex-shrink-0 shadow-sm">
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
