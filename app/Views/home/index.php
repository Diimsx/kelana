<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-24 py-6" x-data="{
    destinations: ['Yogyakarta', 'Bali', 'Labuan Bajo', 'Bandung', 'Raja Ampat', 'Lombok', 'Danau Toba', 'Malang'],
    currentDestIdx: 0,
    init() {
        setInterval(() => {
            this.currentDestIdx = (this.currentDestIdx + 1) % this.destinations.length;
        }, 2500);
    }
}">

    <!-- 1. Hero Section (Figma Spec: 2-Column with Floating Context Cards & Warm Backdrop) -->
    <div class="relative -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 overflow-hidden pt-2 pb-6">
        <!-- Subtle Ambient Glow & Matrix Dotted Backdrop from Figma -->
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(#ecdcd0_1.2px,transparent_1.2px)] [background-size:24px_24px] [mask-image:radial-gradient(ellipse_70%_60%_at_65%_40%,#000_60%,transparent_100%)] opacity-60"></div>
        <div class="absolute top-2 right-4 sm:right-12 w-[540px] h-[500px] bg-gradient-to-bl from-orange-200/40 via-brand-200/25 to-transparent rounded-full blur-3xl -z-10 pointer-events-none"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center pt-4 lg:pt-8">
            
            <!-- Left: Copy & Actions Matching Figma Spec -->
            <div class="lg:col-span-6 space-y-6">
                <!-- Eyebrow Badge: ✨ Itinerary AI · 5 generate gratis per hari -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-50/70 border border-brand-200/80 text-brand-700 text-xs font-semibold shadow-2xs">
                    <i class="fa-solid fa-wand-magic-sparkles text-[11px] text-brand-500"></i>
                    <span>Itinerary AI &bull; 5 generate gratis per hari</span>
                </div>

                <!-- Headline: Liburan ke [Destinasi with brush highlight] tanpa ribet. -->
                <h1 class="font-display font-extrabold text-5xl sm:text-6xl lg:text-7xl tracking-tight leading-[1.08] text-[#2c201a]">
                    Liburan ke<br>
                    <span class="relative inline-block text-brand-500">
                        <span x-text="destinations[currentDestIdx]" class="relative z-10 transition-all duration-500">Yogyakarta</span>
                        <!-- Hand-drawn brush highlight backing matching Figma -->
                        <svg class="absolute -bottom-1 -left-2 -right-2 w-[calc(100%+16px)] h-4 sm:h-5 text-brand-300/80 -z-0" viewBox="0 0 100 20" preserveAspectRatio="none">
                            <path d="M2,14 C25,5 75,4 98,12 C75,18 28,17 4,15" fill="currentColor"/>
                        </svg>
                    </span><br>
                    tanpa ribet.
                </h1>

                <!-- Subtitle matching exact Figma wording -->
                <p class="text-base sm:text-lg text-ink-soft max-w-lg leading-relaxed font-normal">
                    Masukkan destinasi, tanggal, budget, dan filter, Kelana menyusun itinerary per jam, rencana cadangan, daftar bawaan, dan estimasi biaya dalam hitungan detik.
                </p>

                <!-- Actions -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
                    <a href="<?= site_url('/trips/new') ?>" 
                       class="px-7 py-3.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-sm rounded-full shadow-lift transition transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles text-sm"></i>
                        <span>Mulai Planning Sekarang</span>
                    </a>
                    <a href="#destinasi" 
                       class="px-6 py-3.5 bg-white/80 hover:bg-white text-ink-soft hover:text-ink font-semibold text-sm rounded-full border border-line shadow-soft transition flex items-center justify-center gap-2">
                        <span>Lihat Destinasi</span>
                        <i class="fa-solid fa-arrow-down text-xs text-ink-faint"></i>
                    </a>
                </div>
            </div>

            <!-- Right: Figma Floating Interactive Composition -->
            <div class="lg:col-span-6 relative">
                <div class="relative w-full max-w-[480px] h-[440px] sm:h-[480px] mx-auto select-none">
                    
                    <!-- Dashed Orbit Path SVG & Airplane -->
                    <svg class="absolute inset-0 w-full h-full pointer-events-none -z-0" viewBox="0 0 480 440" fill="none">
                        <path d="M 60,110 C 160,30 360,20 420,130 C 470,220 410,340 260,370 C 140,390 60,320 80,240" 
                              stroke="#fed7aa" stroke-width="1.5" stroke-dasharray="4 6"/>
                    </svg>

                    <!-- Airplane Marker on Orbit Path -->
                    <div class="absolute top-10 right-28 w-8 h-8 rounded-full bg-white shadow-soft border border-orange-100 flex items-center justify-center z-20">
                        <i class="fa-solid fa-plane text-brand-500 text-xs rotate-45"></i>
                    </div>

                    <!-- Card 1: Wayag, Raja Ampat Photo Card (Top Left) -->
                    <div class="absolute top-4 left-2 sm:left-4 w-44 sm:w-48 bg-white rounded-2xl p-2 shadow-soft border border-line/60 z-10 transition hover:scale-105 duration-300">
                        <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>" alt="Wayag, Raja Ampat" class="w-full h-24 sm:h-28 object-cover rounded-xl">
                        <div class="pt-2 px-1 flex items-center gap-1.5 text-[11px] font-semibold text-ink">
                            <i class="fa-solid fa-location-dot text-brand-500 text-[10px]"></i>
                            <span class="truncate">Wayag, Raja Am...</span>
                        </div>
                    </div>

                    <!-- Card 2: Spending Card (Top Right) -->
                    <div class="absolute top-2 right-0 w-52 sm:w-56 bg-white rounded-2xl p-4 shadow-soft border border-line/60 z-20 transition hover:scale-105 duration-300">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-xl bg-brand-500 text-white flex items-center justify-center text-xs shadow-xs">
                                <i class="fa-solid fa-bag-shopping"></i>
                            </div>
                            <span class="text-xs font-bold text-ink">Spending</span>
                        </div>
                        <p class="text-[11px] text-ink-soft mt-2 font-medium">Rp3,15 jt dari Rp3,5 jt</p>
                        <div class="w-full bg-orange-100 rounded-full h-2 mt-1.5 overflow-hidden">
                            <div class="bg-gradient-to-r from-brand-400 to-brand-500 h-2 rounded-full w-[90%]"></div>
                        </div>
                    </div>

                    <!-- Card 3: Main Base Card (Center Day 1 Card) -->
                    <div class="absolute top-28 left-8 right-4 sm:left-14 sm:right-6 bg-white rounded-3xl p-5 sm:p-6 shadow-soft border border-line/60 min-h-[220px] sm:min-h-[250px] flex flex-col justify-between z-10">
                        <div>
                            <div class="flex items-center justify-between border-b border-line/50 pb-3">
                                <span class="px-3 py-1 bg-brand-500 text-white rounded-full text-xs font-bold">Hari 1</span>
                                <span class="text-xs font-semibold text-ink-soft">Yogyakarta &bull; 3 hari</span>
                            </div>
                            <div class="py-4 space-y-2.5">
                                <div class="flex items-center gap-2 text-xs text-ink-soft">
                                    <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                                    <span>08:30 &bull; Candi Prambanan & Ratu Boko</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-ink-soft">
                                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                    <span>13:00 &bull; Kuliner Gudeg & Malioboro Walk</span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right pt-2 border-t border-line/40">
                            <span class="font-display font-bold text-ink text-sm sm:text-base">Rp305.000</span>
                        </div>
                    </div>

                    <!-- Card 4: Worst Case Notification Card (Bottom Left) -->
                    <div class="absolute bottom-6 left-0 sm:-left-2 w-60 sm:w-64 bg-white rounded-2xl p-3.5 shadow-soft border border-line/60 flex items-start gap-3 z-30 transition hover:scale-105 duration-300">
                        <div class="w-9 h-9 rounded-xl bg-[#2d221c] text-white flex items-center justify-center text-sm shrink-0 shadow-xs">
                            <i class="fa-solid fa-cloud-showers-heavy"></i>
                        </div>
                        <div class="space-y-0.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold text-brand-600 bg-brand-50 uppercase tracking-wide">Worst case</span>
                            <p class="text-xs font-bold text-ink leading-tight">Hujan deras di Merapi</p>
                            <p class="text-[11px] text-ink-soft leading-tight">Pindah ke Museum Ullen Sentalu</p>
                        </div>
                    </div>

                    <!-- Card 5: Packing Pill (Bottom Right) -->
                    <div class="absolute bottom-6 right-2 sm:right-4 bg-white rounded-full px-4 py-2 shadow-soft border border-line/60 flex items-center gap-2 z-30 transition hover:scale-105 duration-300">
                        <span class="w-6 h-6 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center text-[10px]">
                            <i class="fa-solid fa-suitcase-rolling"></i>
                        </span>
                        <span class="text-xs font-semibold text-ink">Packing 12/18 siap</span>
                    </div>

                </div>
            </div>
        </div>

        <!-- Destination Quick Filter Pills Matching Figma Bar -->
        <div class="pt-6 pb-2 border-t border-line/60">
            <div class="flex items-center gap-3 overflow-x-auto pb-2 scrollbar-none">
                <div class="flex items-center gap-3 min-w-max mx-auto px-1">
                    <!-- Yogyakarta -->
                    <a href="<?= site_url('/trips/new?destination=Yogyakarta') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <img src="<?= base_url('img/destinations/yogyakarta.jpg') ?>" alt="Yogyakarta" class="w-5 h-5 rounded-full object-cover">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Yogyakarta</span>
                        <span class="text-xs text-ink-faint">&bull; Budaya</span>
                    </a>
                    <!-- Bali -->
                    <a href="<?= site_url('/trips/new?destination=Bali') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Bali</span>
                        <span class="text-xs text-ink-faint">&bull; Pura</span>
                    </a>
                    <!-- Labuan Bajo -->
                    <a href="<?= site_url('/trips/new?destination=Labuan+Bajo') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Labuan Bajo</span>
                        <span class="text-xs text-ink-faint">&bull; Petualangan</span>
                    </a>
                    <!-- Bandung -->
                    <a href="<?= site_url('/trips/new?destination=Bandung') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <img src="<?= base_url('img/destinations/bandung.jpg') ?>" alt="Bandung" class="w-5 h-5 rounded-full object-cover">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Bandung</span>
                        <span class="text-xs text-ink-faint">&bull; Kawah</span>
                    </a>
                    <!-- Malang -->
                    <a href="<?= site_url('/trips/new?destination=Malang') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Malang</span>
                        <span class="text-xs text-ink-faint">&bull; Kota sejuk</span>
                    </a>
                    <!-- Lombok -->
                    <a href="<?= site_url('/trips/new?destination=Lombok') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/90 hover:bg-white border border-line/80 hover:border-brand-300 shadow-2xs transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-600 transition">Lombok</span>
                        <span class="text-xs text-ink-faint">&bull; Gunung</span>
                    </a>
                    <!-- Jelajahi Seluruh Indonesia -->
                    <a href="<?= site_url('/explore') ?>" class="flex items-center gap-2 px-4 py-2 rounded-full bg-brand-50 hover:bg-brand-100 border border-brand-200 text-brand-700 shadow-2xs transition group">
                        <i class="fa-solid fa-compass text-xs text-brand-500"></i>
                        <span class="text-xs font-bold">Jelajah Semua Destinasi</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Bento Grid "Destinasi Populer" (Section 8.7: Raja Ampat 2x2, Danau Toba 2x1, etc.) -->
    <div id="destinasi" class="space-y-6 pt-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-2">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Inspirasi Liburan</span>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-ink mt-1">Destinasi Populer</h2>
            </div>
            <p class="text-xs text-ink-soft max-w-sm">
                Klik salah satu destinasi untuk langsung mengisi formulir wizard dan membuat itinerary dalam hitungan detik.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Raja Ampat (2x2 Grid Bento) -->
            <a href="<?= site_url('/trips/new?destination=Raja+Ampat') ?>"
               class="sm:col-span-2 sm:row-span-2 relative rounded-card overflow-hidden group min-h-[340px] sm:min-h-[420px] shadow-lift">
                <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>" alt="Kepulauan Wayag, Raja Ampat" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/40 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-6 text-white space-y-1">
                    <span class="px-2.5 py-1 rounded-full bg-white/20 backdrop-blur-md text-[10px] font-bold uppercase tracking-wider">Wisata Bahari Dunia</span>
                    <h3 class="font-display font-bold text-2xl sm:text-3xl">Raja Ampat</h3>
                    <p class="text-xs text-white/80 line-clamp-2">Kepulauan karang ikonik Wayag, biota bawah laut terkaya, dan laguna toska memukau.</p>
                </div>
            </a>

            <!-- Danau Toba (2x1 Grid Bento) -->
            <a href="<?= site_url('/trips/new?destination=Danau+Toba') ?>"
               class="sm:col-span-2 relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/danau-toba.jpg') ?>" alt="Danau Toba & Samosir" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-5 text-white">
                    <span class="text-[10px] font-bold text-brand-300 uppercase">Sumatera Utara</span>
                    <h3 class="font-display font-bold text-xl">Danau Toba</h3>
                    <p class="text-xs text-white/80">Danau vulkanik raksasa dan kekayaan tradisi Samosir.</p>
                </div>
            </a>

            <!-- Bali (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Bali') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/bali.jpg') ?>" alt="Pura Ulun Danu Beratan, Bali" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Bali</h3>
                    <p class="text-[11px] text-white/80">Pantai, pura, dan sunset.</p>
                </div>
            </a>

            <!-- Labuan Bajo (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Labuan+Bajo') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/labuan-bajo.jpg') ?>" alt="Pulau Padar, Labuan Bajo" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Labuan Bajo</h3>
                    <p class="text-[11px] text-white/80">Pulau Padar & Komodo.</p>
                </div>
            </a>

            <!-- Yogyakarta (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Yogyakarta') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/yogyakarta.jpg') ?>" alt="Tugu Yogyakarta" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Yogyakarta</h3>
                    <p class="text-[11px] text-white/80">Kraton, candi & kuliner.</p>
                </div>
            </a>

            <!-- Bandung (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Bandung') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/bandung.jpg') ?>" alt="Kawah Putih, Bandung" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Bandung</h3>
                    <p class="text-[11px] text-white/80">Kawah putih & kafe sejuk.</p>
                </div>
            </a>

            <!-- Malang (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Malang') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/malang.jpg') ?>" alt="Bromo, Malang" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Malang & Bromo</h3>
                    <p class="text-[11px] text-white/80">Lautan pasir & apel segar.</p>
                </div>
            </a>

            <!-- Lombok (1x1) -->
            <a href="<?= site_url('/trips/new?destination=Lombok') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/lombok.jpg') ?>" alt="Segara Anak, Lombok" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/85 via-brand-900/30 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Lombok</h3>
                    <p class="text-[11px] text-white/80">Gunung Rinjani & Gili.</p>
                </div>
            </a>
        </div>

        <div class="text-center pt-4">
            <a href="<?= site_url('/explore') ?>" class="inline-flex items-center gap-2.5 px-6 py-3 bg-brand-50 hover:bg-brand-100 border border-brand-200 text-brand-700 font-bold rounded-full text-xs transition shadow-2xs">
                <i class="fa-solid fa-compass text-brand-500"></i>
                <span>Jelajahi Semua Destinasi & Panduan Lengkap</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <!-- 4. The 4 Core Output Pillars (Section 8.7: Itinerary, Worst Case, Packing, Spending) -->
    <div class="space-y-8 pt-8">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Empat Pilar Utama</span>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-ink">Bukan Sekadar Daftar Tempat</h2>
            <p class="text-xs sm:text-sm text-ink-soft">
                Kelana menyajikan satu dokumen rencana liburan menyeluruh yang menjawab apa yang harus dikunjungi, apa resikonya, barang apa yang harus dibawa, dan berapa anggarannya.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Pillar 1: Itinerary -->
            <div class="bg-surface p-6 rounded-card border border-line shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
                    <i class="fa-regular fa-clock"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink mb-2">Itinerary Per Jam</h3>
                <p class="text-xs text-ink-soft leading-relaxed">
                    Jadwal perjalanan tertata runut dari pagi hingga malam dengan waktu, lokasi, kategori aktivitas, dan catatan khusus.
                </p>
            </div>

            <!-- Pillar 2: Worst Case -->
            <div class="bg-surface p-6 rounded-card border border-line shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink mb-2">Worst Case & Mitigasi</h3>
                <p class="text-xs text-ink-soft leading-relaxed">
                    Analisis skenario buruk seperti hujan lebat, macet, atau antrean tiket dengan rekomendasi rencana cadangan instan.
                </p>
            </div>

            <!-- Pillar 3: Smart Packing -->
            <div class="bg-surface p-6 rounded-card border border-line shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
                    <i class="fa-solid fa-suitcase-rolling"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink mb-2">Smart Packing</h3>
                <p class="text-xs text-ink-soft leading-relaxed">
                    Checklist barang bawaan yang dikelompokkan secara cerdas sesuai destinasi, iklim, dan aktivitas liburan Anda.
                </p>
            </div>

            <!-- Pillar 4: Spending Recalculated by PHP -->
            <div class="bg-surface p-6 rounded-card border border-line shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
                    <i class="fa-solid fa-calculator"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink mb-2">Spending Terukur</h3>
                <p class="text-xs text-ink-soft leading-relaxed">
                    Seluruh biaya dihitung ulang murni di backend PHP tanpa bergantung pada angka halusinasi AI untuk jaminan akurasi.
                </p>
            </div>
        </div>
    </div>

    <!-- 5. Cara Kerja 4 Langkah (Section 8.7) -->
    <div class="bg-surface rounded-card border border-line p-8 sm:p-12 shadow-soft space-y-8">
        <div class="text-center max-w-xl mx-auto space-y-2">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Simpel & Cepat</span>
            <h2 class="font-display font-extrabold text-3xl text-ink">Cara Kerja Kelana</h2>
            <p class="text-xs text-ink-soft">Dari ide liburan hingga dokumen lengkap yang siap diekspor dalam 4 langkah.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 relative">
            <div class="space-y-3 relative">
                <span class="w-10 h-10 rounded-full bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center shadow-lift">1</span>
                <h4 class="font-bold text-sm text-ink">Pilih Destinasi</h4>
                <p class="text-xs text-ink-soft">Tentukan kota atau kepulauan impian Anda dari daftar populer atau ketik manual.</p>
            </div>

            <div class="space-y-3 relative">
                <span class="w-10 h-10 rounded-full bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center shadow-lift">2</span>
                <h4 class="font-bold text-sm text-ink">Atur Waktu & Budget</h4>
                <p class="text-xs text-ink-soft">Pilih tanggal, durasi (1-7 hari), batas anggaran, dan jumlah orang yang berangkat.</p>
            </div>

            <div class="space-y-3 relative">
                <span class="w-10 h-10 rounded-full bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center shadow-lift">3</span>
                <h4 class="font-bold text-sm text-ink">AI Menyusun Rencana</h4>
                <p class="text-xs text-ink-soft">Google Gemini API / Mock AI menyusun jadwal komprehensif lengkap dengan cadangan risiko.</p>
            </div>

            <div class="space-y-3 relative">
                <span class="w-10 h-10 rounded-full bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center shadow-lift">4</span>
                <h4 class="font-bold text-sm text-ink">Ekspor & Bagikan</h4>
                <p class="text-xs text-ink-soft">Unduh dokumen PDF/Excel berstandar profesional atau bagikan ke feed komunitas.</p>
            </div>
        </div>
    </div>

    <!-- 6. Demo Credentials Box for UAS Evaluators -->
    <div class="bg-ink text-white rounded-card p-6 sm:p-8 shadow-lift border border-line/20 space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full bg-emerald-400 animate-ping"></span>
                <span class="font-display font-bold text-sm tracking-wide uppercase text-brand-400">Akun Demo Pengujian UAS</span>
            </div>
            <span class="text-[11px] text-white/50">Siap login langsung tanpa setup</span>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="bg-white/5 p-4 rounded-2xl border border-white/10 hover:border-brand-500/50 transition">
                <p class="font-bold text-purple-400 mb-1">Super Admin</p>
                <p class="text-white font-medium">superadmin@kelana.test</p>
                <p class="text-white/40 font-mono text-[11px] mt-1">SuperAdmin123!</p>
            </div>
            <div class="bg-white/5 p-4 rounded-2xl border border-white/10 hover:border-brand-500/50 transition">
                <p class="font-bold text-amber-400 mb-1">Moderator</p>
                <p class="text-white font-medium">moderator@kelana.test</p>
                <p class="text-white/40 font-mono text-[11px] mt-1">Moderator123!</p>
            </div>
            <div class="bg-white/5 p-4 rounded-2xl border border-white/10 hover:border-brand-500/50 transition">
                <p class="font-bold text-brand-400 mb-1">User Utama (Dimas)</p>
                <p class="text-white font-medium">dimas@kelana.test</p>
                <p class="text-white/40 font-mono text-[11px] mt-1">User12345!</p>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>
