<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-7xl mx-auto" x-data="{
    likePost(postId, btn) {
        fetch('<?= site_url('/posts/') ?>' + postId + '/like', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=X-CSRF-TOKEN]').content
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                let icon = btn.querySelector('i');
                let countSpan = btn.querySelector('.like-count');
                countSpan.innerText = data.likes_count;
                if (data.liked) {
                    icon.classList.remove('fa-regular', 'text-ink-soft');
                    icon.classList.add('fa-solid', 'text-rose-500', 'scale-125');
                    setTimeout(() => icon.classList.remove('scale-125'), 300);
                } else {
                    icon.classList.remove('fa-solid', 'text-rose-500');
                    icon.classList.add('fa-regular', 'text-ink-soft');
                }
            }
        });
    },
    storyModal: false,
    currentStories: [],
    currentStoryIdx: 0,
    currentUser: '',
    storyTimer: null,
    
    openStory(group) {
        this.currentStories = group.stories;
        this.currentUser = group.display_name;
        this.currentStoryIdx = 0;
        this.storyModal = true;
        this.startStoryProgress();
    },
    startStoryProgress() {
        clearInterval(this.storyTimer);
        this.storyTimer = setTimeout(() => {
            this.nextStory();
        }, 4500);
    },
    nextStory() {
        if (this.currentStoryIdx < this.currentStories.length - 1) {
            this.currentStoryIdx++;
            this.startStoryProgress();
        } else {
            this.closeStory();
        }
    },
    prevStory() {
        if (this.currentStoryIdx > 0) {
            this.currentStoryIdx--;
            this.startStoryProgress();
        }
    },
    closeStory() {
        clearInterval(this.storyTimer);
        this.storyModal = false;
    }
}">

    <!-- Feed Content & Sidebar Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left Column: Stories Bar & Posts Stream -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Stories Bar -->
            <div class="bg-surface rounded-card border border-line shadow-soft p-4">
                <div class="flex items-center gap-4 overflow-x-auto pb-1 scrollbar-thin">
                    
                    <!-- Add Story Button -->
                    <div class="flex flex-col items-center gap-1.5 flex-shrink-0 cursor-pointer group" x-data="{ showForm: false }">
                        <button @click="showForm = !showForm"
                                class="w-16 h-16 rounded-full bg-canvas border-2 border-dashed border-brand-300 hover:border-brand-500 flex items-center justify-center transition shadow-sm">
                            <i class="fa-solid fa-plus text-brand-500 text-lg group-hover:scale-110 transition"></i>
                        </button>
                        <span class="text-[10px] text-ink font-bold">Story Anda</span>

                        <!-- Modal Form for Upload Story -->
                        <div x-show="showForm" x-transition x-cloak 
                             class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4"
                             @click.outside="showForm = false">
                            <div class="bg-surface rounded-card border border-line p-6 max-w-sm w-full shadow-lift space-y-4" @click.stop>
                                <div class="flex justify-between items-center border-b border-line pb-2">
                                    <h4 class="font-display font-bold text-sm text-ink">Unggah Story (Aktif 24 Jam)</h4>
                                    <button type="button" @click="showForm = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
                                </div>
                                <form action="<?= site_url('/stories') ?>" method="post" enctype="multipart/form-data" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <div>
                                        <label class="block text-xs font-bold text-ink mb-1">Pilih Foto (JPG/PNG/WEBP maks 2MB)</label>
                                        <input type="file" name="photo" accept="image/*" required 
                                               class="w-full text-xs text-ink file:mr-2 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                                    </div>
                                    <div>
                                        <input type="text" name="caption" placeholder="Tuliskan catatan singkat..." maxlength="200"
                                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink">
                                    </div>
                                    <button type="submit" class="w-full py-2.5 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold rounded-full shadow-sm">
                                        Bagikan Sekarang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Story Circles -->
                    <?php if (! empty($storyGroups)): ?>
                        <?php foreach ($storyGroups as $group): ?>
                            <div class="flex flex-col items-center gap-1.5 flex-shrink-0 cursor-pointer group"
                                 @click='openStory(<?= json_encode($group) ?>)'>
                                <div class="w-16 h-16 rounded-full p-0.5 bg-gradient-to-tr from-brand-500 via-amber-400 to-brand-600 shadow-sm group-hover:scale-105 transition">
                                    <div class="w-full h-full rounded-full bg-surface p-0.5">
                                        <?php if (! empty($group['avatar'])): ?>
                                            <img src="<?= site_url('/uploads/avatars/' . $group['avatar']) ?>" class="w-full h-full rounded-full object-cover" alt="">
                                        <?php else: ?>
                                            <span class="w-full h-full rounded-full bg-brand-50 text-brand-700 flex items-center justify-center font-bold text-sm">
                                                <?= strtoupper(substr($group['username'], 0, 1)) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="text-[10px] text-ink font-semibold truncate max-w-[4rem]">
                                    <?= $group['is_self'] ? 'Anda' : esc($group['display_name']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Search & Feed Tabs Bar (Search Post, Author, Destination, Traveler) -->
            <div class="bg-surface rounded-card border border-line p-4 shadow-soft space-y-3"
                 x-data="{
                     query: '<?= esc($search ?? '', 'js') ?>',
                     liveUsers: [],
                     showDropdown: false,
                     isLoading: false,
                     searchTimeout: null,
                     onInput() {
                         clearTimeout(this.searchTimeout);
                         const q = (this.query || '').trim();
                         if (q.length >= 2) {
                             this.isLoading = true;
                             this.searchTimeout = setTimeout(() => {
                                 fetch('<?= site_url('/feed/search-users') ?>?q=' + encodeURIComponent(q))
                                     .then(res => res.json())
                                     .then(data => {
                                         this.liveUsers = data.users || [];
                                         this.showDropdown = true;
                                         this.isLoading = false;
                                     })
                                     .catch(() => { this.isLoading = false; });
                             }, 200);
                         } else {
                             this.liveUsers = [];
                             this.showDropdown = false;
                         }
                     }
                 }"
                 @click.outside="showDropdown = false">
                <form action="<?= site_url('/feed') ?>" method="get" class="flex flex-col sm:flex-row gap-2 relative">
                    <input type="hidden" name="tab" value="<?= esc($tab ?? 'all') ?>">
                    
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brand-500">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" name="q" x-model="query" @input="onInput()" @focus="if (liveUsers.length > 0) showDropdown = true"
                               placeholder="Cari cerita liburan, destinasi (Bali, Jogja...), atau traveler (@username)..."
                               class="w-full pl-10 pr-10 py-2.5 bg-canvas border border-line rounded-full text-xs text-ink placeholder:text-ink-faint focus:outline-none focus:ring-2 focus:ring-brand-500"
                               autocomplete="off">
                        <?php if (! empty($search)): ?>
                            <a href="<?= site_url('/feed' . ($tab !== 'all' ? '?tab=' . urlencode($tab) : '')) ?>" 
                               class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-faint hover:text-ink text-xs" title="Hapus pencarian">
                                <i class="fa-solid fa-circle-xmark"></i>
                            </a>
                        <?php endif; ?>

                        <!-- Instant Live User Dropdown Autocomplete -->
                        <div x-show="showDropdown && liveUsers.length > 0" x-cloak x-transition
                             class="absolute left-0 right-0 top-full mt-2 bg-surface rounded-card border border-line shadow-lift z-30 p-2 space-y-1 divide-y divide-line/60">
                            <div class="px-3 py-1.5 flex items-center justify-between text-[11px] font-bold text-ink-faint uppercase tracking-wider">
                                <span><i class="fa-solid fa-user-group text-brand-500 mr-1.5"></i> Traveler Terkait</span>
                                <span x-text="liveUsers.length + ' ditemukan'"></span>
                            </div>
                            <div class="space-y-1 pt-1 max-h-60 overflow-y-auto">
                                <template x-for="u in liveUsers" :key="u.id">
                                    <a :href="'<?= site_url('/u/') ?>' + encodeURIComponent(u.username)"
                                       class="flex items-center justify-between gap-3 p-2 hover:bg-brand-50/50 rounded-xl transition group">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <template x-if="u.avatar">
                                                <img :src="'<?= site_url('/uploads/avatars/') ?>' + u.avatar" class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200" alt="">
                                            </template>
                                            <template x-if="!u.avatar">
                                                <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0"
                                                      x-text="u.username.charAt(0).toUpperCase()"></span>
                                            </template>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs font-bold text-ink group-hover:text-brand-600 truncate" x-text="u.display_name"></span>
                                                    <template x-if="u.is_private == 1">
                                                        <i class="fa-solid fa-lock text-[9px] text-ink-faint" title="Akun Privat"></i>
                                                    </template>
                                                </div>
                                                <span class="text-[10px] text-ink-faint block truncate" x-text="'@' + u.username + (u.bio ? ' • ' + u.bio : '')"></span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <span class="text-[10px] text-ink-soft bg-canvas px-2 py-0.5 rounded-full" x-text="u.followers_count + ' pengikut'"></span>
                                            <span class="text-xs text-brand-500 group-hover:translate-x-0.5 transition"><i class="fa-solid fa-chevron-right text-[10px]"></i></span>
                                        </div>
                                    </a>
                                </template>
                            </div>
                            <div class="pt-2 px-3 pb-1 flex justify-between items-center text-[11px] text-ink-faint">
                                <span>Tekan <strong class="text-ink">Enter</strong> untuk semua hasil</span>
                                <button type="submit" class="text-brand-600 font-bold hover:underline">Semua Hasil &rarr;</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                        <span>Cari</span>
                    </button>
                </form>

                <!-- Tabs: Semua (Explore) vs Mengikuti (Following) vs Traveler -->
                <div class="flex items-center justify-between pt-1 border-t border-line/60 flex-wrap gap-2">
                    <div class="flex items-center gap-1.5">
                        <a href="<?= site_url('/feed?tab=all' . (! empty($search) ? '&q=' . urlencode($search) : '')) ?>"
                           class="px-4 py-1.5 rounded-full text-xs font-bold transition flex items-center gap-1.5 <?= ($tab ?? 'all') === 'all' ? 'bg-brand-500 text-white shadow-2xs' : 'bg-canvas text-ink-soft hover:bg-brand-50 border border-line' ?>">
                            <i class="fa-solid fa-compass text-[11px]"></i>
                            <span>Semua Cerita</span>
                        </a>
                        <a href="<?= site_url('/feed?tab=following' . (! empty($search) ? '&q=' . urlencode($search) : '')) ?>"
                           class="px-4 py-1.5 rounded-full text-xs font-bold transition flex items-center gap-1.5 <?= ($tab ?? 'all') === 'following' ? 'bg-brand-500 text-white shadow-2xs' : 'bg-canvas text-ink-soft hover:bg-brand-50 border border-line' ?>">
                            <i class="fa-solid fa-users text-[11px]"></i>
                            <span>Mengikuti</span>
                        </a>
                        <a href="<?= site_url('/feed?tab=users' . (! empty($search) ? '&q=' . urlencode($search) : '')) ?>"
                           class="px-4 py-1.5 rounded-full text-xs font-bold transition flex items-center gap-1.5 <?= ($tab ?? 'all') === 'users' ? 'bg-brand-500 text-white shadow-2xs' : 'bg-canvas text-ink-soft hover:bg-brand-50 border border-line' ?>">
                            <i class="fa-solid fa-user-group text-[11px]"></i>
                            <span>Traveler</span>
                            <?php if (! empty($matchedUsers) && $tab !== 'users'): ?>
                                <span class="ml-0.5 px-1.5 py-0.2 bg-brand-100 text-brand-700 text-[9px] rounded-full font-extrabold"><?= count($matchedUsers) ?></span>
                            <?php endif; ?>
                        </a>
                    </div>

                    <?php if (! empty($search)): ?>
                        <div class="flex items-center gap-2 text-xs text-ink-soft">
                            <span>Hasil untuk: <strong class="text-brand-600 font-bold">&ldquo;<?= esc($search) ?>&rdquo;</strong></span>
                            <a href="<?= site_url('/feed' . ($tab !== 'all' ? '?tab=' . urlencode($tab) : '')) ?>" class="text-[11px] text-danger-500 hover:underline">Reset</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($tab === 'users'): ?>
                <!-- Dedicated Traveler Discovery / Search Results -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between px-1">
                        <div>
                            <h2 class="font-display font-bold text-base text-ink">
                                <?= ! empty($search) ? 'Traveler Terkait "' . esc($search) . '"' : 'Jelajahi Traveler Nusantara' ?>
                            </h2>
                            <p class="text-xs text-ink-soft">
                                <?= ! empty($search) 
                                    ? 'Ditemukan ' . count($matchedUsers) . ' profil traveler yang cocok.' 
                                    : 'Temukan inspirasi petualangan dan ikuti traveler lainnya di Kelana.' ?>
                            </p>
                        </div>
                    </div>

                    <?php if (empty($matchedUsers)): ?>
                        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line space-y-3 shadow-soft">
                            <i class="fa-solid fa-user-slash text-4xl text-brand-300"></i>
                            <h3 class="font-display font-bold text-lg text-ink">Traveler Tidak Ditemukan</h3>
                            <p class="text-xs text-ink-soft max-w-sm mx-auto">
                                Tidak ada profil traveler dengan kata kunci &ldquo;<strong class="text-ink"><?= esc($search) ?></strong>&rdquo;. Coba cari nama kota atau nama pengguna lain.
                            </p>
                            <div class="pt-2">
                                <a href="<?= site_url('/feed?tab=users') ?>" class="px-5 py-2 bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full border border-brand-200 transition inline-block">
                                    Lihat Semua Traveler
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($matchedUsers as $u): ?>
                                <div class="bg-surface rounded-card border border-line p-5 shadow-soft hover:shadow-card transition flex flex-col justify-between space-y-4 group">
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <a href="<?= site_url('/u/' . $u['username']) ?>" class="flex items-center gap-3 min-w-0">
                                                <?php if (! empty($u['avatar'])): ?>
                                                    <img src="<?= site_url('/uploads/avatars/' . $u['avatar']) ?>" class="w-12 h-12 rounded-full object-cover border-2 border-brand-500/20 group-hover:border-brand-500 transition shadow-sm flex-shrink-0" alt="">
                                                <?php else: ?>
                                                    <span class="w-12 h-12 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white font-bold text-sm flex items-center justify-center shadow-sm flex-shrink-0">
                                                        <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <h4 class="font-display font-bold text-sm text-ink group-hover:text-brand-600 transition truncate"><?= esc($u['display_name']) ?></h4>
                                                        <?php if (! empty($u['is_private'])): ?>
                                                            <i class="fa-solid fa-lock text-[10px] text-ink-faint" title="Akun Privat"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="text-xs text-ink-faint truncate">@<?= esc($u['username']) ?></p>
                                                </div>
                                            </a>
                                        </div>

                                        <?php if (! empty($u['bio'])): ?>
                                            <p class="text-xs text-ink-soft line-clamp-2 leading-relaxed"><?= esc($u['bio']) ?></p>
                                        <?php else: ?>
                                            <p class="text-xs text-ink-faint italic">Belum ada bio.</p>
                                        <?php endif; ?>

                                        <div class="flex items-center gap-3 text-[11px] text-ink-soft pt-1 border-t border-line/60">
                                            <span><strong class="text-ink font-bold"><?= $u['posts_count'] ?? 0 ?></strong> Cerita</span>
                                            <span>&bull;</span>
                                            <span><strong class="text-ink font-bold"><?= $u['followers_count'] ?? 0 ?></strong> Pengikut</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 flex items-center gap-2">
                                        <a href="<?= site_url('/u/' . $u['username']) ?>" class="flex-1 text-center py-2 px-3 rounded-full bg-canvas hover:bg-brand-50 text-ink font-bold text-xs border border-line transition">
                                            Lihat Profil
                                        </a>

                                        <?php if ($u['is_self']): ?>
                                            <span class="px-4 py-2 rounded-full bg-canvas text-ink-faint text-xs font-bold border border-line">Anda</span>
                                        <?php elseif ($u['follow_status'] === 'accepted'): ?>
                                            <form action="<?= site_url('/u/' . $u['username'] . '/unfollow') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="px-4 py-2 rounded-full bg-canvas hover:bg-danger-50 hover:text-danger-600 text-ink-soft font-bold text-xs border border-line transition">
                                                    Mengikuti
                                                </button>
                                            </form>
                                        <?php elseif ($u['follow_status'] === 'pending'): ?>
                                            <button type="button" disabled class="px-4 py-2 rounded-full bg-canvas text-ink-faint text-xs font-bold border border-line cursor-not-allowed">
                                                Menunggu
                                            </button>
                                        <?php else: ?>
                                            <form action="<?= site_url('/u/' . $u['username'] . '/follow') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs shadow-2xs transition">
                                                    + Ikuti
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>

                <!-- Create Post Bar (Only on post tabs) -->
                <div class="bg-surface rounded-card p-5 border border-line shadow-soft" x-data="{ openForm: false }">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                            <?= strtoupper(substr(auth()->user()->username, 0, 1)) ?>
                        </span>
                        <button type="button" @click="openForm = !openForm" 
                                class="flex-1 text-left px-5 py-3 bg-canvas hover:bg-brand-50/50 rounded-full text-xs text-ink-faint font-medium border border-line transition">
                            Bagikan cerita atau pengalaman liburan Anda...
                        </button>
                    </div>

                    <!-- Collapsible Post Form -->
                    <form x-show="openForm" x-cloak action="<?= site_url('/posts') ?>" method="post" enctype="multipart/form-data" 
                          class="mt-4 pt-4 border-t border-line space-y-3" x-transition>
                        <?= csrf_field() ?>
                        <textarea name="caption" rows="3" placeholder="Tuliskan pengalaman atau tips liburan Anda..."
                                  class="w-full p-3.5 bg-canvas text-xs rounded-field border border-line focus:ring-2 focus:ring-brand-500 text-ink"></textarea>

                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <label class="flex items-center gap-1.5 text-xs text-ink-soft hover:text-brand-600 cursor-pointer font-bold">
                                <i class="fa-regular fa-image text-base text-brand-500"></i>
                                <span>Tambah Foto (Maks 2MB)</span>
                                <input type="file" name="photo" accept="image/*" class="hidden">
                            </label>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="openForm = false" class="px-4 py-2 text-xs font-bold text-ink-soft hover:text-ink">
                                    Batal
                                </button>
                                <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition">
                                    Posting
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Matched Travelers Highlight Card (When searching on Feed) -->
                <?php if (! empty($search) && ! empty($matchedUsers)): ?>
                    <div class="bg-surface rounded-card border border-brand-200/80 p-4 shadow-soft space-y-3 bg-gradient-to-br from-brand-50/40 via-surface to-surface">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-ink uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-user-group text-brand-500"></i>
                                <span>Traveler Ditemukan (<?= count($matchedUsers) ?>)</span>
                            </span>
                            <a href="<?= site_url('/feed?tab=users&q=' . urlencode($search)) ?>" class="text-[11px] font-bold text-brand-600 hover:underline flex items-center gap-1">
                                <span>Lihat Semua Traveler</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            <?php foreach (array_slice($matchedUsers, 0, 3) as $mu): ?>
                                <div class="p-3 bg-canvas/90 rounded-xl border border-line flex items-center justify-between gap-2.5 hover:border-brand-300 transition">
                                    <a href="<?= site_url('/u/' . $mu['username']) ?>" class="flex items-center gap-2.5 min-w-0">
                                        <?php if (! empty($mu['avatar'])): ?>
                                            <img src="<?= site_url('/uploads/avatars/' . $mu['avatar']) ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0 border border-brand-300" alt="">
                                        <?php else: ?>
                                            <span class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                                <?= strtoupper(substr($mu['username'], 0, 1)) ?>
                                            </span>
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-ink truncate"><?= esc($mu['display_name']) ?></p>
                                            <p class="text-[10px] text-ink-faint truncate">@<?= esc($mu['username']) ?></p>
                                        </div>
                                    </a>

                                    <div class="flex-shrink-0">
                                        <?php if ($mu['is_self']): ?>
                                            <span class="text-[10px] font-bold text-ink-faint px-2 py-0.5 rounded-full bg-surface border border-line">Anda</span>
                                        <?php elseif ($mu['follow_status'] === 'accepted'): ?>
                                            <span class="text-[10px] font-bold text-brand-700 px-2 py-0.5 rounded-full bg-brand-50 border border-brand-200">Mengikuti</span>
                                        <?php elseif ($mu['follow_status'] === 'pending'): ?>
                                            <span class="text-[10px] font-bold text-ink-faint px-2 py-0.5 rounded-full bg-surface border border-line">Menunggu</span>
                                        <?php else: ?>
                                            <form action="<?= site_url('/u/' . $mu['username'] . '/follow') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="px-2.5 py-1 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-bold text-[10px] shadow-2xs transition">
                                                    + Ikuti
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Feed Stream -->
                <?php if (empty($posts)): ?>
                    <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line space-y-3 shadow-soft">
                        <?php if (! empty($search)): ?>
                            <i class="fa-solid fa-magnifying-glass text-4xl text-brand-300"></i>
                            <h3 class="font-display font-bold text-lg text-ink">Tidak Ada Cerita yang Cocok</h3>
                            <p class="text-xs text-ink-soft max-w-sm mx-auto">
                                <?php if (! empty($matchedUsers)): ?>
                                    Tidak ada postingan dengan kata kunci &ldquo;<strong class="text-ink"><?= esc($search) ?></strong>&rdquo;, namun ditemukan <strong><?= count($matchedUsers) ?> traveler</strong> terkait di atas!
                                <?php else: ?>
                                    Tidak ditemukan cerita perjalanan dengan kata kunci &ldquo;<strong class="text-ink"><?= esc($search) ?></strong>&rdquo;. Coba kata kunci lain atau cari nama traveler.
                                <?php endif; ?>
                            </p>
                            <div class="pt-2">
                                <a href="<?= site_url('/feed') ?>" class="px-5 py-2 bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full border border-brand-200 transition inline-block">
                                    Tampilkan Semua Postingan
                                </a>
                            </div>
                        <?php else: ?>
                            <i class="fa-regular fa-compass text-4xl text-brand-300"></i>
                            <h3 class="font-display font-bold text-lg text-ink">Feed Masih Sunyi</h3>
                            <p class="text-xs text-ink-soft max-w-sm mx-auto">Posting cerita perjalanan pertama Anda atau ikuti traveler lain di KELANA.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($posts as $p): ?>
                        <?php 
                            $snapshot = ! empty($p['trip_snapshot']) ? json_decode($p['trip_snapshot'], true) : null;
                        ?>
                        <div class="bg-surface rounded-card border border-line shadow-soft overflow-hidden space-y-4">
                            
                            <!-- Post Author Header -->
                            <div class="p-5 pb-0 flex justify-between items-center">
                                <a href="<?= site_url('/u/' . $p['username']) ?>" class="flex items-center gap-3 group">
                                    <?php if (! empty($p['avatar'])): ?>
                                        <img src="<?= site_url('/uploads/avatars/' . $p['avatar']) ?>" alt="" class="w-10 h-10 rounded-full object-cover border border-brand-200 shadow-sm flex-shrink-0">
                                    <?php else: ?>
                                        <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                            <?= strtoupper(substr($p['username'], 0, 1)) ?>
                                        </span>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="font-bold text-xs text-ink group-hover:text-brand-600 transition">
                                            <?= esc($p['display_name'] ?? $p['username']) ?>
                                        </h4>
                                        <p class="text-[10px] text-ink-faint">@<?= esc($p['username']) ?> &bull; <?= date('d M Y H:i', strtotime($p['created_at'])) ?></p>
                                    </div>
                                </a>

                                <?php if ($p['user_id'] == auth()->id() || auth()->user()->inGroup('moderator', 'superadmin')): ?>
                                    <form action="<?= site_url('/posts/' . $p['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus post ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="text-ink-faint hover:text-danger-500 p-1" title="Hapus Post">
                                            <i class="fa-regular fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Caption -->
                            <?php if (! empty($p['caption'])): ?>
                                <div class="px-5 text-xs text-ink leading-relaxed">
                                    <?= nl2br(esc($p['caption'])) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Photo if present -->
                            <?php if (! empty($p['photo'])): ?>
                                <div class="bg-canvas max-h-96 overflow-hidden flex items-center justify-center border-y border-line">
                                    <img src="<?= site_url('/uploads/posts/' . $p['photo']) ?>" alt="Foto Post" class="w-full object-cover">
                                </div>
                            <?php endif; ?>

                            <!-- Itinerary Snapshot Card -->
                            <?php if ($snapshot && ! empty($snapshot['trip'])): ?>
                                <div class="mx-5 p-4 rounded-2xl bg-brand-50/70 border border-brand-200/80 space-y-3">
                                    <div class="flex justify-between items-start gap-3">
                                        <div>
                                            <span class="px-2.5 py-0.5 bg-brand-100 text-brand-800 rounded-full font-extrabold text-[10px] uppercase">
                                                Rencana Perjalanan
                                            </span>
                                            <h4 class="font-display font-extrabold text-base text-ink mt-1"><?= esc($snapshot['trip']['destination']) ?></h4>
                                            
                                            <?php if (empty($p['hide_dates'])): ?>
                                                <p class="text-[11px] text-ink-soft"><?= esc($snapshot['trip']['start_date']) ?> s/d <?= esc($snapshot['trip']['end_date']) ?></p>
                                            <?php endif; ?>

                                            <?php if (empty($p['hide_budget'])): ?>
                                                <p class="text-xs font-bold text-brand-600 mt-0.5">
                                                    <?= esc($snapshot['trip']['currency']) ?> <?= number_format((float)$snapshot['trip']['budget'], 0, ',', '.') ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Copy button -->
                                        <form action="<?= site_url('/posts/' . $p['id'] . '/copy') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" 
                                                    class="px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm transition flex items-center gap-1.5"
                                                    title="Salin rencana ini ke akun Anda tanpa kuota!">
                                                <i class="fa-regular fa-copy text-xs"></i> 
                                                <span>Salin Rencana</span>
                                            </button>
                                        </form>
                                    </div>

                                    <p class="text-xs text-ink-soft italic">
                                        &ldquo;<?= esc($snapshot['version']['summary'] ?? 'Rencana liburan terkurasi.') ?>&rdquo;
                                    </p>
                                </div>
                            <?php endif; ?>

                            <!-- Actions Row: Like, Comment, Report -->
                            <div class="px-5 py-3 border-t border-line flex items-center justify-between text-xs text-ink-soft">
                                <div class="flex items-center gap-6">
                                    <!-- Like Button -->
                                    <button type="button" @click="likePost(<?= $p['id'] ?>, $el)" class="flex items-center gap-1.5 hover:text-danger-500 transition font-bold">
                                        <i class="<?= $p['is_liked'] ? 'fa-solid text-rose-500' : 'fa-regular text-ink-soft' ?> fa-heart text-base transition transform"></i>
                                        <span class="like-count"><?= $p['likes_count'] ?></span>
                                    </button>

                                    <!-- Comment Count & Link -->
                                    <a href="<?= site_url('/posts/' . $p['id']) ?>" class="flex items-center gap-1.5 hover:text-brand-600 transition font-bold">
                                        <i class="fa-regular fa-comment text-base"></i>
                                        <span><?= $p['comments_count'] ?> Komentar</span>
                                    </a>
                                </div>

                                <!-- Report Button -->
                                <form action="<?= site_url('/reports') ?>" method="post" onsubmit="let r = prompt('Alasan melaporkan konten ini:'); if(!r) return false; this.reason.value = r;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="content_type" value="post">
                                    <input type="hidden" name="content_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="reason" value="">
                                    <button type="submit" class="text-ink-faint hover:text-amber-600 text-[11px]" title="Laporkan Post">
                                        <i class="fa-regular fa-flag"></i> Laporkan
                                    </button>
                                </form>
                            </div>

                        </div>
                    <?php endforeach; ?>

                    <?php if (! empty($pager)): ?>
                        <div class="pt-4">
                            <?= $pager->links() ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        </div>

        <!-- Right Column: Sidebar -->
        <div class="lg:col-span-4 space-y-6 sticky top-28">
            
            <!-- Trending Destinations Box -->
            <div class="bg-surface rounded-card border border-line p-5 shadow-soft space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-2.5">
                    <span class="font-display font-bold text-sm text-ink">Destinasi Trending</span>
                    <i class="fa-solid fa-fire text-brand-500 text-xs"></i>
                </div>

                <div class="space-y-3">
                    <?php foreach ($trendingDests as $td): ?>
                        <a href="<?= site_url('/trips/new?destination=' . urlencode($td['name'])) ?>"
                           class="flex items-center gap-3 p-2 rounded-2xl hover:bg-canvas transition group">
                            <img src="<?= base_url(esc($td['photo'])) ?>" alt="<?= esc($td['name']) ?>" class="w-10 h-10 rounded-xl object-cover">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-ink group-hover:text-brand-600 truncate transition"><?= esc($td['name']) ?></p>
                                <p class="text-[10px] text-ink-faint truncate"><?= esc($td['object']) ?></p>
                            </div>
                            <span class="text-[10px] font-bold text-brand-500 bg-brand-50 px-2 py-0.5 rounded-full">Buat</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Suggested Travelers Box -->
            <?php if (! empty($suggestedUsers)): ?>
            <div class="bg-surface rounded-card border border-line p-5 shadow-soft space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-2.5">
                    <span class="font-display font-bold text-sm text-ink">Teman Traveler</span>
                    <i class="fa-solid fa-user-plus text-brand-500 text-xs"></i>
                </div>

                <div class="space-y-3">
                    <?php foreach ($suggestedUsers as $su): ?>
                        <div class="flex items-center justify-between gap-3 p-1">
                            <a href="<?= site_url('/u/' . $su['username']) ?>" class="flex items-center gap-2.5 min-w-0">
                                <?php if (! empty($su['avatar'])): ?>
                                    <img src="<?= site_url('/uploads/avatars/' . $su['avatar']) ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200" alt="">
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                        <?= strtoupper(substr($su['username'], 0, 1)) ?>
                                    </span>
                                <?php endif; ?>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-ink truncate"><?= esc($su['display_name'] ?? $su['username']) ?></p>
                                    <p class="text-[10px] text-ink-faint">@<?= esc($su['username']) ?></p>
                                </div>
                            </a>

                            <form action="<?= site_url('/u/' . $su['username'] . '/follow') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-3 py-1 rounded-full bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-[10px] transition">
                                    Ikuti
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Trending Public Trips Widget (Phase 3B) -->
            <?php if (! empty($trendingTrips)): ?>
            <div class="bg-surface rounded-card border border-line shadow-soft p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold text-ink uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-fire text-amber-500"></i>
                        <span>Trip Populer Komunitas</span>
                    </h3>
                    <a href="<?= site_url('/explore') ?>" class="text-[11px] text-brand-500 font-bold hover:underline">Jelajah</a>
                </div>

                <div class="space-y-3">
                    <?php foreach ($trendingTrips as $tt): ?>
                        <a href="<?= site_url('/trips/' . $tt['id'] . '/public') ?>" 
                           class="block p-3 rounded-2xl bg-canvas hover:bg-brand-50/50 border border-line hover:border-brand-200 transition group">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-ink group-hover:text-brand-600 transition"><?= esc($tt['destination']) ?></span>
                                <span class="text-[10px] text-brand-600 font-bold flex items-center gap-1">
                                    <i class="fa-solid fa-code-fork text-[9px]"></i>
                                    <span><?= $tt['fork_count'] ?? 0 ?> disalin</span>
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-ink-faint mt-1.5">
                                <span>oleh @<?= esc($tt['username'] ?? 'Traveler') ?></span>
                                <span>Rp <?= number_format($tt['budget'], 0, ',', '.') ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>

    </div>
