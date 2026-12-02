<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-16 sm:space-y-24 py-4 sm:py-6" x-data="{
    destinations: ['Yogyakarta', 'Bali', 'Labuan Bajo', 'Bandung', 'Raja Ampat', 'Lombok', 'Danau Toba', 'Malang'],
    currentDestIdx: 0,
    init() {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        setInterval(() => {
            this.currentDestIdx = (this.currentDestIdx + 1) % this.destinations.length;
        }, 2600);
    }
}">

    <section class="relative pt-2 pb-4">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center pt-2 lg:pt-6">

            <div class="lg:col-span-6 space-y-6">
                <h1 class="font-display font-extrabold text-4xl sm:text-6xl lg:text-7xl tracking-tight leading-[1.08] text-ink">
                    Liburan ke<br>
                    <span class="relative inline-block text-brand-600">
                        <span x-text="destinations[currentDestIdx]" class="relative z-10 transition-colors duration-300">Yogyakarta</span>
                        <svg class="absolute -bottom-1 -left-2 -right-2 w-[calc(100%+16px)] h-3.5 sm:h-5 text-brand-200 -z-0" viewBox="0 0 100 20" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M2,14 C25,5 75,4 98,12 C75,18 28,17 4,15" fill="currentColor"/>
                        </svg>
                    </span><br>
                    tanpa ribet.
                </h1>

                <p class="text-base sm:text-lg text-ink-soft max-w-lg leading-relaxed font-normal">
                    Masukkan destinasi, tanggal, anggaran, dan preferensi. Kelana menyusun jadwal per jam, rencana cadangan cuaca, daftar bawaan, serta estimasi biaya dalam satu dokumen, dengan kuota 5 rencana gratis setiap hari.
                </p>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
                    <a href="<?= site_url('/trips/new') ?>"
                       class="min-h-[48px] px-7 py-3.5 bg-brand-600 hover:bg-brand-700 active:scale-[0.99] text-white font-bold text-sm rounded-full shadow-lift transition flex items-center justify-center gap-2.5">
                        <i class="fa-solid fa-route text-sm" aria-hidden="true"></i>
                        <span>Mulai Planning Sekarang</span>
                    </a>
                    <a href="#destinasi"
                       class="min-h-[48px] px-6 py-3.5 bg-surface hover:bg-brand-50 text-ink font-semibold text-sm rounded-full border border-line shadow-soft transition flex items-center justify-center">
                        <span>Lihat Pilihan Destinasi</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6 relative">
                <!-- Mobile stacked showcase (avoids overlapping cards below 640px) -->
                <div class="sm:hidden space-y-3">
                    <div class="bg-surface rounded-card border border-line p-3 shadow-soft space-y-3">
                        <div class="relative aspect-[16/10] rounded-2xl overflow-hidden">
                            <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>"
                                 alt="Kepulauan Wayag, Raja Ampat"
                                 width="640" height="400"
                                 fetchpriority="high"
                                 class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/90 via-transparent to-transparent"></div>
                            <span class="absolute bottom-2.5 left-3 text-xs font-bold text-white flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-brand-300" aria-hidden="true"></i>
                                <span>Wayag, Raja Ampat</span>
                            </span>
                        </div>
                        <div class="px-1.5 pb-1 space-y-2">
                            <div class="flex items-center justify-between border-b border-line pb-2">
                                <span class="px-2.5 py-0.5 bg-brand-600 text-white rounded-full text-xs font-bold">Hari 1</span>
                                <span class="text-xs font-semibold text-ink-soft">Yogyakarta &middot; 3 hari</span>
                            </div>
                            <div class="text-xs text-ink-soft space-y-1.5">
                                <p>08:30 &middot; Candi Prambanan &amp; Ratu Boko</p>
                                <p>13:00 &middot; Kuliner Gudeg &amp; Malioboro Walk</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-line text-xs">
                                <span class="text-ink-soft font-medium">Estimasi Hari 1</span>
                                <span class="font-display font-bold text-ink tabular-nums">Rp305.000</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tablet & Desktop editorial collage -->
                <div class="hidden sm:block relative w-full max-w-[480px] h-[460px] mx-auto select-none">
                    <svg class="absolute inset-0 w-full h-full pointer-events-none -z-0" viewBox="0 0 480 440" fill="none" aria-hidden="true">
                        <path d="M 60,110 C 160,30 360,20 420,130 C 470,220 410,340 260,370 C 140,390 60,320 80,240"
                              stroke="#fed7aa" stroke-width="1.5" stroke-dasharray="4 6"/>
                    </svg>

                    <div class="absolute top-10 right-28 w-8 h-8 rounded-full bg-surface shadow-soft border border-brand-200 flex items-center justify-center z-20" aria-hidden="true">
                        <i class="fa-solid fa-plane text-brand-600 text-xs rotate-45"></i>
                    </div>

                    <div class="absolute top-4 left-4 w-48 bg-surface rounded-2xl p-2 shadow-soft border border-line z-10">
                        <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>"
                             alt="Wayag, Raja Ampat"
                             width="320" height="200"
                             fetchpriority="high"
                             class="w-full h-28 object-cover rounded-xl">
                        <div class="pt-2 px-1 flex items-center gap-1.5 text-xs font-semibold text-ink">
                            <i class="fa-solid fa-location-dot text-brand-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">Wayag, Raja Ampat</span>
                        </div>
                    </div>

                    <div class="absolute top-2 right-0 w-56 bg-surface rounded-2xl p-4 shadow-soft border border-line z-20">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-brand-600 text-white flex items-center justify-center text-xs">
                                <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            </span>
                            <span class="text-xs font-bold text-ink">Pengeluaran Contoh</span>
                        </div>
                        <p class="text-xs text-ink-soft mt-2 font-medium tabular-nums">Rp3,15 jt dari Rp3,5 jt</p>
                        <div class="w-full bg-brand-100 rounded-full h-2 mt-1.5 overflow-hidden">
                            <div class="bg-brand-500 h-2 rounded-full w-[90%]"></div>
                        </div>
                    </div>

                    <div class="absolute top-28 left-14 right-6 bg-surface rounded-card p-6 shadow-lift border border-line min-h-[245px] flex flex-col justify-between z-10">
                        <div>
                            <div class="flex items-center justify-between border-b border-line pb-3">
                                <span class="px-3 py-1 bg-brand-600 text-white rounded-full text-xs font-bold">Hari 1</span>
                                <span class="text-xs font-semibold text-ink-soft">Yogyakarta &middot; 3 hari</span>
                            </div>
                            <div class="py-4 space-y-2.5">
                                <div class="flex items-center gap-2 text-xs text-ink-soft">
                                    <span class="w-2 h-2 rounded-full bg-brand-500 shrink-0"></span>
                                    <span>08:30 &middot; Candi Prambanan &amp; Ratu Boko</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-ink-soft">
                                    <span class="w-2 h-2 rounded-full bg-ink shrink-0"></span>
                                    <span>13:00 &middot; Kuliner Gudeg &amp; Malioboro Walk</span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right pt-2 border-t border-line">
                            <span class="font-display font-bold text-ink text-base tabular-nums">Rp305.000</span>
                        </div>
                    </div>

                    <div class="absolute bottom-6 -left-2 w-64 bg-surface rounded-2xl p-3.5 shadow-soft border border-line flex items-start gap-3 z-30">
                        <div class="w-9 h-9 rounded-xl bg-ink text-white flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-cloud-showers-heavy" aria-hidden="true"></i>
                        </div>
                        <div class="space-y-0.5">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold text-brand-700 bg-brand-50 uppercase tracking-wide">Worst case</span>
                            <p class="text-xs font-bold text-ink leading-tight">Hujan deras di Merapi</p>
                            <p class="text-xs text-ink-soft leading-tight">Pindah ke Museum Ullen Sentalu</p>
                        </div>
                    </div>

                    <div class="absolute bottom-6 right-4 bg-surface rounded-full px-4 py-2 shadow-soft border border-line flex items-center gap-2 z-30">
                        <span class="w-6 h-6 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center text-[11px]">
                            <i class="fa-solid fa-suitcase-rolling" aria-hidden="true"></i>
                        </span>
                        <span class="text-xs font-semibold text-ink tabular-nums">Packing 12/18 siap</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-line">
            <div class="flex items-center gap-2.5 overflow-x-auto pb-2">
                <div class="flex items-center gap-2.5 min-w-max mx-auto px-1">
                    <a href="<?= site_url('/trips/new?destination=Yogyakarta') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <img src="<?= base_url('img/destinations/yogyakarta.jpg') ?>" alt="" width="20" height="20" class="w-5 h-5 rounded-full object-cover">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Yogyakarta</span>
                        <span class="text-xs text-ink-soft">&middot; Budaya</span>
                    </a>
                    <a href="<?= site_url('/trips/new?destination=Bali') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Bali</span>
                        <span class="text-xs text-ink-soft">&middot; Pura</span>
                    </a>
                    <a href="<?= site_url('/trips/new?destination=Labuan+Bajo') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Labuan Bajo</span>
                        <span class="text-xs text-ink-soft">&middot; Petualangan</span>
                    </a>
                    <a href="<?= site_url('/trips/new?destination=Bandung') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <img src="<?= base_url('img/destinations/bandung.jpg') ?>" alt="" width="20" height="20" class="w-5 h-5 rounded-full object-cover">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Bandung</span>
                        <span class="text-xs text-ink-soft">&middot; Kawah</span>
                    </a>
                    <a href="<?= site_url('/trips/new?destination=Malang') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Malang</span>
                        <span class="text-xs text-ink-soft">&middot; Kota sejuk</span>
                    </a>
                    <a href="<?= site_url('/trips/new?destination=Lombok') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-surface hover:bg-brand-50 border border-line hover:border-brand-300 transition group">
                        <span class="text-xs font-semibold text-ink group-hover:text-brand-700 transition">Lombok</span>
                        <span class="text-xs text-ink-soft">&middot; Gunung</span>
                    </a>
                    <a href="<?= site_url('/explore') ?>" class="min-h-[44px] flex items-center gap-2 px-4 py-2 rounded-full bg-brand-50 hover:bg-brand-100 border border-brand-200 text-brand-700 transition font-bold text-xs">
                        <i class="fa-solid fa-compass text-xs text-brand-600" aria-hidden="true"></i>
                        <span>Jelajah Semua Destinasi</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section id="destinasi" class="space-y-6 pt-2">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inspirasi Liburan</p>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-ink mt-1">Destinasi Populer</h2>
            </div>
            <p class="text-xs sm:text-sm text-ink-soft max-w-sm">
                Pilih destinasi untuk langsung mengisi formulir perencana perjalanan.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="<?= site_url('/trips/new?destination=Raja+Ampat') ?>"
               class="sm:col-span-2 sm:row-span-2 relative rounded-card overflow-hidden group min-h-[300px] sm:min-h-[420px] shadow-lift">
                <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>" alt="Kepulauan Wayag, Raja Ampat"
                     width="1200" height="800" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/40 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-6 text-white space-y-1.5">
                    <span class="inline-block px-2.5 py-1 rounded-full bg-[#1a0f09]/80 border border-white/20 text-[11px] font-bold uppercase tracking-wider text-orange-100">Wisata Bahari Dunia</span>
                    <h3 class="font-display font-bold text-2xl sm:text-3xl">Raja Ampat</h3>
                    <p class="text-xs sm:text-sm text-orange-50 line-clamp-2">Kepulauan karang Wayag, biota bawah laut terkaya, dan laguna toska.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Danau+Toba') ?>"
               class="sm:col-span-2 relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/danau-toba.jpg') ?>" alt="Danau Toba, Sumatera Utara"
                     width="800" height="450" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-5 text-white">
                    <span class="text-[11px] font-bold text-brand-300 uppercase">Sumatera Utara</span>
                    <h3 class="font-display font-bold text-xl">Danau Toba</h3>
                    <p class="text-xs text-orange-50">Danau vulkanik raksasa dan tradisi Pulau Samosir.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Bali') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/bali.jpg') ?>" alt="Pura Ulun Danu Beratan, Bali"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Bali</h3>
                    <p class="text-xs text-orange-50">Pantai, pura, dan senja.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Labuan+Bajo') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/labuan-bajo.jpg') ?>" alt="Pulau Padar, Labuan Bajo"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Labuan Bajo</h3>
                    <p class="text-xs text-orange-50">Pulau Padar &amp; Komodo.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Yogyakarta') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/yogyakarta.jpg') ?>" alt="Tugu Yogyakarta"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Yogyakarta</h3>
                    <p class="text-xs text-orange-50">Kraton, candi &amp; kuliner.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Bandung') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/bandung.jpg') ?>" alt="Kawah Putih, Bandung"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Bandung</h3>
                    <p class="text-xs text-orange-50">Kawah putih &amp; kafe sejuk.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Malang') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/malang.jpg') ?>" alt="Bromo, Malang"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Malang &amp; Bromo</h3>
                    <p class="text-xs text-orange-50">Lautan pasir &amp; apel segar.</p>
                </div>
            </a>

            <a href="<?= site_url('/trips/new?destination=Lombok') ?>"
               class="relative rounded-card overflow-hidden group min-h-[200px] shadow-soft hover:shadow-lift transition">
                <img src="<?= base_url('img/destinations/lombok.jpg') ?>" alt="Segara Anak, Lombok"
                     width="640" height="427" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-4 text-white">
                    <h3 class="font-display font-bold text-lg">Lombok</h3>
                    <p class="text-xs text-orange-50">Gunung Rinjani &amp; Gili.</p>
                </div>
            </a>
        </div>

        <div class="text-center pt-4">
            <a href="<?= site_url('/explore') ?>" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 bg-brand-50 hover:bg-brand-100 border border-brand-200 text-brand-700 font-bold rounded-full text-xs transition">
                <i class="fa-solid fa-compass text-brand-600" aria-hidden="true"></i>
                <span>Jelajahi Semua Destinasi &amp; Panduan</span>
            </a>
        </div>
    </section>

    <section class="space-y-8 pt-2">
        <div class="max-w-2xl space-y-2">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Empat Hasil Rencana</p>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-ink">Bukan Sekadar Daftar Tempat</h2>
            <p class="text-sm text-ink-soft">
                Kelana menyatukan jadwal per jam, antisipasi kendala lapangan, daftar bawaan, dan perhitungan biaya di server dalam satu paket terstruktur.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-7 bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft flex flex-col justify-between gap-6">
                <div class="space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-brand-50 text-brand-700 flex items-center justify-center text-lg">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    </div>
                    <h3 class="font-display font-bold text-2xl text-ink">Itinerary Terjadwal Per Jam</h3>
                    <p class="text-sm text-ink-soft leading-relaxed">
                        Aktivitas ditata runut dari jam berangkat hingga malam lengkap dengan lokasi, kategori kegiatan, estimasi biaya per pos, dan opsi penyuntingan versi hingga 10 revisi.
                    </p>
                </div>

                <div class="bg-canvas rounded-2xl border border-line p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between text-ink">
                        <span class="font-bold">08:00 · Sarapan Gudeg Yu Djum</span>
                        <span class="font-mono font-semibold text-brand-700 tabular-nums">Rp45.000</span>
                    </div>
                    <div class="flex items-center justify-between text-ink">
                        <span class="font-bold">10:00 · Kompleks Keraton Yogyakarta</span>
                        <span class="font-mono font-semibold text-brand-700 tabular-nums">Rp25.000</span>
                    </div>
                    <div class="flex items-center justify-between text-ink-soft">
                        <span>16:30 · Jalan Malioboro &amp; Pasar Beringharjo</span>
                        <span class="font-mono tabular-nums">Rp100.000</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-4 justify-between">
                <div class="bg-surface p-5 rounded-card border border-line flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-warning-50 text-warning-500 flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="font-display font-bold text-base text-ink">Worst Case &amp; Mitigasi</h3>
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Rekomendasi lokasi cadangan saat hujan deras, macet akhir pekan, atau antrean objek wisata penuh.
                        </p>
                    </div>
                </div>

                <div class="bg-surface p-5 rounded-card border border-line flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-success-50 text-success-500 flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid fa-suitcase-rolling" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="font-display font-bold text-base text-ink">Smart Packing List</h3>
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Checklist perlengkapan yang dikelompokkan sesuai cuaca tujuan, durasi, dan jenis aktivitas.
                        </p>
                    </div>
                </div>

                <div class="bg-surface p-5 rounded-card border border-line flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="font-display font-bold text-base text-ink">Spending Dihitung di Server</h3>
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Total biaya per kategori dihitung ulang oleh backend PHP agar penjumlahan selalu konsisten dengan batas budget.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-surface rounded-card border border-line p-6 sm:p-10 shadow-soft space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 border-b border-line pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Alur Penyusunan</p>
                <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-ink mt-1">Cara Kerja Kelana</h2>
            </div>
            <p class="text-xs sm:text-sm text-ink-soft">Dari pilihan tujuan hingga dokumen PDF atau Excel siap ekspor.</p>
        </div>

        <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <li class="space-y-2">
                <span class="font-display font-extrabold text-2xl text-brand-600 tabular-nums block">01</span>
                <h3 class="font-bold text-sm text-ink">Pilih Destinasi</h3>
                <p class="text-xs text-ink-soft leading-relaxed">Pilih kota atau kepulauan dari daftar populer maupun ketik tujuan Anda sendiri.</p>
            </li>

            <li class="space-y-2">
                <span class="font-display font-extrabold text-2xl text-brand-600 tabular-nums block">02</span>
                <h3 class="font-bold text-sm text-ink">Atur Waktu &amp; Anggaran</h3>
                <p class="text-xs text-ink-soft leading-relaxed">Tentukan tanggal pergi, jam aktivitas harian (1-7 hari), budget, dan jumlah peserta.</p>
            </li>

            <li class="space-y-2">
                <span class="font-display font-extrabold text-2xl text-brand-600 tabular-nums block">03</span>
                <h3 class="font-bold text-sm text-ink">Susun Jadwal Otomatis</h3>
                <p class="text-xs text-ink-soft leading-relaxed">Sistem menyusun jadwal terperinci beserta rencana darurat dan checklist bawaan.</p>
            </li>

            <li class="space-y-2">
                <span class="font-display font-extrabold text-2xl text-brand-600 tabular-nums block">04</span>
                <h3 class="font-bold text-sm text-ink">Sunting, Ekspor &amp; Bagikan</h3>
                <p class="text-xs text-ink-soft leading-relaxed">Unduh dokumen PDF atau Excel, atau bagikan ringkasan trip ke Feed komunitas.</p>
            </li>
        </ol>
    </section>

    <section class="bg-ink text-white rounded-card p-6 sm:p-8 shadow-soft border border-line/20 space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <h2 class="font-display font-bold text-sm tracking-wide uppercase text-brand-300">Akun Demo Pengujian Sistem</h2>
            <span class="text-xs text-orange-100">Tersedia untuk mencoba fitur sesuai peran</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="bg-white/10 p-4 rounded-2xl border border-white/15">
                <p class="font-bold text-brand-300 mb-1">Super Admin</p>
                <p class="text-white font-semibold">superadmin@kelana.test</p>
                <p class="text-orange-100 font-mono text-xs mt-1">SuperAdmin123!</p>
            </div>
            <div class="bg-white/10 p-4 rounded-2xl border border-white/15">
                <p class="font-bold text-amber-300 mb-1">Moderator</p>
                <p class="text-white font-semibold">moderator@kelana.test</p>
                <p class="text-orange-100 font-mono text-xs mt-1">Moderator123!</p>
            </div>
            <div class="bg-white/10 p-4 rounded-2xl border border-white/15">
                <p class="font-bold text-orange-200 mb-1">User Utama (Dimas)</p>
                <p class="text-white font-semibold">dimas@kelana.test</p>
                <p class="text-orange-100 font-mono text-xs mt-1">User12345!</p>
            </div>
        </div>
    </section>

</div>
<?= $this->endSection() ?>
