<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<script>
function feedPage() {
    return {
        storyGroups: <?= json_encode($storyGroups ?? []) ?>,
        storyModal: false,
        currentStories: [],
        currentStoryIdx: 0,
        currentUser: '',
        currentUserAvatar: '',
        storyTimer: null,
        storyInterval: null,
        storyDuration: 5, // 5 seconds per image story
        storyElapsed: 0,
        videoCurrentSec: 0,
        videoDurationSec: 0,
        isMuted: true,
        videoProgress: 0,

        // Viewed stories tracking in browser (scoped per user ID so switching accounts or fresh tables always ping)
        viewedStoryIds: (function() {
            try {
                return JSON.parse(localStorage.getItem('kelana_viewed_stories_v2_<?= (int) (auth()->id() ?? 0) ?>') || '[]');
            } catch(e) { return []; }
        })(),
        markStoryViewed(id) {
            if (!id || this.viewedStoryIds.includes(id)) return;
            this.viewedStoryIds.push(id);
            try {
                localStorage.setItem('kelana_viewed_stories_v2_<?= (int) (auth()->id() ?? 0) ?>', JSON.stringify(this.viewedStoryIds));
            } catch(e) {}

            // Send silent view ping to server
            fetch('<?= site_url('/stories/') ?>' + id + '/view', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=X-CSRF-TOKEN]')?.content || ''
                }
            }).catch(() => {});
        },
        isGroupViewed(idx) {
            const group = this.storyGroups[idx];
            if (!group || !group.stories || group.stories.length === 0) return false;
            return group.stories.every(s => this.viewedStoryIds.includes(s.id));
        },

        // Crop Modal State & Methods (Instagram Aspect Ratios)
        cropModal: false,
        cropTargetType: 'feed', // 'feed' or 'story'
        cropTargetIndex: 0,
        cropImageSrc: '',
        cropperInstance: null,
        cropAspectRatio: 1, // 1 for 1:1, 4/5 for 4:5, 16/9 for 16:9, 9/16 for 9:16, NaN for free
        cropRatioLabel: '1:1',

        openCropper(file, targetType = 'feed', targetIndex = 0, defaultRatio = '1:1') {
            if (!file || !file.type.startsWith('image/')) return;
            this.cropTargetType = targetType;
            this.cropTargetIndex = targetIndex;
            this.setCropRatio(defaultRatio);
            this.cropImageSrc = URL.createObjectURL(file);
            this.cropModal = true;
            this.$nextTick(() => {
                const img = document.getElementById('cropImageTarget');
                if (img) {
                    if (this.cropperInstance) {
                        this.cropperInstance.destroy();
                    }
                    this.cropperInstance = new Cropper(img, {
                        aspectRatio: this.cropAspectRatio,
                        viewMode: 2,
                        autoCropArea: 0.95,
                        responsive: true,
                        restore: false,
                        guides: true,
                        center: true,
                        highlight: false,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                    });
                }
            });
        },

        setCropRatio(ratio) {
            this.cropRatioLabel = ratio;
            if (ratio === '1:1') {
                this.cropAspectRatio = 1 / 1;
            } else if (ratio === '4:5') {
                this.cropAspectRatio = 4 / 5;
            } else if (ratio === '16:9') {
                this.cropAspectRatio = 16 / 9;
            } else if (ratio === '9:16') {
                this.cropAspectRatio = 9 / 16;
            } else {
                this.cropAspectRatio = NaN; // Free / Asli
            }
            if (this.cropperInstance) {
                this.cropperInstance.setAspectRatio(this.cropAspectRatio);
            }
        },

        rotateCrop(deg = 90) {
            if (this.cropperInstance) {
                this.cropperInstance.rotate(deg);
            }
        },

        zoomCrop(ratio = 0.1) {
            if (this.cropperInstance) {
                this.cropperInstance.zoom(ratio);
            }
        },

        resetCrop() {
            if (this.cropperInstance) {
                this.cropperInstance.reset();
            }
        },

        applyCrop() {
            if (!this.cropperInstance) {
                this.closeCropper();
                return;
            }
            const canvas = this.cropperInstance.getCroppedCanvas({
                maxWidth: 2048,
                maxHeight: 2048,
                imageSmoothingQuality: 'high',
            });
            if (!canvas) {
                this.closeCropper();
                return;
            }
            canvas.toBlob((blob) => {
                if (!blob) {
                    this.closeCropper();
                    return;
                }
                const newFile = new File([blob], 'cropped_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                
                if (this.cropTargetType === 'feed') {
                    window.dispatchEvent(new CustomEvent('feed-media-cropped', {
                        detail: { index: this.cropTargetIndex, file: newFile }
                    }));
                } else if (this.cropTargetType === 'story') {
                    window.dispatchEvent(new CustomEvent('story-media-cropped', {
                        detail: { file: newFile }
                    }));
                }
                this.closeCropper();
            }, 'image/jpeg', 0.92);
        },

        closeCropper() {
            if (this.cropperInstance) {
                this.cropperInstance.destroy();
                this.cropperInstance = null;
            }
            this.cropModal = false;
            this.cropImageSrc = '';
        },

        // Report modal state
        reportModal: false,
        reportPostId: null,
        reportReason: 'Spam atau Iklan Tidak Pantas',
        reportDescription: '',
        openReport(postId) {
            this.reportPostId = postId;
            this.reportReason = 'Spam atau Iklan Tidak Pantas';
            this.reportDescription = '';
            this.reportModal = true;
        },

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

        openStoryGroup(idx) {
            const group = this.storyGroups[idx];
            if (!group || !group.stories || group.stories.length === 0) return;
            this.currentStories = group.stories;
            this.currentUser = group.display_name || group.username;
            this.currentUserAvatar = group.avatar || '';
            this.currentStoryIdx = 0;
            this.storyModal = true;
            this.isMuted = true;
            this.startStory();
        },
        startStory() {
            clearInterval(this.storyTimer);
            clearInterval(this.storyInterval);
            this.videoProgress = 0;
            this.storyElapsed = 0;
            this.videoCurrentSec = 0;
            this.videoDurationSec = 0;
            const s = this.currentStories[this.currentStoryIdx];
            if (!s) return;
            this.markStoryViewed(s.id);

            if (s.media_type === 'video') {
                setTimeout(() => {
                    const vid = this.$refs.storyVideo;
                    if (vid) {
                        vid.currentTime = 0;
                        vid.muted = this.isMuted;
                        vid.play().catch(() => {});
                    }
                }, 50);
            } else {
                const stepMs = 100;
                this.storyInterval = setInterval(() => {
                    this.storyElapsed += (stepMs / 1000);
                    this.videoProgress = Math.min(100, (this.storyElapsed / this.storyDuration) * 100);
                    if (this.storyElapsed >= this.storyDuration) {
                        clearInterval(this.storyInterval);
                        this.nextStory();
                    }
                }, stepMs);
            }
        },

        getStoryMediaUrl(photo) {
            if (!photo) return '';
            if (photo.startsWith('http://') || photo.startsWith('https://')) return photo;
            return '<?= rtrim(site_url('/stories/photo'), '/') ?>/' + encodeURIComponent(photo);
        },
        nextStory() {
            clearInterval(this.storyTimer);
            clearInterval(this.storyInterval);
            if (this.currentStoryIdx < this.currentStories.length - 1) {
                this.currentStoryIdx++;
                this.startStory();
            } else {
                this.closeStory();
            }
        },
        prevStory() {
            clearInterval(this.storyTimer);
            clearInterval(this.storyInterval);
            if (this.currentStoryIdx > 0) {
                this.currentStoryIdx--;
                this.startStory();
            }
        },
        closeStory() {
            clearInterval(this.storyTimer);
            clearInterval(this.storyInterval);
            const vid = this.$refs.storyVideo;
            if (vid) { vid.pause(); }
            this.storyModal = false;
        },
        toggleMute() {
            this.isMuted = !this.isMuted;
            const vid = this.$refs.storyVideo;
            if (vid) { vid.muted = this.isMuted; }
        },
        onVideoTimeUpdate(e) {
            const vid = e.target;
            if (vid && vid.duration) {
                this.videoCurrentSec = vid.currentTime;
                this.videoDurationSec = vid.duration;
                this.videoProgress = (vid.currentTime / vid.duration) * 100;
            }
        },

        // Story Viewers Modal
        storyViewersModal: false,
        storyViewersLoading: false,
        storyViewersList: [],
        storyViewersCount: 0,
        openStoryViewers(storyId) {
            if (!storyId) return;
            // Pause story timer while modal is open
            clearInterval(this.storyInterval);
            clearInterval(this.storyTimer);
            const vid = this.$refs.storyVideo;
            if (vid) { vid.pause(); }

            this.storyViewersModal = true;
            this.storyViewersLoading = true;
            this.storyViewersList = [];
            this.storyViewersCount = 0;

            fetch('<?= site_url('/stories') ?>/' + storyId + '/viewers', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                this.storyViewersLoading = false;
                if (data.success) {
                    this.storyViewersList = data.viewers || [];
                    this.storyViewersCount = data.views_count || 0;
                }
            })
            .catch(() => {
                this.storyViewersLoading = false;
            });
        },
        closeStoryViewers() {
            this.storyViewersModal = false;
            // Resume story playback
            this.startStory();
        }
    };
}
document.addEventListener('alpine:init', () => {
    Alpine.data('feedPage', feedPage);
});
</script>

