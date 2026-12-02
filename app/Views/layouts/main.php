<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas text-ink">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'KELANA - Rencana Liburan Terstruktur') ?></title>

    <?= $this->include('partials/head_theme') ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/cropper.min.css') ?>">
    <script src="<?= base_url('assets/js/cropper.min.js') ?>" defer></script>
    <script defer src="<?= base_url('assets/js/alpine.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/htmx.min.js') ?>" defer></script>
    <?= csrf_meta() ?>
</head>
<body class="flex flex-col min-h-full text-ink antialiased bg-canvas selection:bg-brand-600 selection:text-white"
      x-data="{
          toastMsg: '',
          toastType: 'success',
          showToast(msg, type='success') {
              this.toastMsg = msg;
              this.toastType = type;
              setTimeout(() => { this.toastMsg = ''; }, 3500);
          }
      }"
      x-init="<?php if (session()->getFlashdata('message')): ?>showToast(<?= json_encode(session()->getFlashdata('message')) ?>, 'success');<?php elseif (session()->getFlashdata('error')): ?>showToast(<?= json_encode(session()->getFlashdata('error')) ?>, 'error');<?php endif; ?>">

    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <header class="bg-canvas/95 backdrop-blur-md border-b border-line sticky top-0 z-40 transition">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-18 sm:h-20 gap-2 lg:gap-3">
                <div class="flex items-center gap-3 lg:gap-6 min-w-0">
                    <a href="<?= auth()->loggedIn() ? site_url('/dashboard') : site_url('/') ?>"
                       class="flex items-center gap-2 lg:gap-2.5 group shrink-0 py-1">
                        <span class="w-9 h-9 rounded-full bg-brand-600 flex items-center justify-center text-white shadow-soft group-hover:bg-brand-700 transition">
                            <i class="fa-regular fa-compass text-base" aria-hidden="true"></i>
                        </span>
                        <span class="font-display font-extrabold text-xl sm:text-2xl tracking-tight text-ink block leading-none">
                            Kelana
                        </span>
                    </a>

                    <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-0.5 lg:gap-1 text-xs font-semibold text-ink-soft min-w-0">
                        <?php $desktopHomeUrl = auth()->loggedIn() ? site_url('/dashboard') : site_url('/'); ?>
                        <a href="<?= $desktopHomeUrl ?>"
                           <?= (url_is('/') || url_is('dashboard*')) ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= (url_is('/') || url_is('dashboard*')) ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-solid fa-house text-xs" aria-hidden="true"></i>
                            <span>Beranda</span>
                        </a>
                        <a href="<?= site_url('/explore') ?>"
                           <?= (url_is('explore*') || url_is('destinations*')) ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= (url_is('explore*') || url_is('destinations*')) ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-solid fa-compass text-xs" aria-hidden="true"></i>
                            <span>Jelajah</span>
                        </a>
                        <a href="<?= site_url('/trips/new') ?>"
                           <?= url_is('trips/new*') ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= url_is('trips/new*') ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-solid fa-route text-xs" aria-hidden="true"></i>
                            <span>Planner</span>
                        </a>
                        <a href="<?= site_url('/trips') ?>"
                           <?= (url_is('trips') && !url_is('trips/new*') && !url_is('trips/trash*')) ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= (url_is('trips') && !url_is('trips/new*') && !url_is('trips/trash*')) ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-solid fa-clock-rotate-left text-xs" aria-hidden="true"></i>
                            <span>Riwayat</span>
                        </a>
                        <a href="<?= site_url('/feed') ?>"
                           <?= (url_is('feed*') || url_is('posts*')) ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= (url_is('feed*') || url_is('posts*')) ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-regular fa-newspaper text-xs" aria-hidden="true"></i>
                            <span>Feed</span>
                        </a>
                        <a href="<?= site_url('/bookmarks') ?>"
                           <?= url_is('bookmarks*') ? 'aria-current="page"' : '' ?>
                           class="px-2.5 lg:px-3.5 py-2 rounded-full transition flex items-center gap-1.5 min-h-[40px] shrink-0 <?= url_is('bookmarks*') ? 'border border-brand-200 bg-brand-50 text-brand-700 font-bold' : 'hover:text-brand-700 hover:bg-brand-50/60' ?>">
                            <i class="fa-regular fa-bookmark text-xs" aria-hidden="true"></i>
                            <span>Tersimpan</span>
                        </a>

                        <?php if (auth()->loggedIn() && auth()->user()->inGroup('moderator', 'superadmin')): ?>
                            <a href="<?= site_url('/moderator') ?>"
                               <?= url_is('moderator*') ? 'aria-current="page"' : '' ?>
                               class="px-3 py-2 rounded-full text-xs font-bold transition min-h-[40px] flex items-center gap-1.5 <?= url_is('moderator*') ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'text-amber-800 hover:bg-amber-50' ?>">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <span>Mod</span>
                            </a>
                        <?php endif; ?>

                        <?php if (auth()->loggedIn() && auth()->user()->inGroup('superadmin')): ?>
                            <a href="<?= site_url('/admin') ?>"
                               <?= url_is('admin*') ? 'aria-current="page"' : '' ?>
                               class="px-3 py-2 rounded-full text-xs font-bold transition min-h-[40px] flex items-center gap-1.5 <?= url_is('admin*') ? 'bg-ink text-white' : 'text-ink hover:bg-line/60' ?>">
                                <i class="fa-solid fa-crown" aria-hidden="true"></i>
                                <span>Admin</span>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    <?php if (auth()->loggedIn()): ?>
                        <?php
                            $llmService = new \App\Libraries\Llm\LlmService();
                            $quota = $llmService->getQuotaStatus(auth()->id());
                            $notifModel = new \App\Models\NotificationModel();
                            $unreadNotif = $notifModel->getUnreadCount(auth()->id());
                            $dmModel = new \App\Models\MessageModel();
                            $unreadDm = $dmModel->getTotalUnread(auth()->id());
                            $userProfile = model('App\Models\ProfileModel')->getByUserId(auth()->id());
                        ?>

                        <div class="hidden xl:flex items-center gap-1.5 px-3 py-1.5 bg-brand-50 border border-brand-200 rounded-full text-xs font-bold text-brand-700 tabular-nums" title="Sisa kuota generate AI hari ini">
                            <i class="fa-solid fa-bolt text-brand-600 text-[11px]" aria-hidden="true"></i>
                            <span><?= $quota['remaining'] ?>/<?= $quota['quota_limit'] ?> generate</span>
                        </div>

                        <a href="<?= site_url('/messages') ?>"
                           aria-label="Pesan langsung<?= $unreadDm > 0 ? ' (' . $unreadDm . ' belum dibaca)' : '' ?>"
                           class="relative min-w-[44px] min-h-[44px] flex items-center justify-center text-ink-soft hover:text-brand-700 hover:bg-brand-50 rounded-full transition"
                           title="Direct Messages">
                            <i class="fa-regular fa-paper-plane text-base" aria-hidden="true"></i>
                            <?php if ($unreadDm > 0): ?>
                                <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-brand-600 text-white rounded-full text-[10px] flex items-center justify-center font-bold tabular-nums">
                                    <?= $unreadDm > 9 ? '9+' : $unreadDm ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <a href="<?= site_url('/notifications') ?>"
                           aria-label="Notifikasi<?= $unreadNotif > 0 ? ' (' . $unreadNotif . ' belum dibaca)' : '' ?>"
                           class="relative min-w-[44px] min-h-[44px] flex items-center justify-center text-ink-soft hover:text-brand-700 hover:bg-brand-50 rounded-full transition"
                           title="Notifikasi">
                            <i class="fa-regular fa-bell text-base" aria-hidden="true"></i>
                            <?php if ($unreadNotif > 0): ?>
                                <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-danger-500 text-white rounded-full text-[10px] flex items-center justify-center font-bold tabular-nums">
                                    <?= $unreadNotif > 9 ? '9+' : $unreadNotif ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-haspopup="menu"
                                    aria-label="Menu akun <?= esc(auth()->user()->username) ?>"
                                    class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full hover:ring-2 hover:ring-brand-300 transition"
                                    title="<?= esc(auth()->user()->username) ?>">
                                <?php if (! empty($userProfile['avatar'])): ?>
                                    <img src="<?= str_starts_with($userProfile['avatar'], 'http') ? esc($userProfile['avatar']) : site_url('/uploads/avatars/' . $userProfile['avatar']) ?>"
                                         alt="<?= esc(auth()->user()->username) ?>"
                                         width="34" height="34"
                                         class="w-8.5 h-8.5 rounded-full object-cover border border-brand-300"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="w-8.5 h-8.5 rounded-full bg-brand-800 text-white items-center justify-center font-bold text-xs uppercase tracking-tight hidden">
                                         <?= esc(substr(auth()->user()->username ?? 'KK', 0, 2)) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="w-8.5 h-8.5 rounded-full bg-brand-800 text-white flex items-center justify-center font-bold text-xs uppercase tracking-tight">
                                        <?= esc(substr(auth()->user()->username ?? 'KK', 0, 2)) ?>
                                    </span>
                                <?php endif; ?>
                            </button>

                            <div x-show="open" @click.outside="open = false" x-transition x-cloak role="menu"
                                 class="absolute right-0 mt-2 w-56 bg-surface rounded-2xl shadow-lift border border-line py-2 z-50 text-xs">
                                <div class="px-4 py-2.5 border-b border-line">
                                    <p class="text-[11px] font-semibold text-ink-faint uppercase tracking-wider">Akun Terdaftar</p>
                                    <p class="font-bold text-ink truncate mt-0.5"><?= esc(auth()->user()->email) ?></p>
                                </div>
                                <a href="<?= profile_url(auth()->user()->username, (int) auth()->id()) ?>" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-700 transition font-medium">
                                    <i class="fa-regular fa-user w-4 text-brand-600" aria-hidden="true"></i>
                                    <span>Profil Saya</span>
                                </a>
                                <a href="<?= site_url('/bookmarks') ?>" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-700 transition font-medium">
                                    <i class="fa-regular fa-bookmark w-4 text-brand-600" aria-hidden="true"></i>
                                    <span>Tempat Tersimpan</span>
                                </a>
                                <a href="<?= site_url('/profile/edit') ?>" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-700 transition font-medium">
                                    <i class="fa-regular fa-pen-to-square w-4 text-brand-600" aria-hidden="true"></i>
                                    <span>Edit Profil</span>
                                </a>
                                <a href="<?= site_url('/trips/trash') ?>" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-700 transition font-medium">
                                    <i class="fa-regular fa-trash-can w-4 text-ink-faint" aria-hidden="true"></i>
                                    <span>Tempat Sampah</span>
                                </a>
                                <div class="border-t border-line my-1.5"></div>
                                <a href="<?= site_url('/logout') ?>" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2.5 text-danger-500 hover:bg-danger-50 font-bold transition">
                                    <i class="fa-solid fa-arrow-right-from-bracket w-4" aria-hidden="true"></i>
                                    <span>Keluar</span>
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="hidden xl:flex items-center gap-1.5 px-3 py-1.5 bg-brand-50 border border-brand-200 rounded-full text-xs font-semibold text-brand-700 tabular-nums">
                            <i class="fa-solid fa-bolt text-brand-600 text-xs" aria-hidden="true"></i>
                            <span>5/5 generate</span>
                        </div>
                        <a href="<?= site_url('/login') ?>" class="min-h-[44px] flex items-center text-xs font-bold text-ink-soft hover:text-brand-700 transition px-3.5 py-2 rounded-full">Masuk</a>
                        <a href="<?= site_url('/register') ?>" class="min-h-[44px] flex items-center px-5 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-soft transition" title="Daftar Akun Baru">
                            Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        <?php if (session()->getFlashdata('message')): ?>
            <div role="status" class="p-4 rounded-2xl bg-success-50 border border-green-200 text-success-500 text-xs font-semibold flex items-center gap-2.5 shadow-soft mb-4">
                <i class="fa-solid fa-circle-check text-base shrink-0" aria-hidden="true"></i>
                <span><?= esc(session()->getFlashdata('message')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div role="alert" class="p-4 rounded-2xl bg-danger-50 border border-red-200 text-danger-500 text-xs font-semibold flex items-center gap-2.5 shadow-soft mb-4">
                <i class="fa-solid fa-triangle-exclamation text-base shrink-0" aria-hidden="true"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        <?php endif; ?>

        <div x-show="toastMsg" x-transition x-cloak role="status" aria-live="polite"
             class="fixed bottom-24 md:bottom-8 left-1/2 -translate-x-1/2 z-50 px-5 py-3 rounded-full text-white text-xs font-bold shadow-lift flex items-center gap-2 max-w-[90vw]"
             :class="toastType === 'error' ? 'bg-danger-500' : 'bg-ink'">
            <i class="fa-solid shrink-0" aria-hidden="true" :class="toastType === 'error' ? 'fa-circle-exclamation text-white' : 'fa-circle-check text-brand-400'"></i>
            <span x-text="toastMsg"></span>
        </div>
    </div>

    <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full pb-32 md:pb-12 outline-none">
        <?= $this->renderSection('content') ?>
    </main>

    <nav aria-label="Navigasi seluler"
         class="md:hidden fixed bottom-3 inset-x-3 max-w-md mx-auto z-40 bg-surface rounded-3xl border border-line shadow-lift px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))] flex justify-around items-center text-[11px] font-semibold text-ink-soft">
        <?php if (auth()->loggedIn()): ?>
            <a href="<?= site_url('/dashboard') ?>"
               <?= url_is('dashboard*') ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= url_is('dashboard*') ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-house text-sm" aria-hidden="true"></i>
                <span>Beranda</span>
            </a>
            <a href="<?= site_url('/explore') ?>"
               <?= (url_is('explore*') || url_is('destinations*')) ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= (url_is('explore*') || url_is('destinations*')) ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-compass text-sm" aria-hidden="true"></i>
                <span>Jelajah</span>
            </a>
            <a href="<?= site_url('/trips/new') ?>"
               <?= url_is('trips/new*') ? 'aria-current="page"' : '' ?>
               class="min-w-[56px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= url_is('trips/new*') ? 'text-brand-700 font-bold' : 'hover:text-brand-700' ?>">
                <span class="w-9 h-9 rounded-full bg-brand-600 text-white flex items-center justify-center -mt-4 shadow-soft">
                    <i class="fa-solid fa-plus text-sm" aria-hidden="true"></i>
                </span>
                <span>Planner</span>
            </a>
            <a href="<?= site_url('/trips') ?>"
               <?= (url_is('trips') && !url_is('trips/new*')) ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= (url_is('trips') && !url_is('trips/new*')) ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-map-location-dot text-sm" aria-hidden="true"></i>
                <span>Riwayat</span>
            </a>
            <a href="<?= site_url('/feed') ?>"
               <?= (url_is('feed*') || url_is('posts*')) ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= (url_is('feed*') || url_is('posts*')) ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-regular fa-newspaper text-sm" aria-hidden="true"></i>
                <span>Feed</span>
            </a>
        <?php else: ?>
            <a href="<?= site_url('/') ?>"
               <?= url_is('/') ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= url_is('/') ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-house text-sm" aria-hidden="true"></i>
                <span>Beranda</span>
            </a>
            <a href="<?= site_url('/explore') ?>"
               <?= (url_is('explore*') || url_is('destinations*')) ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= (url_is('explore*') || url_is('destinations*')) ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-compass text-sm" aria-hidden="true"></i>
                <span>Jelajah</span>
            </a>
            <a href="<?= site_url('/trips/new') ?>"
               <?= url_is('trips/new*') ? 'aria-current="page"' : '' ?>
               class="min-w-[56px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= url_is('trips/new*') ? 'text-brand-700 font-bold' : 'hover:text-brand-700' ?>">
                <span class="w-9 h-9 rounded-full bg-brand-600 text-white flex items-center justify-center -mt-4 shadow-soft">
                    <i class="fa-solid fa-plus text-sm" aria-hidden="true"></i>
                </span>
                <span>Planner</span>
            </a>
            <a href="<?= site_url('/feed') ?>"
               <?= (url_is('feed*') || url_is('posts*')) ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= (url_is('feed*') || url_is('posts*')) ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-regular fa-newspaper text-sm" aria-hidden="true"></i>
                <span>Feed</span>
            </a>
            <a href="<?= site_url('/login') ?>"
               <?= url_is('login*') ? 'aria-current="page"' : '' ?>
               class="min-w-[52px] min-h-[44px] px-2 py-1 rounded-2xl flex flex-col items-center justify-center gap-0.5 transition <?= url_is('login*') ? 'text-brand-700 bg-brand-50 font-bold' : 'hover:text-brand-700' ?>">
                <i class="fa-solid fa-arrow-right-to-bracket text-sm" aria-hidden="true"></i>
                <span>Masuk</span>
            </a>
        <?php endif; ?>
    </nav>

    <footer class="bg-surface border-t border-line mt-auto pt-14 pb-28 md:pb-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row justify-between gap-10 lg:gap-16">
                <div class="max-w-sm space-y-3.5">
                    <a href="<?= auth()->loggedIn() ? site_url('/dashboard') : site_url('/') ?>" class="inline-flex items-center gap-2.5 group">
                        <span class="w-8 h-8 rounded-full bg-brand-600 flex items-center justify-center text-white group-hover:bg-brand-700 transition">
                            <i class="fa-regular fa-compass text-sm" aria-hidden="true"></i>
                        </span>
                        <span class="font-display font-black text-xl tracking-tight text-ink">
                            Kelana
                        </span>
                    </a>

                    <p class="text-ink-soft text-sm leading-relaxed">
                        Perencana liburan Indonesia untuk menyusun itinerary per jam, daftar bawaan, rencana cadangan cuaca, dan estimasi anggaran terukur.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-8 sm:gap-12 text-sm">
                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-ink text-sm">Perencana</h3>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/trips/new') ?>" class="hover:text-brand-700 transition">Buat Trip Baru</a></li>
                            <li><a href="<?= site_url('/explore') ?>" class="hover:text-brand-700 transition">Jelajah Destinasi</a></li>
                            <li><a href="<?= site_url('/trips') ?>" class="hover:text-brand-700 transition">Riwayat Liburan</a></li>
                            <li><a href="<?= site_url('/bookmarks') ?>" class="hover:text-brand-700 transition">Tempat Tersimpan</a></li>
                        </ul>
                    </div>

                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-ink text-sm">Komunitas</h3>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/feed') ?>" class="hover:text-brand-700 transition">Feed &amp; Cerita</a></li>
                            <li><a href="<?= site_url('/messages') ?>" class="hover:text-brand-700 transition">Obrolan Langsung</a></li>
                            <li><a href="<?= auth()->loggedIn() ? profile_url(auth()->user()->username, (int) auth()->id()) : site_url('/login') ?>" class="hover:text-brand-700 transition">Profil Saya</a></li>
                            <li><a href="<?= site_url('/notifications') ?>" class="hover:text-brand-700 transition">Notifikasi</a></li>
                        </ul>
                    </div>

                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-ink text-sm">Informasi</h3>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/explore') ?>" class="hover:text-brand-700 transition">Prakiraan Cuaca BMKG</a></li>
                            <li><a href="<?= site_url('/trips/trash') ?>" class="hover:text-brand-700 transition">Tempat Sampah Trip</a></li>
                            <li><a href="<?= site_url('/terms') ?>" class="hover:text-brand-700 transition">Syarat &amp; Ketentuan</a></li>
                            <li><a href="<?= site_url('/privacy') ?>" class="hover:text-brand-700 transition">Kebijakan Privasi</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="border-t border-line mt-10 pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-ink-soft">
                <p>&copy; <?= date('Y') ?> KELANA</p>

                <div class="flex items-center gap-6">
                    <a href="<?= site_url('/terms') ?>" class="hover:text-ink transition py-1">Syarat &amp; Ketentuan</a>
                    <a href="<?= site_url('/privacy') ?>" class="hover:text-ink transition py-1">Kebijakan Privasi</a>
                </div>
            </div>
        </div>
    </footer>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
