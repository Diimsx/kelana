<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas text-ink">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'KELANA - Rencana Liburan Cerdas Berbasis AI') ?></title>
    
    <!-- Google Web Fonts: Bricolage Grotesque (Display) & Plus Jakarta Sans (Body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <!-- Font Awesome Icons (Local Webfonts & CDN Fallback) -->
    <link rel="stylesheet" href="<?= base_url('assets/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="<?= base_url('assets/js/tailwind.js') ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        canvas: '#fffaf5',
                        surface: '#ffffff',
                        ink: '#26170e',
                        'ink-soft': '#6e5a4c',
                        'ink-faint': '#a8958a',
                        line: '#f5e6d8',
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f97316', // Primary Action & Accent
                            600: '#ea580c', // Hover
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12',
                        },
                        success: {
                            50: '#ecfdf3',
                            500: '#15803d',
                        },
                        warning: {
                            50: '#fffbeb',
                            500: '#b45309',
                        },
                        danger: {
                            50: '#fef2f2',
                            500: '#dc2626',
                        }
                    },
                    fontFamily: {
                        display: ['"Bricolage Grotesque"', 'sans-serif'],
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    borderRadius: {
                        card: '1.75rem',
                        field: '1rem',
                    },
                    boxShadow: {
                        soft: '0 1px 2px rgb(124 45 18 / 0.04), 0 10px 30px -12px rgb(124 45 18 / 0.14)',
                        lift: '0 2px 6px rgb(124 45 18 / 0.06), 0 22px 44px -18px rgb(234 88 12 / 0.45)',
                        glow: '0 0 0 4px rgb(249 115 22 / 0.2)',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #fffaf5; }
        h1, h2, h3, .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
        [x-cloak] { display: none !important; }
        
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        .animate-float { animation: floatSlow 5s ease-in-out infinite; }
        
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        .animate-shimmer {
            background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }
    </style>
    <link rel="stylesheet" href="<?= base_url('assets/css/cropper.min.css') ?>">
    <script src="<?= base_url('assets/js/cropper.min.js') ?>"></script>
    <script defer src="<?= base_url('assets/js/alpine.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/htmx.min.js') ?>"></script>
    <?= csrf_meta() ?>
</head>
<body class="flex flex-col min-h-full text-ink antialiased bg-canvas selection:bg-brand-500 selection:text-white"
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

    <!-- Top Navigation Bar -->
    <header class="bg-canvas/90 backdrop-blur-md border-b border-line sticky top-0 z-40 transition shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Brand Logo (Compass inside orange circle matching Figma) -->
                <div class="flex items-center space-x-8">
                    <a href="<?= auth()->loggedIn() ? site_url('/dashboard') : site_url('/') ?>" class="flex items-center space-x-2.5 group">
                        <div class="w-9 h-9 rounded-full bg-brand-500 flex items-center justify-center text-white shadow-soft group-hover:scale-105 transition">
                            <i class="fa-regular fa-compass text-base"></i>
                        </div>
                        <span class="font-display font-extrabold text-2xl tracking-tight text-ink block leading-none">
                            Kelana<span class="sr-only">KELANA</span>
                        </span>
                    </a>

                    <!-- Desktop Nav Links Matching Figma -->
                    <nav class="hidden md:flex items-center space-x-1.5 text-xs font-semibold text-ink-soft">
                        <?php $desktopHomeUrl = auth()->loggedIn() ? site_url('/dashboard') : site_url('/'); ?>
                        <a href="<?= $desktopHomeUrl ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= (url_is('/') || url_is('dashboard*')) ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-solid fa-house text-xs"></i>
                            <span>Beranda</span>
                        </a>
                        <a href="<?= site_url('/explore') ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= url_is('explore*') || url_is('destinations*') ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-solid fa-compass text-xs"></i>
                            <span>Jelajah</span>
                        </a>
                        <a href="<?= site_url('/trips/new') ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= url_is('trips/new*') ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                            <span>Planner</span>
                        </a>
                        <a href="<?= site_url('/trips') ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= url_is('trips') && !url_is('trips/new*') && !url_is('trips/trash*') ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                            <span>Riwayat</span>
                        </a>
                        <a href="<?= site_url('/feed') ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= url_is('feed*') || url_is('posts*') ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-regular fa-newspaper text-xs"></i>
                            <span>Feed</span>
                        </a>
                        <a href="<?= site_url('/bookmarks') ?>" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= url_is('bookmarks*') ? 'border border-brand-200/80 bg-brand-50 text-brand-700 font-bold shadow-2xs' : 'hover:text-brand-600 hover:bg-brand-50/50' ?>">
                            <i class="fa-regular fa-bookmark text-xs"></i>
                            <span>Tersimpan</span>
                        </a>

                        <?php if (auth()->loggedIn() && auth()->user()->inGroup('moderator', 'superadmin')): ?>
                            <a href="<?= site_url('/moderator') ?>" class="px-3 py-1.5 rounded-full text-xs font-bold transition <?= url_is('moderator*') ? 'bg-amber-100 text-amber-900' : 'text-amber-700 hover:bg-amber-50' ?>">
                                <i class="fa-solid fa-shield-halved mr-1"></i> Mod
                            </a>
                        <?php endif; ?>

                        <?php if (auth()->loggedIn() && auth()->user()->inGroup('superadmin')): ?>
                            <a href="<?= site_url('/admin') ?>" class="px-3 py-1.5 rounded-full text-xs font-bold transition <?= url_is('admin*') ? 'bg-purple-100 text-purple-900' : 'text-purple-700 hover:bg-purple-50' ?>">
                                <i class="fa-solid fa-crown mr-1"></i> Admin
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>

                <!-- Right Side: Quota Badge, Messages, Notifications, Profile Menu -->
                <div class="flex items-center space-x-3">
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

                        <!-- Quota Pill (Figma style: ⚡ 4/5 generate) -->
                        <div class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 bg-brand-50/60 border border-brand-200/60 rounded-full text-xs font-bold text-brand-700" title="Sisa kuota generate AI hari ini">
                            <i class="fa-solid fa-bolt text-brand-500 text-[11px]"></i>
                            <span><?= $quota['remaining'] ?>/<?= $quota['quota_limit'] ?> generate</span>
                        </div>

                        <!-- Direct Message Icon -->
                        <a href="<?= site_url('/messages') ?>" class="relative p-2 text-ink-soft hover:text-brand-600 hover:bg-brand-50 rounded-full transition" title="Direct Messages">
                            <i class="fa-regular fa-paper-plane text-base"></i>
                            <?php if ($unreadDm > 0): ?>
                                <span class="absolute top-0.5 right-0.5 w-4 h-4 bg-brand-500 text-white rounded-full text-[10px] flex items-center justify-center font-bold shadow-sm">
                                    <?= $unreadDm > 9 ? '9+' : $unreadDm ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <!-- Notifications Icon -->
                        <a href="<?= site_url('/notifications') ?>" class="relative p-2 text-ink-soft hover:text-brand-600 hover:bg-brand-50 rounded-full transition" title="Notifikasi">
                            <i class="fa-regular fa-bell text-base"></i>
                            <?php if ($unreadNotif > 0): ?>
                                <span class="absolute top-0.5 right-0.5 w-4 h-4 bg-danger-500 text-white rounded-full text-[10px] flex items-center justify-center font-bold shadow-sm">
                                    <?= $unreadNotif > 9 ? '9+' : $unreadNotif ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <!-- User Profile Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center gap-2 p-0.5 rounded-full hover:ring-2 hover:ring-brand-200 transition focus:outline-none cursor-pointer" title="<?= esc(auth()->user()->username) ?>">
                                <?php if (! empty($userProfile['avatar'])): ?>
                                    <img src="<?= str_starts_with($userProfile['avatar'], 'http') ? esc($userProfile['avatar']) : site_url('/uploads/avatars/' . $userProfile['avatar']) ?>"
                                         alt="<?= esc(auth()->user()->username) ?>"
                                         class="w-8 h-8 rounded-full object-cover border border-brand-300 shadow-soft"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="w-8 h-8 rounded-full bg-[#9c4a24] text-white items-center justify-center font-bold text-xs shadow-soft uppercase tracking-tight hidden">
                                         <?= esc(substr(auth()->user()->username ?? 'KK', 0, 2)) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-full bg-[#9c4a24] text-white flex items-center justify-center font-bold text-xs shadow-soft uppercase tracking-tight">
                                        <?= esc(substr(auth()->user()->username ?? 'KK', 0, 2)) ?>
                                    </span>
                                <?php endif; ?>
                            </button>

                            <div x-show="open" @click.outside="open = false" x-transition x-cloak
                                 class="absolute right-0 mt-2 w-52 bg-surface rounded-2xl shadow-lift border border-line py-2 z-50 text-xs">
                                <div class="px-4 py-2.5 border-b border-line">
                                    <p class="text-[10px] font-semibold text-ink-faint uppercase tracking-wider">Akun Terdaftar</p>
                                    <p class="font-bold text-ink truncate"><?= esc(auth()->user()->email) ?></p>
                                </div>
                                <a href="<?= profile_url(auth()->user()->username, (int) auth()->id()) ?>" class="block px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-600 transition font-medium">
                                    <i class="fa-regular fa-user mr-2 text-brand-500"></i> Profil Saya
                                </a>
                                <a href="<?= site_url('/bookmarks') ?>" class="block px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-600 transition font-medium">
                                    <i class="fa-regular fa-bookmark mr-2 text-brand-500"></i> Tempat Tersimpan
                                </a>
                                <a href="<?= site_url('/profile/edit') ?>" class="block px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-600 transition font-medium">
                                    <i class="fa-regular fa-pen-to-square mr-2 text-brand-500"></i> Edit Profil
                                </a>
                                <a href="<?= site_url('/trips/trash') ?>" class="block px-4 py-2.5 text-ink hover:bg-brand-50 hover:text-brand-600 transition font-medium">
                                    <i class="fa-regular fa-trash-can mr-2 text-ink-faint"></i> Tempat Sampah
                                </a>
                                <div class="border-t border-line my-1.5"></div>
                                <a href="<?= site_url('/logout') ?>" class="block px-4 py-2 text-danger-500 hover:bg-danger-50 font-bold transition">
                                    <i class="fa-solid fa-arrow-right-from-bracket mr-2"></i> Keluar
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Figma style 5/5 generate preview & login for guests -->
                        <div class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 bg-brand-50/60 border border-brand-200/60 rounded-full text-xs font-semibold text-brand-700">
                            <i class="fa-solid fa-bolt text-brand-500 text-xs"></i>
                            <span>5/5 generate</span>
                        </div>
                        <a href="<?= site_url('/login') ?>" class="text-xs font-bold text-ink-soft hover:text-brand-600 transition px-3.5 py-2">Masuk</a>
                        <a href="<?= site_url('/register') ?>" class="px-4 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs shadow-soft transition" title="Daftar Akun Baru">
                            Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Global Toast / Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        <?php if (session()->getFlashdata('message')): ?>
            <div class="p-4 rounded-2xl bg-brand-50 border border-brand-200 text-brand-800 text-xs font-semibold flex items-center justify-between shadow-soft mb-4">
                <div class="flex items-center space-x-2.5">
                    <i class="fa-solid fa-circle-check text-brand-500 text-base"></i>
                    <span><?= esc(session()->getFlashdata('message')) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="p-4 rounded-2xl bg-danger-50 border border-danger-500/20 text-danger-500 text-xs font-semibold flex items-center justify-between shadow-soft mb-4">
                <div class="flex items-center space-x-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-danger-500 text-base"></i>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Alpine Toast Container -->
        <div x-show="toastMsg" x-transition x-cloak
             class="fixed bottom-24 sm:bottom-8 left-1/2 -translate-x-1/2 z-50 px-5 py-3 rounded-full text-white text-xs font-bold shadow-lift flex items-center gap-2"
             :class="toastType === 'error' ? 'bg-danger-500' : 'bg-ink'">
            <i class="fa-solid" :class="toastType === 'error' ? 'fa-circle-exclamation text-white' : 'fa-circle-check text-brand-400'"></i>
            <span x-text="toastMsg"></span>
        </div>
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full pb-28 md:pb-12">
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Mobile Floating Bottom Navigation Bar -->
    <div class="md:hidden fixed bottom-4 inset-x-4 max-w-md mx-auto z-40 bg-surface/95 backdrop-blur-md rounded-full border border-line shadow-lift px-5 py-2.5 flex justify-between items-center text-xs font-bold text-ink-soft">
        <?php if (auth()->loggedIn()): ?>
            <a href="<?= site_url('/dashboard') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('dashboard*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-house text-sm"></i>
                <span class="text-[9px]">Beranda</span>
            </a>
            <a href="<?= site_url('/explore') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('explore*') || url_is('destinations*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-compass text-sm"></i>
                <span class="text-[9px]">Jelajah</span>
            </a>
            <a href="<?= site_url('/trips/new') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('trips/new*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <div class="w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center -mt-4 shadow-lift">
                    <i class="fa-solid fa-plus text-sm"></i>
                </div>
                <span class="text-[9px]">Planner</span>
            </a>
            <a href="<?= site_url('/trips') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('trips') && !url_is('trips/new*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-map-location-dot text-sm"></i>
                <span class="text-[9px]">Riwayat</span>
            </a>
            <a href="<?= site_url('/feed') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('feed*') || url_is('posts*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-regular fa-newspaper text-sm"></i>
                <span class="text-[9px]">Feed</span>
            </a>
        <?php else: ?>
            <a href="<?= site_url('/') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('/') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-house text-sm"></i>
                <span class="text-[9px]">Beranda</span>
            </a>
            <a href="<?= site_url('/explore') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('explore*') || url_is('destinations*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-compass text-sm"></i>
                <span class="text-[9px]">Jelajah</span>
            </a>
            <a href="<?= site_url('/trips/new') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('trips/new*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <div class="w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center -mt-4 shadow-lift">
                    <i class="fa-solid fa-plus text-sm"></i>
                </div>
                <span class="text-[9px]">Planner</span>
            </a>
            <a href="<?= site_url('/feed') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('feed*') || url_is('posts*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-regular fa-newspaper text-sm"></i>
                <span class="text-[9px]">Feed</span>
            </a>
            <a href="<?= site_url('/login') ?>" class="flex flex-col items-center gap-0.5 <?= url_is('login*') ? 'text-brand-500' : 'hover:text-brand-500' ?>">
                <i class="fa-solid fa-arrow-right-to-bracket text-sm"></i>
                <span class="text-[9px]">Masuk</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Footer (Shadcn UI Blocks Minimalist Style) -->
    <footer class="bg-surface border-t border-line mt-auto pt-16 pb-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row justify-between gap-10 lg:gap-16">
                <!-- Left Column: Brand, Description & Social Icons -->
                <div class="max-w-sm space-y-4">
                    <a href="<?= site_url('/') ?>" class="inline-flex items-center gap-2.5 group">
                        <div class="w-8 h-8 rounded-lg bg-ink flex items-center justify-center text-white shadow-xs group-hover:bg-brand-600 transition">
                            <i class="fa-regular fa-compass text-sm"></i>
                        </div>
                        <span class="font-display font-black text-xl tracking-tight text-ink">
                            Kelana.id
                        </span>
                    </a>

                    <p class="text-ink-soft text-sm leading-relaxed">
                        Platform perencana liburan cerdas berbasis AI untuk menjelajahi keindahan, ragam budaya, dan kuliner autentik Indonesia.
                    </p>

                    <!-- Social Icons Row (Instagram, Facebook, Twitter/X, LinkedIn) -->
                    <div class="flex items-center gap-4 pt-1 text-ink-soft text-base">
                        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition" aria-label="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition" aria-label="Facebook">
                            <i class="fa-brands fa-facebook"></i>
                        </a>
                        <a href="https://twitter.com" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition" aria-label="Twitter">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition" aria-label="LinkedIn">
                            <i class="fa-brands fa-linkedin"></i>
                        </a>
                    </div>
                </div>

                <!-- Right Columns: Fitur, Komunitas, Info (Disesuaikan dengan Fitur Nyata KELANA) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-8 sm:gap-12 lg:gap-16 text-sm">
                    <!-- Column 1: Perencana Liburan -->
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-ink text-sm">Perencana</h4>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/trips/new') ?>" class="hover:text-brand-600 transition">Buat Trip Baru</a></li>
                            <li><a href="<?= site_url('/explore') ?>" class="hover:text-brand-600 transition">Jelajah Destinasi</a></li>
                            <li><a href="<?= site_url('/trips') ?>" class="hover:text-brand-600 transition">Riwayat Liburan</a></li>
                            <li><a href="<?= site_url('/bookmarks') ?>" class="hover:text-brand-600 transition">Tempat Tersimpan</a></li>
                        </ul>
                    </div>

                    <!-- Column 2: Komunitas -->
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-ink text-sm">Komunitas</h4>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/feed') ?>" class="hover:text-brand-600 transition">Feed & Cerita</a></li>
                            <li><a href="<?= site_url('/messages') ?>" class="hover:text-brand-600 transition">Obrolan Langsung</a></li>
                            <li><a href="<?= auth()->loggedIn() ? profile_url(auth()->user()->username, (int) auth()->id()) : site_url('/login') ?>" class="hover:text-brand-600 transition">Profil Saya</a></li>
                            <li><a href="<?= site_url('/notifications') ?>" class="hover:text-brand-600 transition">Notifikasi</a></li>
                        </ul>
                    </div>

                    <!-- Column 3: Integrasi & Bantuan -->
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-ink text-sm">Layanan & Info</h4>
                        <ul class="space-y-2.5 text-ink-soft text-xs sm:text-sm">
                            <li><a href="<?= site_url('/explore') ?>" class="hover:text-brand-600 transition">Prakiraan Cuaca BMKG</a></li>
                            <li><a href="<?= site_url('/explore') ?>" class="hover:text-brand-600 transition">Panduan Objek Wisata</a></li>
                            <li><a href="<?= site_url('/trips/new') ?>" class="hover:text-brand-600 transition">Kuota Generate AI</a></li>
                            <li><a href="<?= site_url('/trips/trash') ?>" class="hover:text-brand-600 transition">Tempat Sampah Trip</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Divider Line & Bottom Bar -->
            <div class="border-t border-line/80 mt-12 pt-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-ink-soft">
                <p>&copy; <?= date('Y') ?> Kelana.id. All rights reserved.</p>

                <div class="flex items-center gap-6">
                    <a href="<?= site_url('/') ?>#terms" class="hover:text-ink transition">Terms and Conditions</a>
                    <a href="<?= site_url('/') ?>#privacy" class="hover:text-ink transition">Privacy Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