<div class="max-w-7xl mx-auto" x-data="feedPage()">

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
                            <div class="bg-surface rounded-card border border-line p-6 max-w-sm w-full shadow-lift space-y-4" @click.stop
                                 x-data="{
                                     previewUrl: null,
                                     isVideo: false,
                                     storyFile: null,
                                     handleFile(e) {
                                         const f = e.target.files[0];
                                         if(!f) { this.previewUrl = null; this.storyFile = null; return; }
                                         this.storyFile = f;
                                         this.isVideo = f.type.startsWith('video/');
                                         this.previewUrl = URL.createObjectURL(f);
                                     },
                                     onStoryCropped(e) {
                                         const { file } = e.detail;
                                         if (file) {
                                             this.storyFile = file;
                                             this.isVideo = false;
                                             this.previewUrl = URL.createObjectURL(file);
                                             const dt = new DataTransfer();
                                             dt.items.add(file);
                                             if (this.$refs.storyFileInp) {
                                                 this.$refs.storyFileInp.files = dt.files;
                                             }
                                         }
                                     }
                                 }"
                                 @story-media-cropped.window="onStoryCropped($event)">
                                <div class="flex justify-between items-center border-b border-line pb-2">
                                    <h4 class="font-display font-bold text-sm text-ink flex items-center gap-1.5">
                                        <i class="fa-solid fa-circle-plus text-brand-500"></i>
                                        <span>Unggah Story (Aktif 24 Jam)</span>
                                    </h4>
                                    <button type="button" @click="showForm = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
                                </div>
                                <form action="<?= site_url('/stories') ?>" method="post" enctype="multipart/form-data" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="block text-xs font-bold text-ink">Pilih Media (Maks 50MB)</label>
                                            <button type="button" @click="$refs.storyCamInp.click()"
                                                    class="text-[11px] font-bold text-brand-600 hover:text-brand-700 bg-brand-50 hover:bg-brand-100 px-2.5 py-1 rounded-full border border-brand-200 flex items-center gap-1 transition">
                                                <i class="fa-solid fa-camera text-[10px]"></i> Buka Kamera
                                            </button>
                                        </div>
                                        <input type="file" name="photo" x-ref="storyFileInp" accept="image/*,video/*" required @change="handleFile($event)"
                                               class="w-full text-xs text-ink file:mr-2 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                                        <input type="file" x-ref="storyCamInp" accept="image/*,video/*" capture="environment"
                                               @change="handleFile($event); $refs.storyFileInp.files = $event.target.files" class="hidden">
                                    </div>

                                    <!-- Media Preview & Crop Button -->
                                    <template x-if="previewUrl">
                                        <div class="space-y-2">
                                            <div class="relative rounded-xl overflow-hidden bg-black max-h-52 aspect-[9/16] mx-auto flex items-center justify-center shadow-inner group/story">
                                                <template x-if="isVideo">
                                                    <video :src="previewUrl" class="w-full h-full object-cover" controls autoplay muted playsinline></video>
                                                </template>
                                                <template x-if="!isVideo">
                                                    <img :src="previewUrl" class="w-full h-full object-cover" alt="Preview">
                                                </template>
                                            </div>

                                            <template x-if="!isVideo && storyFile">
                                                <div class="flex items-center justify-center">
                                                    <button type="button" @click="openCropper(storyFile, 'story', 0, '9:16')"
                                                            class="px-3.5 py-1.5 rounded-full bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer shadow-2xs">
                                                        <i class="fa-solid fa-crop-simple text-xs"></i>
                                                        <span>Atur Crop Story (9:16 Instagram)</span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <div>
                                        <input type="text" name="caption" placeholder="Tuliskan catatan singkat..." maxlength="200"
                                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink">
                                    </div>
                                    <button type="submit" class="w-full py-2.5 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold rounded-full shadow-sm cursor-pointer">
                                        Bagikan Sekarang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Story Circles -->
                    <?php if (! empty($storyGroups)): ?>
                        <?php foreach ($storyGroups as $idx => $group): ?>
                            <div class="flex flex-col items-center gap-1.5 flex-shrink-0 cursor-pointer group"
                                 @click="openStoryGroup(<?= $idx ?>)">
                                <div class="w-16 h-16 rounded-full p-0.5 shadow-sm group-hover:scale-105 transition"
                                     :class="isGroupViewed(<?= $idx ?>) ? 'bg-stone-300' : 'bg-gradient-to-tr from-brand-500 via-amber-400 to-brand-600'">
                                    <div class="w-full h-full rounded-full bg-surface p-0.5 overflow-hidden">
                                        <?php if (! empty($group['avatar'])): ?>
                                            <img src="<?= str_starts_with($group['avatar'], 'http') ? esc($group['avatar']) : site_url('/uploads/avatars/' . $group['avatar']) ?>" class="w-full h-full rounded-full object-cover" alt=""
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                            <span class="w-full h-full rounded-full bg-brand-50 text-brand-700 items-center justify-center font-bold text-sm hidden">
                                                <?= strtoupper(substr($group['username'], 0, 1)) ?>
                                            </span>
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
                                                <img :src="u.avatar.startsWith('http') ? u.avatar : '<?= rtrim(site_url('/uploads/avatars'), '/') ?>/' + u.avatar"
                                                     class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200"
                                                     alt=""
                                                     @error="$el.style.display='none'; $el.nextElementSibling.style.display='flex'">
                                            </template>
                                            <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0"
                                                  :style="u.avatar ? 'display: none;' : ''"
                                                  x-text="u.username.charAt(0).toUpperCase()"></span>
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
                                                <?php $uAvatar = avatar_url($u['avatar'] ?? null); ?>
                                                <?php if (! empty($uAvatar)): ?>
                                                    <img src="<?= esc($uAvatar) ?>" class="w-12 h-12 rounded-full object-cover border-2 border-brand-500/20 group-hover:border-brand-500 transition shadow-sm flex-shrink-0" alt=""
                                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <span class="w-12 h-12 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white font-bold text-sm flex items-center justify-center shadow-sm flex-shrink-0" style="display: none;">
                                                        <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                                    </span>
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
                        <?php $myAv = avatar_url($profile['avatar'] ?? null); ?>
                        <?php if ($myAv): ?>
                            <img src="<?= esc($myAv) ?>" class="w-10 h-10 rounded-full object-cover shadow-sm border border-brand-200" alt="Avatar"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white items-center justify-center font-bold text-xs shadow-sm hidden">
                                <?= strtoupper(substr(auth()->user()->username, 0, 1)) ?>
                            </span>
                        <?php else: ?>
                            <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                <?= strtoupper(substr(auth()->user()->username, 0, 1)) ?>
                            </span>
                        <?php endif; ?>
                        <button type="button" @click="openForm = !openForm" 
                                class="flex-1 text-left px-5 py-3 bg-canvas hover:bg-brand-50/50 rounded-full text-xs text-ink-faint font-medium border border-line transition">
                            Bagikan cerita atau pengalaman liburan Anda...
                        </button>
                    </div>

                    <!-- Collapsible Post Form -->
                    <form x-show="openForm" x-cloak action="<?= site_url('/posts') ?>" method="post" enctype="multipart/form-data" 
                          class="mt-4 pt-4 border-t border-line space-y-3" x-transition
                          x-data="{
                              selectedFiles: [],
                              selectedMedia: [],
                              onSelectMedia(e) {
                                  const incoming = Array.from(e.target.files || []);
                                  if (incoming.length === 0) return;
                                  try {
                                      const dt = new DataTransfer();
                                      const combined = [...this.selectedFiles, ...incoming].slice(0, 10);
                                      combined.forEach(f => dt.items.add(f));
                                      e.target.files = dt.files;
                                      this.selectedFiles = Array.from(dt.files);
                                      this.selectedMedia = this.selectedFiles;
                                  } catch (err) {
                                      this.selectedFiles = incoming.slice(0, 10);
                                      this.selectedMedia = this.selectedFiles;
                                  }
                              },
                              removeMedia(idx) {
                                  this.selectedFiles.splice(idx, 1);
                                  const dt = new DataTransfer();
                                  this.selectedFiles.forEach(f => dt.items.add(f));
                                  const inp = document.getElementById('feed-media-input');
                                  if (inp) inp.files = dt.files;
                                  this.selectedMedia = [...this.selectedFiles];
                              },
                              clearMedia() {
                                  this.selectedMedia = [];
                                  this.selectedFiles = [];
                                  const inp = document.getElementById('feed-media-input');
                                  if (inp) inp.value = '';
                              },
                              onCropped(e) {
                                  const { index, file } = e.detail;
                                  if (this.selectedFiles[index]) {
                                      this.selectedFiles[index] = file;
                                      const dt = new DataTransfer();
                                      this.selectedFiles.forEach(f => dt.items.add(f));
                                      const inp = document.getElementById('feed-media-input');
                                      if (inp) inp.files = dt.files;
                                      this.selectedMedia = [...this.selectedFiles];
                                  }
                              }
                          }"
                          @feed-media-cropped.window="onCropped($event)">
                        <?= csrf_field() ?>
                        <textarea name="caption" rows="3" placeholder="Tuliskan pengalaman atau tips liburan Anda..."
                                  class="w-full p-3.5 bg-canvas text-xs rounded-field border border-line focus:ring-2 focus:ring-brand-500 text-ink"></textarea>

                        <!-- Selected Media Previews (Instagram Carousel & Crop Setting) -->
                        <div x-show="selectedMedia.length > 0" x-cloak class="p-3.5 rounded-2xl bg-canvas border border-line space-y-3">
                            <div class="flex items-center justify-between flex-wrap gap-2 border-b border-line pb-2.5">
                                <div>
                                    <span class="text-xs font-bold text-ink flex items-center gap-1.5"
                                          x-text="selectedMedia.length > 1 ? selectedMedia.length + ' Media Terpilih (Carousel Instagram)' : (selectedMedia[0]?.type.startsWith('video/') ? '1 Video Terpilih' : '1 Foto Terpilih')"></span>
                                    <p class="text-[11px] text-ink-soft">Klik tombol Crop pada foto untuk sesuaikan rasio Instagram</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="clearMedia()" class="text-xs text-danger-500 hover:underline font-semibold cursor-pointer">
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>

                            <!-- Quick Instagram Aspect Ratio Presets Bar -->
                            <div class="flex items-center gap-1.5 flex-wrap text-xs bg-surface/80 p-2 rounded-xl border border-line">
                                <span class="text-[11px] font-bold text-ink-faint flex items-center gap-1">
                                    <i class="fa-solid fa-sliders text-brand-500 text-[10px]"></i>
                                    <span>Pilihan Rasio Instagram:</span>
                                </span>
                                <button type="button" @click="if(selectedFiles[0] && selectedFiles[0].type.startsWith('image/')) openCropper(selectedFiles[0], 'feed', 0, '1:1')"
                                        class="px-2.5 py-1 rounded-lg bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line text-[11px] font-bold flex items-center gap-1 cursor-pointer transition">
                                    <i class="fa-regular fa-square text-[9px]"></i> 1:1 Persegi
                                </button>
                                <button type="button" @click="if(selectedFiles[0] && selectedFiles[0].type.startsWith('image/')) openCropper(selectedFiles[0], 'feed', 0, '4:5')"
                                        class="px-2.5 py-1 rounded-lg bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line text-[11px] font-bold flex items-center gap-1 cursor-pointer transition">
                                    <i class="fa-solid fa-mobile-screen text-[9px]"></i> 4:5 Potret IG
                                </button>
                                <button type="button" @click="if(selectedFiles[0] && selectedFiles[0].type.startsWith('image/')) openCropper(selectedFiles[0], 'feed', 0, '16:9')"
                                        class="px-2.5 py-1 rounded-lg bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line text-[11px] font-bold flex items-center gap-1 cursor-pointer transition">
                                    <i class="fa-solid fa-tv text-[9px]"></i> 16:9 Lanskap
                                </button>
                            </div>

                            <!-- Horizontal Scrollable Thumbnail Previews with Crop Buttons -->
                            <div class="flex gap-3 overflow-x-auto pb-1 scrollbar-thin">
                                <template x-for="(f, idx) in selectedMedia" :key="idx">
                                    <div class="w-24 h-24 rounded-xl overflow-hidden bg-surface border border-line flex-shrink-0 flex items-center justify-center relative shadow-2xs group/thumb">
                                        <template x-if="f.type.startsWith('image/')">
                                            <div class="w-full h-full relative">
                                                <img :src="URL.createObjectURL(f)" class="w-full h-full object-cover">
                                                <!-- Hover Crop Overlay Button -->
                                                <button type="button" @click="openCropper(f, 'feed', idx, '1:1')"
                                                        class="absolute inset-0 bg-black/60 hover:bg-black/80 text-white flex flex-col items-center justify-center gap-1 opacity-0 group-hover/thumb:opacity-100 transition cursor-pointer text-[10px] font-bold backdrop-blur-[1px]">
                                                    <i class="fa-solid fa-crop-simple text-sm text-brand-300"></i>
                                                    <span>Atur Crop</span>
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="f.type.startsWith('video/')">
                                            <div class="w-full h-full bg-ink text-white flex flex-col items-center justify-center text-[10px] gap-1">
                                                <i class="fa-solid fa-video text-brand-400 text-base"></i>
                                                <span class="text-[9px]">Video</span>
                                            </div>
                                        </template>
                                        <!-- Individual Remove Button -->
                                        <button type="button" @click.stop="removeMedia(idx)"
                                                class="absolute top-1 right-1 w-5 h-5 rounded-full bg-black/70 hover:bg-danger-500 text-white flex items-center justify-center text-[10px] transition cursor-pointer z-10" title="Hapus foto ini">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <label class="flex items-center gap-1.5 text-xs text-ink-soft hover:text-brand-600 cursor-pointer font-bold">
                                <i class="fa-solid fa-photo-film text-base text-brand-500"></i>
                                <span>Tambah Foto (Carousel) / Video</span>
                                <input type="file" id="feed-media-input" name="media[]" multiple accept="image/*,video/*" class="hidden" @change="onSelectMedia($event)">
                            </label>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="openForm = false; clearMedia()" class="px-4 py-2 text-xs font-bold text-ink-soft hover:text-ink cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition cursor-pointer">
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
                                        <?php $muAvatar = avatar_url($mu['avatar'] ?? null); ?>
                                        <?php if (! empty($muAvatar)): ?>
                                            <img src="<?= esc($muAvatar) ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0 border border-brand-300" alt=""
                                                 onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <span class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0" style="display: none;">
                                                <?= strtoupper(substr($mu['username'], 0, 1)) ?>
                                            </span>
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
                                    <?php $pAvatar = avatar_url($p['avatar'] ?? null); ?>
                                    <?php if (! empty($pAvatar)): ?>
                                        <img src="<?= esc($pAvatar) ?>" alt="" class="w-10 h-10 rounded-full object-cover border border-brand-200 shadow-sm flex-shrink-0"
                                             onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-sm flex-shrink-0" style="display: none;">
                                            <?= strtoupper(substr($p['username'], 0, 1)) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-sm flex-shrink-0">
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

                            <!-- Media (Carousel / Single Image / Video) -->
                            <?php
                                $media = $p['media'] ?? [];
                                // Fallback to legacy single photo
                                if (empty($media) && ! empty($p['photo'])) {
                                    $media = [['media_path' => $p['photo'], 'media_type' => 'image']];
                                }
                            ?>
                            <?php if (! empty($media)): ?>
                                <?php if (count($media) === 1): ?>
                                    <?php $m = $media[0]; ?>
                                    <div class="bg-canvas max-h-[32rem] overflow-hidden flex items-center justify-center border-y border-line">
                                        <?php if ($m['media_type'] === 'video'): ?>
                                            <video src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" controls playsinline preload="metadata" class="w-full max-h-[32rem] object-contain bg-black"></video>
                                        <?php else: ?>
                                            <img src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" alt="Foto Post" class="w-full max-h-[32rem] object-contain cursor-pointer" @click="window.open('<?= site_url('/uploads/posts/' . $m['media_path']) ?>', '_blank')">
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Carousel -->
                                    <div class="relative border-y border-line" x-data="{ slide: 0, total: <?= count($media) ?> }">
                                        <div class="overflow-hidden">
                                            <div class="flex transition-transform duration-300 ease-out" :style="'transform: translateX(-' + (slide * 100) + '%)'">
                                                <?php foreach ($media as $m): ?>
                                                    <div class="w-full flex-shrink-0 bg-canvas flex items-center justify-center max-h-[32rem]">
                                                        <?php if ($m['media_type'] === 'video'): ?>
                                                            <video src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" controls playsinline preload="metadata" class="w-full max-h-[32rem] object-contain bg-black"></video>
                                                        <?php else: ?>
                                                            <img src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" alt="Foto" class="w-full max-h-[32rem] object-contain cursor-pointer" @click="window.open('<?= site_url('/uploads/posts/' . $m['media_path']) ?>', '_blank')">
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <!-- Prev/Next Arrows -->
                                        <template x-if="total > 1">
                                            <div>
                                                <button type="button" x-show="slide > 0" @click="slide--" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center text-xs z-10 backdrop-blur-sm cursor-pointer shadow-md">
                                                    <i class="fa-solid fa-chevron-left"></i>
                                                </button>
                                                <button type="button" x-show="slide < total - 1" @click="slide++" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center text-xs z-10 backdrop-blur-sm cursor-pointer shadow-md">
                                                    <i class="fa-solid fa-chevron-right"></i>
                                                </button>
                                            </div>
                                        </template>
                                        <!-- Dot Indicators -->
                                        <template x-if="total > 1">
                                            <div class="absolute bottom-3 inset-x-0 flex justify-center gap-1.5 z-10">
                                                <template x-for="i in total" :key="i">
                                                    <button @click="slide = i - 1" class="w-1.5 h-1.5 rounded-full transition-all" :class="slide === (i - 1) ? 'bg-white w-4' : 'bg-white/50'"></button>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                <?php endif; ?>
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
                                <button type="button" @click="openReport(<?= $p['id'] ?>)"
                                        class="text-ink-faint hover:text-amber-600 text-[11px] flex items-center gap-1 transition" title="Laporkan Post">
                                    <i class="fa-regular fa-flag"></i> Laporkan
                                </button>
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

        <!-- Right Column: Sidebar (Independently scrollable on all screen heights) -->
        <div class="lg:col-span-4 space-y-6 sticky top-24 max-h-[calc(100vh-6.5rem)] overflow-y-auto scrollbar-thin pr-1 pb-8">
            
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
                                <?php $suAvatar = avatar_url($su['avatar'] ?? null); ?>
                                <?php if (! empty($suAvatar)): ?>
                                    <img src="<?= esc($suAvatar) ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-brand-200" alt=""
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center flex-shrink-0" style="display: none;">
                                        <?= strtoupper(substr($su['username'], 0, 1)) ?>
                                    </span>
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

    <!-- Story Fullscreen Modal Viewer -->
    <div x-show="storyModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/95 flex items-center justify-center"
         @keydown.escape.window="closeStory()"
         @keydown.arrow-right.window="nextStory()"
         @keydown.arrow-left.window="prevStory()">

        <div class="relative max-w-sm w-full mx-4">
            <!-- Close button -->
            <button @click="closeStory()" class="absolute -top-10 right-0 text-white/70 hover:text-white text-2xl z-20" title="Tutup Story (Esc)">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Navigation Arrow: Previous (Request 5) -->
            <button type="button" @click.stop="prevStory()"
                    class="absolute left-2 sm:-left-16 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 sm:bg-white/25 sm:hover:bg-white/45 text-white backdrop-blur-md flex items-center justify-center transition z-30 shadow-xl border border-white/20 group cursor-pointer focus:outline-none"
                    :class="currentStoryIdx === 0 ? 'opacity-30 cursor-not-allowed pointer-events-none' : 'opacity-90 hover:opacity-100'"
                    title="Kembali ke Story Sebelumnya (Panah Kiri)">
                <i class="fa-solid fa-chevron-left text-sm group-hover:-translate-x-0.5 transition-transform"></i>
            </button>

            <!-- Navigation Arrow: Next (Request 5) -->
            <button type="button" @click.stop="nextStory()"
                    class="absolute right-2 sm:-right-16 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 sm:bg-white/25 sm:hover:bg-white/45 text-white backdrop-blur-md flex items-center justify-center transition z-30 shadow-xl border border-white/20 group cursor-pointer focus:outline-none"
                    title="Lanjut ke Story Berikutnya (Panah Kanan)">
                <i class="fa-solid fa-chevron-right text-sm group-hover:translate-x-0.5 transition-transform"></i>
            </button>

            <template x-if="currentStories.length > 0">
                <div class="rounded-card overflow-hidden bg-ink shadow-2xl relative">
                    <!-- Progress Bars -->
                    <div class="flex gap-1 p-3 absolute top-0 inset-x-0 z-20">
                        <template x-for="(s, i) in currentStories" :key="i">
                            <div class="flex-1 h-1 rounded-full bg-white/30 overflow-hidden">
                                <div class="h-full bg-white transition-all duration-100 ease-linear"
                                     :style="i < currentStoryIdx ? 'width:100%' : (i === currentStoryIdx ? 'width:' + videoProgress + '%' : 'width:0%')"></div>
                            </div>
                        </template>
                    </div>

                    <!-- Story Author Info & Active Time Indicator (Request 6) -->
                    <div class="p-4 pt-6 flex items-center justify-between gap-2.5 absolute top-0 inset-x-0 z-20 bg-gradient-to-b from-black/85 via-black/40 to-transparent">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <a :href="currentStories[currentStoryIdx]?.user_id ? ('<?= site_url('/u/id/') ?>' + currentStories[currentStoryIdx].user_id) : '#'"
                               class="flex items-center gap-2.5 min-w-0 group/author hover:opacity-90 transition">
                                <template x-if="currentUserAvatar">
                                    <div class="relative w-8 h-8 rounded-full overflow-hidden flex-shrink-0 border border-white/50">
                                        <img :src="currentUserAvatar.startsWith('http') ? currentUserAvatar : '<?= rtrim(site_url('/uploads/avatars'), '/') ?>/' + currentUserAvatar"
                                             class="w-full h-full object-cover" alt=""
                                             @error="$event.target.style.display='none'; $event.target.nextElementSibling.style.display='flex'">
                                        <span class="w-full h-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white items-center justify-center font-bold text-xs hidden"
                                              x-text="currentUser.charAt(0).toUpperCase()"></span>
                                    </div>
                                </template>
                                <template x-if="!currentUserAvatar">
                                    <span class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs border border-white/50 flex-shrink-0"
                                          x-text="currentUser.charAt(0).toUpperCase()"></span>
                                </template>
                            </a>
                            <div class="min-w-0">
                                <a :href="currentStories[currentStoryIdx]?.user_id ? ('<?= site_url('/u/id/') ?>' + currentStories[currentStoryIdx].user_id) : '#'"
                                   class="text-white text-xs font-bold leading-tight truncate block hover:underline" x-text="currentUser"></a>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="text-white/70 text-[10px]" x-text="currentStories[currentStoryIdx]?.time_ago || ''"></p>
                                    <template x-if="currentStories[currentStoryIdx]?.is_self">
                                        <button type="button" @click.stop="openStoryViewers(currentStories[currentStoryIdx]?.id)"
                                                class="text-brand-300 hover:text-white bg-white/10 hover:bg-white/20 px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition cursor-pointer"
                                                title="Klik untuk melihat siapa saja yang telah menonton story Anda">
                                            <i class="fa-solid fa-eye text-[9px]"></i>
                                            <span x-text="(currentStories[currentStoryIdx]?.views_count || 0) + ' penonton'"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>


                    </div>

                    <!-- Story Media (Image or Video) -->
                    <div class="relative aspect-[9/16] max-h-[75vh] bg-black flex items-center justify-center overflow-hidden">
                        <!-- Ambient blurred background for non-9:16 images so it never looks cut in half -->
                        <template x-if="currentStories[currentStoryIdx]?.media_type !== 'video'">
                            <img :src="getStoryMediaUrl(currentStories[currentStoryIdx]?.photo)"
                                 class="absolute inset-0 w-full h-full object-cover blur-2xl opacity-40 scale-125 pointer-events-none select-none" alt="">
                        </template>

                        <template x-if="currentStories[currentStoryIdx]?.media_type === 'video'">
                            <video x-ref="storyVideo"
                                   :key="'video-' + currentStories[currentStoryIdx]?.id"
                                   :src="getStoryMediaUrl(currentStories[currentStoryIdx]?.photo)"
                                   class="w-full h-full object-contain relative z-10"
                                   playsinline
                                   autoplay
                                   :muted="isMuted"
                                   @ended="nextStory()"
                                   @timeupdate="onVideoTimeUpdate($event)"
                                   @error="nextStory()"></video>
                        </template>
                        <template x-if="currentStories[currentStoryIdx]?.media_type !== 'video'">
                            <img :key="'img-' + currentStories[currentStoryIdx]?.id"
                                 :src="getStoryMediaUrl(currentStories[currentStoryIdx]?.photo)"
                                 class="w-full h-full object-contain relative z-10" alt="Story"
                                 @error="$event.target.src = '<?= base_url('img/destinations/yogyakarta.jpg') ?>'">
                        </template>

                        <!-- Mute/Unmute Toggle (video only) -->
                        <template x-if="currentStories[currentStoryIdx]?.media_type === 'video'">
                            <button @click="toggleMute()" class="absolute bottom-20 right-4 w-9 h-9 rounded-full bg-black/50 backdrop-blur-sm text-white flex items-center justify-center text-sm z-20 hover:bg-black/70 transition">
                                <i :class="isMuted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high'"></i>
                            </button>
                        </template>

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

    <!-- Story Viewers Modal -->
    <div x-show="storyViewersModal" x-cloak x-transition
         class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4"
         @click.outside="closeStoryViewers()">
        <div class="bg-surface rounded-card border border-line max-w-sm w-full p-6 shadow-lift space-y-4" @click.stop>
            <div class="flex items-center justify-between border-b border-line pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                    <h3 class="font-display font-bold text-sm text-ink flex items-center gap-1.5">
                        <span>Penonton Story</span>
                        <span class="text-xs text-ink-faint font-normal" x-text="'(' + storyViewersCount + ' orang)'"></span>
                    </h3>
                </div>
                <button type="button" @click="closeStoryViewers()" class="text-ink-faint hover:text-ink text-lg cursor-pointer">&times;</button>
            </div>

            <!-- Loading State -->
            <template x-if="storyViewersLoading">
                <div class="py-8 text-center text-ink-faint text-xs space-y-2">
                    <i class="fa-solid fa-spinner fa-spin text-xl text-brand-500"></i>
                    <p>Memuat daftar penonton...</p>
                </div>
            </template>

            <!-- Empty State -->
            <template x-if="!storyViewersLoading && storyViewersList.length === 0">
                <div class="py-8 text-center text-ink-faint text-xs space-y-2">
                    <i class="fa-solid fa-user-group text-2xl text-ink-faint/50"></i>
                    <p class="font-medium text-ink">Belum Ada Penonton</p>
                    <p class="text-[11px] text-ink-faint" x-text="(currentStories[currentStoryIdx]?.views_count || 0) > 0 ? 'Daftar akun penonton tercatat otomatis untuk tayangan terbaru.' : 'Saat traveler lain melihat story Anda, akun mereka akan muncul dan bisa diklik di sini.'"></p>
                </div>
            </template>

            <!-- Viewers List -->
            <template x-if="!storyViewersLoading && storyViewersList.length > 0">
                <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1">
                    <template x-for="v in storyViewersList" :key="v.user_id">
                        <a :href="v.profile_url || ('<?= site_url('/u/id/') ?>' + v.user_id)"
                           class="flex items-center justify-between gap-2 p-2 rounded-xl hover:bg-brand-50/70 border border-transparent hover:border-brand-200/70 transition group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <template x-if="v.avatar">
                                    <div class="relative w-9 h-9 rounded-full overflow-hidden border border-line flex-shrink-0">
                                        <img :src="v.avatar_url || (v.avatar.startsWith('http') ? v.avatar : '<?= rtrim(site_url('/uploads/avatars'), '/') ?>/' + v.avatar)"
                                             class="w-full h-full object-cover" alt=""
                                             @error="$event.target.style.display='none'; $event.target.nextElementSibling.style.display='flex'">
                                        <span class="w-full h-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white items-center justify-center font-bold text-xs hidden"
                                              x-text="(v.display_name || v.username).charAt(0).toUpperCase()"></span>
                                    </div>
                                </template>
                                <template x-if="!v.avatar">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-xs flex-shrink-0"
                                         x-text="(v.display_name || v.username).charAt(0).toUpperCase()"></div>
                                </template>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ink group-hover:text-brand-600 truncate transition" x-text="v.display_name"></p>
                                    <p class="text-[10px] text-ink-faint truncate">
                                        <span x-text="'@' + v.username"></span>
                                        <span> &bull; </span>
                                        <span x-text="v.time_ago"></span>
                                    </p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-brand-50 text-brand-600 group-hover:bg-brand-500 group-hover:text-white text-[10px] font-bold whitespace-nowrap transition flex-shrink-0">
                                <span>Lihat Akun</span>
                                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                            </span>
                        </a>
                    </template>
                </div>
            </template>

            <div class="pt-2">
                <button type="button" @click="closeStoryViewers()"
                        class="w-full py-2 bg-canvas hover:bg-line/40 text-ink font-bold text-xs rounded-full transition cursor-pointer">
                    Tutup & Lanjutkan Story
                </button>
            </div>
        </div>
    </div>

    <!-- Feed Post Report Modal -->
    <div x-show="reportModal" x-cloak x-transition
         class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4"
         @click.outside="reportModal = false">
        <div class="bg-surface rounded-card border border-line max-w-sm w-full p-6 shadow-lift space-y-4" @click.stop>
            <div class="flex items-center justify-between border-b border-line pb-2.5">
                <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                    <i class="fa-solid fa-flag text-amber-500"></i>
                    <span>Laporkan Postingan</span>
                </h3>
                <button type="button" @click="reportModal = false" class="text-ink-faint hover:text-ink text-base">&times;</button>
            </div>

            <form action="<?= site_url('/reports') ?>" method="post" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="content_type" value="post">
                <input type="hidden" name="content_id" :value="reportPostId">

                <div>
                    <label class="block text-xs font-bold text-ink mb-1.5">Alasan Pelaporan</label>
                    <select name="reason" x-model="reportReason"
                            class="w-full text-xs p-2.5 bg-canvas border border-line rounded-xl text-ink focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="Spam atau Iklan Tidak Pantas">Spam atau Iklan Tidak Pantas</option>
                        <option value="Pelecehan atau Kata-kata Kasar">Pelecehan atau Kata-kata Kasar</option>
                        <option value="Informasi Palsu / Misleading">Informasi Palsu / Misleading</option>
                        <option value="Konten Asusila / Dewasa">Konten Asusila / Dewasa</option>
                        <option value="Lainnya">Alasan Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1.5">Keterangan Tambahan (Opsional)</label>
                    <textarea name="description" x-model="reportDescription" rows="2" placeholder="Jelaskan secara singkat kendala konten ini..."
                              class="w-full text-xs p-2.5 bg-canvas border border-line rounded-xl text-ink focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                    <button type="button" @click="reportModal = false"
                            class="px-4 py-2 rounded-full border border-line text-xs font-bold text-ink-soft hover:bg-canvas transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold shadow-sm transition">
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Instagram-Style Photo Crop Modal (Feed & Story) -->
    <div x-show="cropModal" x-transition x-cloak class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-3 sm:p-4 backdrop-blur-sm" @click.outside="closeCropper()">
        <div class="bg-surface rounded-2xl border border-line p-4 sm:p-6 max-w-2xl w-full shadow-lift space-y-4 flex flex-col max-h-[92vh] overflow-hidden" @click.stop>
            
            <!-- Modal Header -->
            <div class="flex justify-between items-center border-b border-line pb-3">
                <div>
                    <h4 class="font-display font-bold text-base text-ink flex items-center gap-2">
                        <i class="fa-solid fa-crop-simple text-brand-500"></i>
                        <span x-text="cropTargetType === 'story' ? 'Sesuaikan Ukuran Story (Instagram)' : 'Sesuaikan Ukuran Foto (Instagram Feed)'"></span>
                    </h4>
                    <p class="text-[11px] text-ink-soft">Geser dan atur perbesaran foto agar pas dengan format Instagram</p>
                </div>
                <button type="button" @click="closeCropper()" class="text-ink-faint hover:text-ink text-xl cursor-pointer p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Instagram Ratio Selection Pills -->
            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap text-xs">
                <span class="text-[11px] font-bold text-ink-faint mr-1">Pilihan Rasio:</span>
                
                <template x-if="cropTargetType === 'feed'">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="setCropRatio('1:1')"
                                :class="cropRatioLabel === '1:1' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-regular fa-square text-[10px]"></i> 1:1 Persegi
                        </button>
                        <button type="button" @click="setCropRatio('4:5')"
                                :class="cropRatioLabel === '4:5' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-mobile-screen text-[10px]"></i> 4:5 Potret IG
                        </button>
                        <button type="button" @click="setCropRatio('16:9')"
                                :class="cropRatioLabel === '16:9' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-tv text-[10px]"></i> 16:9 Lanskap
                        </button>
                        <button type="button" @click="setCropRatio('free')"
                                :class="cropRatioLabel === 'free' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-expand text-[10px]"></i> Asli (Bebas)
                        </button>
                    </div>
                </template>

                <template x-if="cropTargetType === 'story'">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="setCropRatio('9:16')"
                                :class="cropRatioLabel === '9:16' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-mobile text-[10px]"></i> 9:16 Story Vertikal
                        </button>
                        <button type="button" @click="setCropRatio('1:1')"
                                :class="cropRatioLabel === '1:1' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-regular fa-square text-[10px]"></i> 1:1 Persegi
                        </button>
                        <button type="button" @click="setCropRatio('free')"
                                :class="cropRatioLabel === 'free' ? 'bg-brand-500 text-white border-brand-500 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-300'"
                                class="px-3 py-1.5 rounded-full border text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-expand text-[10px]"></i> Asli (Bebas)
                        </button>
                    </div>
                </template>
            </div>

            <!-- Cropper Viewport Container -->
            <div class="relative bg-slate-900 rounded-xl overflow-hidden flex items-center justify-center min-h-[280px] max-h-[50vh] w-full">
                <template x-if="cropImageSrc">
                    <img id="cropImageTarget" :src="cropImageSrc" alt="Crop Target" class="max-w-full block" style="max-height: 48vh;">
                </template>
            </div>

            <!-- Zoom, Rotate & Tool Controls -->
            <div class="flex items-center justify-between gap-2 border-t border-line pt-3 flex-wrap">
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="zoomCrop(0.1)" class="w-8 h-8 rounded-lg bg-canvas hover:bg-brand-50 text-ink border border-line flex items-center justify-center text-xs cursor-pointer shadow-2xs" title="Perbesar">
                        <i class="fa-solid fa-magnifying-glass-plus"></i>
                    </button>
                    <button type="button" @click="zoomCrop(-0.1)" class="w-8 h-8 rounded-lg bg-canvas hover:bg-brand-50 text-ink border border-line flex items-center justify-center text-xs cursor-pointer shadow-2xs" title="Perkecil">
                        <i class="fa-solid fa-magnifying-glass-minus"></i>
                    </button>
                    <button type="button" @click="rotateCrop(90)" class="w-8 h-8 rounded-lg bg-canvas hover:bg-brand-50 text-ink border border-line flex items-center justify-center text-xs cursor-pointer shadow-2xs" title="Putar 90 Derajat">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                    <button type="button" @click="resetCrop()" class="px-2.5 h-8 rounded-lg bg-canvas hover:bg-brand-50 text-ink-soft hover:text-ink border border-line flex items-center gap-1 text-[11px] font-bold cursor-pointer shadow-2xs" title="Reset">
                        <i class="fa-solid fa-arrow-rotate-left text-[10px]"></i> Reset
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="closeCropper()" class="px-4 py-2 rounded-full border border-line hover:bg-canvas text-xs font-bold text-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="applyCrop()" class="px-5 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold shadow-lift cursor-pointer flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-check text-xs"></i> Terapkan Crop
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