</div>

<!-- Story Fullscreen Modal Viewer -->
<div x-show="storyModal" x-transition x-cloak
     class="fixed inset-0 z-50 bg-black/95 flex items-center justify-center"
     @keydown.escape.window="closeStory()"
     @keydown.arrow-right.window="nextStory()"
     @keydown.arrow-left.window="prevStory()">

    <div class="relative max-w-sm w-full mx-4">
        <!-- Close button -->
        <button @click="closeStory()" class="absolute -top-10 right-0 text-white/70 hover:text-white text-2xl z-20">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <template x-if="currentStories.length > 0">
            <div class="rounded-card overflow-hidden bg-ink shadow-2xl relative">
                <!-- Progress Bars (4.5s per story) -->
                <div class="flex gap-1 p-3 absolute top-0 inset-x-0 z-20">
                    <template x-for="(s, i) in currentStories" :key="i">
                        <div class="flex-1 h-1 rounded-full bg-white/30 overflow-hidden">
                            <div class="h-full bg-white transition-all"
                                 :class="i < currentStoryIdx ? 'w-full' : (i === currentStoryIdx ? 'w-full animate-shimmer' : 'w-0')"></div>
                        </div>
                    </template>
                </div>

                <!-- Story Author Info -->
                <div class="p-4 pt-6 flex items-center gap-2.5 absolute top-0 inset-x-0 z-20 bg-gradient-to-b from-black/80 to-transparent">
                    <span class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs"
                          x-text="currentUser.charAt(0).toUpperCase()"></span>
                    <div>
                        <p class="text-white text-xs font-bold leading-tight" x-text="currentUser"></p>
                        <p class="text-white/60 text-[10px]" x-text="currentStories[currentStoryIdx]?.time_ago || ''"></p>
                    </div>
                </div>

                <!-- Story Image Preview -->
                <div class="relative aspect-[9/16] max-h-[75vh] bg-black flex items-center justify-center overflow-hidden">
                    <img :src="'<?= site_url('/stories/photo/') ?>' + currentStories[currentStoryIdx]?.photo"
                         class="w-full h-full object-cover transition-transform duration-5000 scale-105" alt="Story">

                    <!-- Tap navigation areas -->
                    <div @click="prevStory()" class="absolute left-0 top-0 w-1/3 h-full cursor-pointer z-10"></div>
                    <div @click="nextStory()" class="absolute right-0 top-0 w-2/3 h-full cursor-pointer z-10"></div>
                </div>

                <!-- Caption -->
                <template x-if="currentStories[currentStoryIdx]?.caption">
                    <div class="p-4 text-white text-xs text-center absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/90 to-transparent z-20"
                         x-text="currentStories[currentStoryIdx].caption"></div>
                </template>
            </div>
        </template>
    </div>
</div>

<?= $this->endSection() ?>
