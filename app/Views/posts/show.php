<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $destPhoto = ($snapshot && !empty($snapshot['trip']['destination']))
        ? \Config\Destinations::getPhoto($snapshot['trip']['destination'])
        : null;
?>

<div class="max-w-2xl mx-auto space-y-6" x-data="{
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
    copyLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        });
    },
    copied: false
}">
    <a href="<?= site_url('/feed') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1.5 transition">
        <i class="fa-solid fa-arrow-left text-[11px]"></i>
        <span>Kembali ke Feed Komunitas</span>
    </a>

    <!-- Post Card -->
    <div class="bg-surface rounded-card border border-line shadow-soft overflow-hidden">
        <div class="p-6 flex justify-between items-center border-b border-line/60">
            <a href="<?= site_url('/u/' . $post['username']) ?>" class="flex items-center gap-3 group">
                <?php $postAvatar = avatar_url($post['avatar'] ?? null); ?>
                <?php if (! empty($postAvatar)): ?>
                    <img src="<?= esc($postAvatar) ?>" alt="" class="w-10 h-10 rounded-full object-cover border border-brand-200 shadow-soft flex-shrink-0"
                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft" style="display: none;">
                        <?= strtoupper(substr($post['username'], 0, 1)) ?>
                    </span>
                <?php else: ?>
                    <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft">
                        <?= strtoupper(substr($post['username'], 0, 1)) ?>
                    </span>
                <?php endif; ?>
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

        <?php
            $media = $post['media'] ?? [];
            if (empty($media) && ! empty($post['photo'])) {
                $media = [['media_path' => $post['photo'], 'media_type' => 'image']];
            }
        ?>
        <?php if (! empty($media)): ?>
            <?php if (count($media) === 1): ?>
                <?php $m = $media[0]; ?>
                <div class="bg-canvas max-h-[36rem] overflow-hidden flex items-center justify-center border-y border-line">
                    <?php if ($m['media_type'] === 'video'): ?>
                        <video src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" controls playsinline preload="metadata" class="w-full max-h-[36rem] object-contain bg-black"></video>
                    <?php else: ?>
                        <img src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" alt="Foto Post" class="w-full object-cover">
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Carousel -->
                <div class="relative border-y border-line" x-data="{ slide: 0, total: <?= count($media) ?> }">
                    <div class="overflow-hidden">
                        <div class="flex transition-transform duration-300 ease-out" :style="'transform: translateX(-' + (slide * 100) + '%)'">
                            <?php foreach ($media as $m): ?>
                                <div class="w-full flex-shrink-0 bg-canvas flex items-center justify-center max-h-[36rem]">
                                    <?php if ($m['media_type'] === 'video'): ?>
                                        <video src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" controls playsinline preload="metadata" class="w-full max-h-[36rem] object-contain bg-black"></video>
                                    <?php else: ?>
                                        <img src="<?= site_url('/uploads/posts/' . $m['media_path']) ?>" alt="Foto" class="w-full max-h-[36rem] object-cover cursor-pointer" @click="window.open('<?= site_url('/uploads/posts/' . $m['media_path']) ?>', '_blank')">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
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

        <?php if ($snapshot && ! empty($snapshot['trip'])): ?>
            <div class="relative mx-6 mb-6 rounded-2xl overflow-hidden border border-brand-200/80 shadow-soft">
                <?php if ($destPhoto): ?>
                    <div class="relative h-28 overflow-hidden">
                        <img src="<?= base_url(esc($destPhoto)) ?>" alt="<?= esc($snapshot['trip']['destination']) ?>" class="w-full h-full object-cover">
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

        <!-- Action Bar: Like, Comment, Share, Report -->
        <?php
            $isLiked = false;
            $likesCount = 0;
            $commentsCount = count($comments);
            $viewerId = auth()->id();
            // Check if already liked
            $likeModel = model('App\Models\LikeModel');
            if ($likeModel) {
                $isLiked = (bool) $likeModel->where('post_id', $post['id'])->where('user_id', $viewerId)->countAllResults();
                $likesCount = $likeModel->where('post_id', $post['id'])->countAllResults();
            }
        ?>
        <div class="px-6 py-4 border-t border-line flex items-center justify-between text-xs text-ink-soft">
            <div class="flex items-center gap-6">
                <!-- Like Button -->
                <button type="button" @click="likePost(<?= $post['id'] ?>, $el)"
                        class="flex items-center gap-1.5 hover:text-rose-500 transition font-bold">
                    <i class="<?= $isLiked ? 'fa-solid text-rose-500' : 'fa-regular text-ink-soft' ?> fa-heart text-base transition transform"></i>
                    <span class="like-count"><?= $likesCount ?></span>
                </button>

                <!-- Comments Count -->
                <span class="flex items-center gap-1.5 font-bold">
                    <i class="fa-regular fa-comment text-base text-ink-soft"></i>
                    <span><?= $commentsCount ?> Komentar</span>
                </span>

                <!-- Share / Copy Link -->
                <button type="button" @click="copyLink()"
                        class="flex items-center gap-1.5 hover:text-brand-600 transition font-bold"
                        :title="copied ? 'Tautan disalin!' : 'Salin tautan'">
                    <i class="fa-regular fa-share-from-square text-base"></i>
                    <span x-text="copied ? 'Tersalin!' : 'Bagikan'"></span>
                </button>
            </div>

            <!-- Report Button -->
            <form action="<?= site_url('/reports') ?>" method="post"
                  onsubmit="let r = prompt('Alasan melaporkan konten ini:'); if(!r) return false; this.reason.value = r;">
                <?= csrf_field() ?>
                <input type="hidden" name="content_type" value="post">
                <input type="hidden" name="content_id" value="<?= $post['id'] ?>">
                <input type="hidden" name="reason" value="">
                <button type="submit" class="text-ink-faint hover:text-amber-600 text-[11px] flex items-center gap-1" title="Laporkan Post">
                    <i class="fa-regular fa-flag"></i> Laporkan
                </button>
            </form>
        </div>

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
