<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $destConfig = new \Config\Destinations();
    $prefilledDest = esc($this->data['prefilledDest'] ?? $_GET['destination'] ?? old('destination', 'Yogyakarta'));
    $llmService = new \App\Libraries\Llm\LlmService();
    $quota = $llmService->getQuotaStatus(auth()->id());

    // 8 Exact Destinations matching the Figma design
    $figmaDestinations = [
        [
            'name'     => 'Yogyakarta',
            'subtitle' => 'Budaya · DI Yogyakarta',
            'landmark' => 'Tugu Yogyakarta',
            'photo'    => base_url('img/destinations/yogyakarta.jpg'),
        ],
        [
            'name'     => 'Bali',
            'subtitle' => 'Pura · Bali',
            'landmark' => 'Pura Ulun Danu Beratan',
            'photo'    => base_url('img/destinations/bali.jpg'),
        ],
        [
            'name'     => 'Labuan Bajo',
            'subtitle' => 'Petualangan · Nusa Tenggara Timur',
            'landmark' => 'Pulau Padar',
            'photo'    => base_url('img/destinations/labuan-bajo.jpg'),
        ],
        [
            'name'     => 'Bandung',
            'subtitle' => 'Kawah · Jawa Barat',
            'landmark' => 'Kawah Putih',
            'photo'    => base_url('img/destinations/bandung.jpg'),
        ],
        [
            'name'     => 'Malang',
            'subtitle' => 'Kota sejuk · Jawa Timur',
            'landmark' => 'Gunung Bromo & Tugu',
            'photo'    => base_url('img/destinations/malang.jpg'),
        ],
        [
            'name'     => 'Lombok',
            'subtitle' => 'Gunung · Nusa Tenggara Barat',
            'landmark' => 'Segara Anak, Rinjani',
            'photo'    => base_url('img/destinations/lombok.jpg'),
        ],
        [
            'name'     => 'Danau Toba',
            'subtitle' => 'Danau · Sumatera Utara',
            'landmark' => 'Danau Toba & Samosir',
            'photo'    => base_url('img/destinations/danau-toba.jpg'),
        ],
        [
            'name'     => 'Raja Ampat',
            'subtitle' => 'Bahari · Papua Barat Daya',
            'landmark' => 'Kepulauan Wayag',
            'photo'    => base_url('img/destinations/raja-ampat.jpg'),
        ],
    ];
?>

<div class="max-w-7xl mx-auto space-y-6" x-data="tripWizard()">

    <!-- Top Page Header & Mode Switcher -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-line pb-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Travel Planner</span>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink mt-0.5">Rancang Liburan Impian</h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Mode Switcher Pill -->
            <div class="p-1 bg-surface border border-line rounded-full shadow-2xs flex items-center gap-1">
                <button type="button" @click="plannerMode = 'wizard'"
                        class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 cursor-pointer"
                        :class="plannerMode === 'wizard' ? 'bg-brand-500 text-white shadow-soft' : 'text-ink-soft hover:text-brand-600'">
                    <i class="fa-solid fa-list-check text-xs"></i>
                    <span>Panduan Langkah (Wizard)</span>
                </button>
                <button type="button" @click="plannerMode = 'prompt'"
                        class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 cursor-pointer"
                        :class="plannerMode === 'prompt' ? 'bg-brand-500 text-white shadow-soft' : 'text-ink-soft hover:text-brand-600'">
                    <i class="fa-solid fa-bolt text-yellow-300 text-xs"></i>
                    <span>Mode Cepat (Prompt AI)</span>
                </button>
            </div>

            <div class="flex items-center gap-2 px-4 py-2 bg-brand-50 border border-brand-200 rounded-full text-xs font-bold text-brand-700 shadow-2xs">
                <i class="fa-solid fa-bolt text-brand-500"></i>
                <span>Sisa Kuota: <?= $quota['remaining'] ?>/<?= $quota['quota_limit'] ?></span>
            </div>
        </div>
    </div>

    <!-- Quick Generator Mode -->
    <div x-show="plannerMode === 'prompt'" x-cloak class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white rounded-[28px] border border-orange-100/60 p-6 sm:p-10 shadow-[0_10px_35px_-5px_rgba(234,88,12,0.05),0_0_1px_1px_rgba(0,0,0,0.03)] space-y-6">
            <div class="space-y-2 text-center max-w-xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-brand-50 text-brand-700 rounded-full text-[11px] font-bold">
                    <i class="fa-solid fa-wand-magic-sparkles text-brand-500"></i> AI Quick Generator
                </span>
                <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-ink">Ketik Rencana Liburan Impianmu</h2>
                <p class="text-xs sm:text-sm text-ink-soft">
                    Cukup tulis dalam satu kalimat natural. AI kami akan otomatis membedah destinasi, jadwal hari, budget, jumlah orang, dan preferensi kulinermu.
                </p>
            </div>

            <form action="<?= site_url('/trips/prompt') ?>" method="post" class="space-y-5">
                <?= csrf_field() ?>

                <div>
                    <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Prompt Perjalanan Anda:</label>
                    <textarea name="prompt" rows="4" required x-model="quickPrompt"
                              placeholder="Contoh: Liburan 3 hari ke Bali budget 4 juta berdua sama pasangan, suka kuliner seafood bakar dan senja pantai santai..."
                              class="w-full p-4 bg-canvas border border-line rounded-2xl text-ink text-sm sm:text-base focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 leading-relaxed shadow-inner"></textarea>
                </div>

                <!-- Template Inspiration Pills -->
                <div class="space-y-2">
                    <span class="text-xs font-bold text-ink-soft block">Inspirasi Cepat (Klik untuk mencoba):</span>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <button type="button" @click="setQuickPrompt('Liburan 3 hari ke Bali budget 3 juta berdua, suka kuliner seafood jimbaran dan pantai sunset')"
                                class="min-h-[40px] px-3.5 py-2 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-xs font-medium transition">
                            Bali 3 Hari Romantis (Rp3 Jt)
                        </button>
                        <button type="button" @click="setQuickPrompt('Solo trip 2 hari ke Jogja budget 800rb hemat, suka candi prambanan, gudeg, dan kopi joss')"
                                class="min-h-[40px] px-3.5 py-2 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-xs font-medium transition">
                            Jogja 2 Hari Budaya (Rp800rb)
                        </button>
                        <button type="button" @click="setQuickPrompt('Petualangan 4 hari ke Labuan Bajo budget 6 juta bertiga, trekking pulau padar dan snorkeling manta')"
                                class="min-h-[40px] px-3.5 py-2 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-xs font-medium transition">
                            Labuan Bajo 4 Hari (Rp6 Jt)
                        </button>
                        <button type="button" @click="setQuickPrompt('Liburan 2 hari ke Bandung hawa sejuk kawah putih dan kafe estetik berempat budget 2.5 juta')"
                                class="min-h-[40px] px-3.5 py-2 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-xs font-medium transition">
                            Bandung 2 Hari Sejuk (Rp2.5 Jt)
                        </button>
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit"
                            class="w-full min-h-[48px] py-3.5 bg-brand-600 hover:bg-brand-700 text-white font-extrabold rounded-full text-sm sm:text-base transition shadow-lift flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-route text-base" aria-hidden="true"></i>
                        <span>Generate Itinerary Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Wizard Mode -->
    <div x-show="plannerMode === 'wizard'">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT CARD: Wizard Form (8 Columns) -->
            <div class="lg:col-span-8 bg-white rounded-[28px] border border-orange-100/60 p-6 sm:p-10 shadow-[0_10px_35px_-5px_rgba(234,88,12,0.05),0_0_1px_1px_rgba(0,0,0,0.03)] space-y-8">
                
                <!-- STEPPER (Inside Card - Exactly as Figma) -->
                <div class="flex items-center justify-between relative max-w-xl mx-auto px-2">
                    <!-- Connecting Track (Between Centers of First & Last Step Icons) -->
                    <div class="absolute left-[22px] right-[22px] top-1/2 -translate-y-1/2 h-[2px] bg-orange-100/90 -z-0 pointer-events-none overflow-hidden rounded-full">
                        <div class="h-full bg-brand-500 transition-all duration-300"
                             :style="'width: ' + ((step - 1) / 4 * 100) + '%'"></div>
                    </div>

                    <!-- Step 1: Location Pin -->
                    <button type="button" @click="goToStep(1)" class="relative z-10 focus:outline-none cursor-pointer w-10 h-10 flex items-center justify-center">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold transition shadow-sm"
                              :class="step === 1 ? 'bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30' : (step > 1 ? 'bg-brand-500 text-white' : 'w-9 h-9 rounded-xl bg-white border border-gray-200 text-ink/30')">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                    </button>

                    <!-- Step 2: Calendar -->
                    <button type="button" @click="goToStep(2)" class="relative z-10 focus:outline-none cursor-pointer w-10 h-10 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 2 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 2 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/30')">
                            <i class="fa-regular fa-calendar-days"></i>
                        </span>
                    </button>

                    <!-- Step 3: Wallet/Budget -->
                    <button type="button" @click="goToStep(3)" class="relative z-10 focus:outline-none cursor-pointer w-10 h-10 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 3 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 3 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/30')">
                            <i class="fa-solid fa-wallet"></i>
                        </span>
                    </button>

                    <!-- Step 4: Sliders/Filter -->
                    <button type="button" @click="goToStep(4)" class="relative z-10 focus:outline-none cursor-pointer w-10 h-10 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 4 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 4 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/30')">
                            <i class="fa-solid fa-sliders"></i>
                        </span>
                    </button>

                    <!-- Step 5: Checkmark (Final) -->
                    <button type="button" @click="goToStep(5)" class="relative z-10 focus:outline-none cursor-pointer w-10 h-10 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 5 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : 'bg-white border border-gray-200 text-ink/30'">
                            <i class="fa-solid fa-check"></i>
                        </span>
                    </button>
                </div>

                <!-- Form submission wrapper -->
                <form action="<?= site_url('/trips') ?>" method="post" id="plannerForm">
                    <?= csrf_field() ?>

                    <input type="hidden" name="destination" :value="destination">
                    <input type="hidden" name="start_date" :value="startDate">
                    <input type="hidden" name="end_date" :value="endDate">
                    <input type="hidden" name="start_time" :value="startTime">
                    <input type="hidden" name="end_time" :value="endTime">
                    <input type="hidden" name="budget" :value="budget">
                    <input type="hidden" name="budget_mode" :value="budgetMode">
                    <input type="hidden" name="currency" value="IDR">
                    <input type="hidden" name="people_count" :value="peopleCount">

                    <template x-for="st in styles">
                        <input type="hidden" name="style[]" :value="st">
                    </template>
                    <template x-for="tr in transports">
                        <input type="hidden" name="transport[]" :value="tr">
                    </template>
                    <template x-for="dt in dietary">
                        <input type="hidden" name="dietary[]" :value="dt">
                    </template>
                    <input type="hidden" name="notes" :value="notes">

                    <!-- Step 1: Destination -->
                    <div x-show="step === 1" class="space-y-6">
                        <!-- Step Label & Title -->
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 1 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Mau ke mana kali ini?
                            </h2>
                            <p class="text-xs sm:text-sm text-ink/60">
                                Ketik kota tujuan atau pilih salah satu destinasi populer.
                            </p>
                        </div>

                        <!-- Input Box -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-ink">Destinasi</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-ink/30">
                                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                                </span>
                                <input type="text" x-model="destination" list="indonesia-destinations"
                                       placeholder="Yogyakarta"
                                       class="w-full pl-11 pr-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink placeholder:text-ink/30 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition shadow-xs">
                            </div>
                            <p class="text-[11px] text-ink/40">Maksimal 100 karakter</p>
                        </div>

                        <!-- Autocomplete Datalist -->
                        <datalist id="indonesia-destinations">
                            <?php foreach ($destConfig->allIndonesia as $destItem): ?>
                                <option value="<?= esc($destItem) ?>"><?= esc($destItem) ?>, Indonesia</option>
                            <?php endforeach; ?>
                        </datalist>

                        <!-- 8 Destinations Grid (Exact Figma 4x2 Layout) -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 pt-1">
                            <?php foreach ($figmaDestinations as $fDest): ?>
                                <div @click="selectTile('<?= esc($fDest['name']) ?>')"
                                     class="group relative rounded-2xl overflow-hidden aspect-[4/3] cursor-pointer transition-all duration-300 border-2"
                                     :class="destination === '<?= esc($fDest['name']) ?>' ? 'border-brand-500 ring-4 ring-brand-500/15 shadow-md scale-[1.02]' : 'border-transparent hover:border-brand-300 hover:shadow-sm'">
                                    
                                    <img src="<?= esc($fDest['photo']) ?>" alt="<?= esc($fDest['name']) ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    
                                    <!-- Warm gradient overlay matching Figma -->
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#20130a]/95 via-[#20130a]/35 to-transparent"></div>
                                    
                                    <!-- Checkmark badge at top-left when selected (Exact Figma) -->
                                    <div x-show="destination === '<?= esc($fDest['name']) ?>'"
                                         class="absolute top-2.5 left-2.5 w-6 h-6 rounded-full bg-white text-brand-600 shadow-md border border-brand-200/80 ring-2 ring-white/80 flex items-center justify-center text-xs font-extrabold z-10 animate-scaleIn">
                                        <i class="fa-solid fa-check"></i>
                                    </div>

                                    <!-- Destination Name & Subtitle at Bottom -->
                                    <div class="absolute bottom-2.5 inset-x-2.5 text-white z-10">
                                        <p class="font-display font-bold text-xs sm:text-sm leading-tight drop-shadow-sm"><?= esc($fDest['name']) ?></p>
                                        <p class="text-[9px] sm:text-[10px] text-white/80 font-normal leading-tight mt-0.5 truncate"><?= esc($fDest['subtitle']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" disabled class="text-ink/30 text-xs font-semibold flex items-center gap-1.5 cursor-not-allowed">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="validateStep(2)"
                                    class="px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Date & Time -->
                    <div x-show="step === 2" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 2 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Kapan Anda Berangkat & Pulang?
                            </h2>
                            <p class="text-xs sm:text-sm text-ink/60">
                                Pilih rentang tanggal liburan (1 sampai 7 hari) serta jam aktif harian.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Tanggal Berangkat</label>
                                <input type="date" x-model="startDate" required
                                       class="w-full px-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Tanggal Pulang</label>
                                <input type="date" x-model="endDate" required
                                       class="w-full px-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                        </div>

                        <!-- Duration Badge -->
                        <div class="p-4 rounded-2xl bg-brand-50/80 border border-brand-200/80 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-regular fa-calendar-days text-brand-500 text-lg"></i>
                                <div>
                                    <span class="text-xs font-bold text-brand-900">Total Durasi Perjalanan:</span>
                                    <span class="text-xs font-extrabold text-brand-600 ml-1" x-text="calcDuration() + ' Hari'"></span>
                                </div>
                            </div>
                            <span class="text-[11px] text-brand-700 font-semibold" x-show="!(calcDuration() > 7)">Maksimal 7 Hari</span>
                            <span class="text-[11px] text-danger-500 font-bold" x-show="calcDuration() > 7">Melebihi batas 7 hari!</span>
                        </div>

                        <!-- Daily Activity Hours -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Jam Mulai Harian</label>
                                <input type="time" x-model="startTime" class="w-full px-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold">
                                <span class="text-[10px] text-ink/40 mt-1 block">Waktu mulai jalan di pagi hari</span>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Jam Selesai Harian</label>
                                <input type="time" x-model="endTime" class="w-full px-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold">
                                <span class="text-[10px] text-ink/40 mt-1 block">Waktu istirahat kembali ke penginapan</span>
                            </div>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" @click="step = 1" class="text-ink/60 hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="validateStep(3)"
                                    class="px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut: Anggaran</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Budget & Travelers -->
                    <div x-show="step === 3" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 3 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Berapa Anggaran Liburan Anda?
                            </h2>
                            <p class="text-xs sm:text-sm text-ink/60">
                                Pilih metode perhitungan anggaran: per orang atau total keseluruhan rombongan.
                            </p>
                        </div>

                        <!-- Budget Calculation Mode Toggle -->
                        <div class="flex items-center gap-2 p-1 bg-canvas border border-line rounded-2xl w-fit">
                            <button type="button" @click="setBudgetMode('total')"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                    :class="budgetMode === 'total' ? 'bg-white text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                <i class="fa-solid fa-wallet text-[11px]"></i>
                                <span>Total Rombongan</span>
                            </button>
                            <button type="button" @click="setBudgetMode('per_person')"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                    :class="budgetMode === 'per_person' ? 'bg-white text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                <i class="fa-solid fa-user-tag text-[11px]"></i>
                                <span>Per Orang (Per Pax)</span>
                            </button>
                        </div>

                        <!-- Mode: PER ORANG -->
                        <div x-show="budgetMode === 'per_person'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-ink/60 uppercase tracking-wider block">Anggaran Per Orang (IDR)</span>
                                    <span class="text-[11px] text-brand-600 font-semibold"
                                          x-text="formatRupiah(budgetPerPerson) + ' &times; ' + peopleCount + ' orang = Total ' + formatRupiah(budget)"></span>
                                </div>
                                <span class="font-display font-extrabold text-2xl text-brand-600" x-text="formatRupiah(budgetPerPerson) + ' / pax'"></span>
                            </div>

                            <input type="range" x-model.number="budgetPerPerson" @input="updateFromBudgetPerPerson()" min="100000" max="10000000" step="50000"
                                   class="w-full accent-brand-500 cursor-pointer">

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" @click="budgetPerPerson = 100000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp100rb / pax (Hemat)</button>
                                <button type="button" @click="budgetPerPerson = 300000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp300rb / pax</button>
                                <button type="button" @click="budgetPerPerson = 500000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp500rb / pax</button>
                                <button type="button" @click="budgetPerPerson = 1000000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp1 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 1750000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp1.75 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 3500000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp3.5 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 5000000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp5 Jt / pax</button>
                            </div>
                        </div>

                        <!-- Mode: TOTAL ROMBONGAN -->
                        <div x-show="budgetMode === 'total'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-ink/60 uppercase tracking-wider block">Total Anggaran Rombongan (IDR)</span>
                                    <span class="text-[11px] text-ink/40"
                                          x-text="'Setara ' + formatRupiah(Math.round(budget / (peopleCount || 1))) + ' per orang'"></span>
                                </div>
                                <span class="font-display font-extrabold text-2xl text-brand-600" x-text="formatRupiah(budget)"></span>
                            </div>

                            <input type="range" x-model.number="budget" @input="updateFromTotalBudget()" min="100000" max="25000000" step="50000"
                                   class="w-full accent-brand-500 cursor-pointer">

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" @click="budget = 100000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">100rb (Hemat)</button>
                                <button type="button" @click="budget = 500000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">500rb</button>
                                <button type="button" @click="budget = 1000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">1 Jt</button>
                                <button type="button" @click="budget = 2500000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">2.5 Jt</button>
                                <button type="button" @click="budget = 3500000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">3.5 Jt</button>
                                <button type="button" @click="budget = 5000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">5 Jt</button>
                                <button type="button" @click="budget = 10000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">10 Jt</button>
                            </div>
                        </div>

                        <!-- People Count & Budget Breakdown Calculation -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Jumlah Orang (1-10)</label>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="changePeople(-1)"
                                            class="w-10 h-10 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink cursor-pointer">-</button>
                                    <span class="font-display font-extrabold text-xl text-ink w-8 text-center" x-text="peopleCount"></span>
                                    <button type="button" @click="changePeople(1)"
                                            class="w-10 h-10 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink cursor-pointer">+</button>
                                    <span class="text-xs text-ink/60">Orang</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl border border-line bg-white space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] text-ink/40 uppercase font-bold tracking-wider">Perkiraan / Orang / Hari:</span>
                                    <span class="text-sm font-extrabold text-ink" x-text="formatRupiah(perPersonPerDay())"></span>
                                </div>
                                <div class="text-[11px] text-ink/60 font-semibold">Gaya Anggaran (Klik untuk atur cepat):</div>
                                <div class="flex flex-wrap gap-2 pt-0.5">
                                    <button type="button" @click="applyTierBudget('backpacker')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'backpacker' ? 'bg-amber-700 text-white border-amber-800 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-amber-400 hover:bg-amber-50'">
                                        <span>Hemat (Backpacker)</span>
                                        <span class="text-[11px] opacity-90">&ge;100rb</span>
                                    </button>
                                    <button type="button" @click="applyTierBudget('standar')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'standar' ? 'bg-brand-600 text-white border-brand-700 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-400 hover:bg-brand-50'">
                                        <span>Standar</span>
                                        <span class="text-[11px] opacity-90">~350rb</span>
                                    </button>
                                    <button type="button" @click="applyTierBudget('premium')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'premium' ? 'bg-ink text-white border-ink shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-ink/40 hover:bg-canvas'">
                                        <span>Premium</span>
                                        <span class="text-[11px] opacity-90">&ge;800rb</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" @click="step = 2" class="text-ink/60 hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="validateStep(4)"
                                    class="px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut: Preferensi</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Preferences & Style -->
                    <div x-show="step === 4" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 4 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Preferensi Gaya Liburan
                            </h2>
                            <p class="text-xs sm:text-sm text-ink/60">
                                Pilih gaya perjalanan agar rekomendasi itinerary sesuai keinginan Anda.
                            </p>
                        </div>

                        <!-- Styles Chips -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-ink">Gaya Liburan (Pilih beberapa)</label>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="s in ['Kuliner', 'Budaya & Sejarah', 'Alam & Pantai', 'Santai & Me Time', 'Petualangan', 'Foto Estetik', 'Belanja']">
                                    <button type="button" @click="toggleItem(styles, s)"
                                            class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                            :class="styles.includes(s) ? 'bg-brand-500 text-white shadow-sm' : 'bg-white text-ink-soft border border-line hover:border-brand-300'">
                                        <i x-show="styles.includes(s)" class="fa-solid fa-check text-[10px]"></i>
                                        <span x-text="s"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Transport Chips -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-ink">Pilihan Transportasi Lokal</label>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="t in ['Rental Mobil / Motor', 'Transportasi Umum', 'Taksi Online', 'Jalan Kaki']">
                                    <button type="button" @click="toggleItem(transports, t)"
                                            class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                            :class="transports.includes(t) ? 'bg-brand-500 text-white shadow-sm' : 'bg-white text-ink-soft border border-line hover:border-brand-300'">
                                        <i x-show="transports.includes(t)" class="fa-solid fa-check text-[10px]"></i>
                                        <span x-text="t"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Dietary Chips -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-ink">Preferensi Makanan</label>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="d in ['Halal', 'Vegetarian', 'Seafood', 'Bebas Alergi Kacang', 'Semua Jenis']">
                                    <button type="button" @click="toggleItem(dietary, d)"
                                            class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                            :class="dietary.includes(d) ? 'bg-brand-500 text-white shadow-sm' : 'bg-white text-ink-soft border border-line hover:border-brand-300'">
                                        <i x-show="dietary.includes(d)" class="fa-solid fa-check text-[10px]"></i>
                                        <span x-text="d"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-ink">Catatan Khusus (Maksimal 200 karakter)</label>
                            <textarea x-model="notes" maxlength="200" rows="3" placeholder="Contoh: Tolong sertakan kafe dengan pemandangan senja yang tenang..."
                                      class="w-full p-3.5 bg-white border border-gray-200 rounded-2xl text-xs text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500"></textarea>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" @click="step = 3" class="text-ink/60 hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="step = 5"
                                    class="px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Review & Konfirmasi</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 5: Review & Confirmation -->
                    <div x-show="step === 5" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>REVIEW AKHIR</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Periksa Kembali Rencana Anda
                            </h2>
                            <p class="text-xs sm:text-sm text-ink/60">
                                Pastikan seluruh parameter sudah sesuai sebelum diproses oleh AI.
                            </p>
                        </div>

                        <div class="space-y-3">
                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                                <div>
                                    <span class="text-[10px] text-ink/40 uppercase font-bold">Destinasi</span>
                                    <p class="text-sm font-bold text-ink" x-text="destination"></p>
                                </div>
                                <button type="button" @click="step = 1" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                                <div>
                                    <span class="text-[10px] text-ink/40 uppercase font-bold">Tanggal & Durasi</span>
                                    <p class="text-sm font-bold text-ink" x-text="startDate + ' s/d ' + endDate + ' (' + calcDuration() + ' Hari)'"></p>
                                </div>
                                <button type="button" @click="step = 2" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                                <div>
                                    <span class="text-[10px] text-ink/40 uppercase font-bold">Anggaran & Jumlah Orang</span>
                                    <p class="text-sm font-bold text-ink" x-text="formatRupiah(budget) + ' untuk ' + peopleCount + ' Orang'"></p>
                                </div>
                                <button type="button" @click="step = 3" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                                <div>
                                    <span class="text-[10px] text-ink/40 uppercase font-bold">Preferensi Gaya</span>
                                    <p class="text-xs font-semibold text-ink" x-text="styles.join(', ') || 'Standar'"></p>
                                </div>
                                <button type="button" @click="step = 4" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer">Ubah</button>
                            </div>
                        </div>

                        <?php if ($quota['remaining'] <= 0): ?>
                            <div class="p-4 rounded-2xl bg-danger-50 border border-danger-500/20 text-danger-500 text-xs font-bold flex items-center gap-2">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>Kuota generate harian Anda telah habis (0 tersisa). Kuota akan direset pukul 00:00 WIB.</span>
                            </div>
                        <?php endif; ?>

                        <div class="pt-6 flex justify-between items-center border-t border-gray-100">
                            <button type="button" @click="step = 4" class="text-ink/60 hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            
                            <button type="submit" <?= $quota['remaining'] <= 0 ? 'disabled' : '' ?>
                                    class="px-8 py-4 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 disabled:opacity-50 text-white font-extrabold text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Buat Itinerary Sekarang</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- RIGHT CARD: Sticky Live Trip Summary (Exactly as Figma) -->
            <div class="lg:col-span-4 sticky top-24 space-y-4">
                <div class="bg-white rounded-[28px] p-5 sm:p-6 border border-orange-100/60 shadow-[0_10px_35px_-5px_rgba(234,88,12,0.05),0_0_1px_1px_rgba(0,0,0,0.03)] space-y-5">
                    
                    <!-- Destination Hero Photo Preview with Overlays -->
                    <div class="relative aspect-[4/3] rounded-2xl overflow-hidden bg-[#20130a] flex items-center justify-center">
                        <template x-if="activePhoto">
                            <img :src="activePhoto" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!activePhoto">
                            <div class="text-center text-white/80 p-4">
                                <i class="fa-regular fa-compass text-3xl mb-1 text-brand-300"></i>
                                <p class="text-xs font-bold">Pilih Destinasi</p>
                            </div>
                        </template>

                        <!-- Warm gradient overlay -->
                        <div class="absolute inset-0 bg-gradient-to-t from-[#20130a]/95 via-[#20130a]/40 to-black/30"></div>

                        <!-- Concentric circular dashed arcs (radar/latitude graphic) in top right -->
                        <svg class="absolute -top-6 -right-6 w-36 h-36 pointer-events-none opacity-30" viewBox="0 0 100 100" fill="none">
                            <circle cx="80" cy="20" r="25" stroke="white" stroke-width="1" stroke-dasharray="3 3"/>
                            <circle cx="80" cy="20" r="45" stroke="white" stroke-width="1" stroke-dasharray="3 3"/>
                            <circle cx="80" cy="20" r="65" stroke="white" stroke-width="1" stroke-dasharray="3 3"/>
                        </svg>

                        <!-- Top Header: RINGKASAN PERJALANAN + Plane icon -->
                        <div class="absolute top-3.5 inset-x-3.5 flex items-center justify-between text-white z-10">
                            <div class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-widest text-white/90">
                                <span class="w-3.5 h-0.5 bg-white/80 rounded-full inline-block"></span>
                                <span>RINGKASAN PERJALANAN</span>
                            </div>
                            <i class="fa-solid fa-plane-departure text-white/80 text-xs"></i>
                        </div>

                        <!-- Bottom: Large Title & Landmark with Location Icon -->
                        <div class="absolute bottom-3.5 inset-x-3.5 text-white z-10 space-y-0.5">
                            <h3 class="font-display font-extrabold text-2xl text-white tracking-tight leading-tight" x-text="destination || 'Yogyakarta'"></h3>
                            <div class="flex items-center gap-1.5 text-xs text-white/85 font-medium">
                                <i class="fa-solid fa-location-dot text-[11px] text-brand-300"></i>
                                <span x-text="currentLandmark"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Details Rows (Durasi, Jam aktif, Budget, Rombongan) -->
                    <div class="space-y-3 text-xs pt-1">
                        <div class="flex items-center justify-between">
                            <span class="text-ink/60 font-medium flex items-center gap-2">
                                <i class="fa-regular fa-calendar-days text-brand-500 w-4"></i>
                                <span>Durasi</span>
                            </span>
                            <span class="font-bold text-ink" x-text="calcDuration() + ' hari'"></span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-ink/60 font-medium flex items-center gap-2">
                                <i class="fa-regular fa-clock text-brand-500 w-4"></i>
                                <span>Jam aktif</span>
                            </span>
                            <span class="font-bold text-ink" x-text="startTime + ' - ' + endTime"></span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-ink/60 font-medium flex items-center gap-2">
                                <i class="fa-solid fa-wallet text-brand-500 w-4"></i>
                                <span>Budget</span>
                            </span>
                            <span class="font-bold text-ink" x-text="formatBudgetShort(budget)"></span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-ink/60 font-medium flex items-center gap-2">
                                <i class="fa-solid fa-user-group text-brand-500 w-4"></i>
                                <span>Rombongan</span>
                            </span>
                            <span class="font-bold text-ink" x-text="peopleCount + ' orang'"></span>
                        </div>
                    </div>

                    <!-- Tags / Badges Row (Budaya, Kuliner, Sewamobil, Halal) -->
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <template x-for="tag in activeTags">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold text-brand-600 bg-brand-50/70 border border-brand-200/70" x-text="tag"></span>
                        </template>
                    </div>

                    <!-- Progress Wizard Bar at Bottom -->
                    <div class="pt-2 border-t border-gray-100 space-y-1.5">
                        <span class="text-[11px] text-ink/50 font-medium block">Progres wizard</span>
                        <div class="h-1.5 w-full bg-orange-100/80 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-brand-500 to-amber-500 rounded-full transition-all duration-300"
                                 :style="'width: ' + ((step) / 4 * 100) + '%'"></div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
function tripWizard() {
    return {
        plannerMode: 'wizard',
        quickPrompt: '',
        budgetMode: 'total',
        budgetPerPerson: Math.round(<?= (int) old('budget', 3500000) ?> / <?= (int) old('people_count', 2) ?>),
        step: 1,
        destination: <?= json_encode((string) ($prefilledDest ?: 'Yogyakarta')) ?>,
        startDate: <?= json_encode((string) old('start_date', date('Y-m-d', strtotime('+3 days')))) ?>,
        endDate: <?= json_encode((string) old('end_date', date('Y-m-d', strtotime('+5 days')))) ?>,
        startTime: <?= json_encode((string) old('start_time', '07:00')) ?>,
        endTime: <?= json_encode((string) old('end_time', '21:00')) ?>,
        budget: <?= (int) old('budget', 3500000) ?>,
        currency: 'IDR',
        peopleCount: <?= (int) old('people_count', 2) ?>,
        styles: <?= json_encode((array) old('style', ['Budaya', 'Kuliner'])) ?>,
        transports: <?= json_encode((array) old('transport', ['Sewamobil'])) ?>,
        dietary: <?= json_encode((array) old('dietary', ['Halal'])) ?>,
        notes: <?= json_encode((string) old('notes', '')) ?>,

        destLandmarks: {
            'Yogyakarta': 'Tugu Yogyakarta',
            'Bali': 'Pura Ulun Danu Beratan',
            'Labuan Bajo': 'Pulau Padar',
            'Bandung': 'Kawah Putih',
            'Malang': 'Gunung Bromo & Tugu',
            'Lombok': 'Segara Anak, Rinjani',
            'Danau Toba': 'Danau Toba & Samosir',
            'Raja Ampat': 'Kepulauan Wayag',
            'Depok': 'Masjid Kubah Emas & Danau UI',
            'Bogor': 'Kebun Raya & Puncak',
            'Jakarta': 'Monumen Nasional (Monas)',
            'Bekasi': 'Pusat Kota & Summarecon',
            'Tangerang': 'BSD City & Alam Sutera',
            'Surabaya': 'Jembatan Suramadu',
            'Semarang': 'Lawang Sewu & Simpang Lima',
            'Solo': 'Kraton Kasunanan Surakarta'
        },

        get currentLandmark() {
            if (!this.destination) return 'Tugu Yogyakarta';
            for (let k in this.destLandmarks) {
                if (this.destination.toLowerCase().includes(k.toLowerCase()) || k.toLowerCase().includes(this.destination.toLowerCase())) {
                    return this.destLandmarks[k];
                }
            }
            return this.destination + ', Indonesia';
        },

        get activeTags() {
            let tags = [];
            if (this.styles && this.styles.length > 0) {
                tags = tags.concat(this.styles.map(s => s.split(' ')[0].replace('&', '')));
            }
            if (this.transports && this.transports.length > 0) {
                tags = tags.concat(this.transports.map(t => {
                    if (t.toLowerCase().includes('rental') || t.toLowerCase().includes('sewa')) return 'Sewamobil';
                    return t.split(' ')[0];
                }));
            }
            if (this.dietary && this.dietary.length > 0) {
                tags = tags.concat(this.dietary.map(d => d.split(' ')[0]));
            }
            // Remove duplicates
            tags = [...new Set(tags)];
            if (tags.length === 0) {
                return ['Budaya', 'Kuliner', 'Sewamobil', 'Halal'];
            }
            return tags.slice(0, 5);
        },

        formatBudgetShort(num) {
            if (!num || num <= 0) return 'Rp0';
            if (num >= 1000000000) {
                let val = (num / 1000000000).toFixed(1).replace('.0', '').replace('.', ',');
                return 'Rp' + val + ' M';
            }
            if (num >= 1000000) {
                let val = (num / 1000000).toFixed(1).replace('.0', '').replace('.', ',');
                return 'Rp' + val + ' jt';
            }
            if (num >= 1000) {
                let val = (num / 1000).toFixed(0);
                return 'Rp' + val + ' rb';
            }
            return 'Rp ' + Number(num).toLocaleString('id-ID');
        },

        setBudgetMode(mode) {
            this.budgetMode = mode;
            if (mode === 'per_person') {
                this.budget = this.budgetPerPerson * this.peopleCount;
            } else {
                this.budgetPerPerson = Math.round(this.budget / (this.peopleCount || 1));
            }
        },

        updateFromBudgetPerPerson() {
            this.budget = this.budgetPerPerson * this.peopleCount;
        },

        updateFromTotalBudget() {
            this.budgetPerPerson = Math.round(this.budget / (this.peopleCount || 1));
        },

        changePeople(delta) {
            let next = this.peopleCount + delta;
            if (next >= 1 && next <= 10) {
                this.peopleCount = next;
                if (this.budgetMode === 'per_person') {
                    this.budget = this.budgetPerPerson * this.peopleCount;
                } else {
                    this.budgetPerPerson = Math.round(this.budget / (this.peopleCount || 1));
                }
            }
        },

        setQuickPrompt(txt) {
            this.quickPrompt = txt;
        },

        destPhotos: {
            'Yogyakarta': '<?= base_url('img/destinations/yogyakarta.jpg') ?>',
            'Bali': '<?= base_url('img/destinations/bali.jpg') ?>',
            'Labuan Bajo': '<?= base_url('img/destinations/labuan-bajo.jpg') ?>',
            'Bandung': '<?= base_url('img/destinations/bandung.jpg') ?>',
            'Malang': '<?= base_url('img/destinations/malang.jpg') ?>',
            'Lombok': '<?= base_url('img/destinations/lombok.jpg') ?>',
            'Danau Toba': '<?= base_url('img/destinations/danau-toba.jpg') ?>',
            'Raja Ampat': '<?= base_url('img/destinations/raja-ampat.jpg') ?>'
        },

        get activePhoto() {
            if (!this.destination) return this.destPhotos['Yogyakarta'];
            let d = this.destination.toLowerCase();
            for (let k in this.destPhotos) {
                if (d.includes(k.toLowerCase()) || k.toLowerCase().includes(d)) {
                    return this.destPhotos[k];
                }
            }
            if (/(papua|raja|ambon|banda|maluku|kei|morotai|sorong|sentani|jayapura)/.test(d)) return this.destPhotos['Raja Ampat'];
            if (/(komodo|bajo|padar|flores|sumba|alor|timor|kupang|kelimutu)/.test(d)) return this.destPhotos['Labuan Bajo'];
            if (/(sumatera|toba|samosir|padang|aceh|sabang|belitung|medan|palembang|lampung)/.test(d)) return this.destPhotos['Danau Toba'];
            if (/(lombok|rinjani|gili|mandalika)/.test(d)) return this.destPhotos['Lombok'];
            if (/(bali|ubud|kuta|sanur|uluwatu|penida)/.test(d)) return this.destPhotos['Bali'];
            if (/(bandung|lembang|ciwidey|bogor|depok|sawangan|bekasi|tangerang|jakarta|puncak|sukabumi|cianjur|cirebon|kawah)/.test(d)) return this.destPhotos['Bandung'];
            if (/(malang|bromo|surabaya|banyuwangi|ijen|baluran)/.test(d)) return this.destPhotos['Malang'];
            if (/(jogja|yogya|solo|semarang|dieng|borobudur|prambanan)/.test(d)) return this.destPhotos['Yogyakarta'];
            return this.destPhotos['Yogyakarta'];
        },

        calcDuration() {
            if (!this.startDate || !this.endDate) return 3;
            let s = new Date(this.startDate);
            let e = new Date(this.endDate);
            let diff = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
            if (isNaN(diff) || diff < 1) return 1;
            if (diff > 7) return 7;
            return diff;
        },

        perPersonPerDay() {
            let dur = this.calcDuration();
            let pp = this.peopleCount || 1;
            return Math.round(this.budget / (pp * dur));
        },

        tierBudget() {
            let daily = this.perPersonPerDay();
            if (daily < 300000) return { tier: 'backpacker', label: 'Hemat (Backpacker)', color: 'text-amber-600 bg-amber-50' };
            if (daily < 750000) return { tier: 'standar', label: 'Nyaman (Standar)', color: 'text-brand-600 bg-brand-50' };
            return { tier: 'premium', label: 'Leluasa (Premium)', color: 'text-purple-600 bg-purple-50' };
        },

        applyTierBudget(tier) {
            let dur = this.calcDuration();
            let pp = this.peopleCount || 1;
            let daily = 100000;
            if (tier === 'standar') daily = 350000;
            if (tier === 'premium') daily = 800000;

            this.budgetPerPerson = daily * dur;
            this.budget = this.budgetPerPerson * pp;
        },

        formatRupiah(num) {
            return 'Rp ' + Number(num).toLocaleString('id-ID');
        },

        selectTile(name) {
            this.destination = name;
        },

        toggleItem(arr, val) {
            let idx = arr.indexOf(val);
            if (idx > -1) arr.splice(idx, 1);
            else arr.push(val);
        },

        goToStep(target) {
            this.step = target;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        validateStep(targetStep) {
            if (this.step === 1) {
                if (!this.destination || this.destination.trim().length < 2) {
                    alert('Silakan isi atau pilih destinasi tujuan Anda.');
                    return false;
                }
            }
            if (this.step === 2) {
                if (!this.startDate || !this.endDate) {
                    alert('Silakan pilih tanggal keberangkatan dan kepulangan.');
                    return false;
                }
                let s = new Date(this.startDate);
                let e = new Date(this.endDate);
                if (e < s) {
                    alert('Tanggal kepulangan tidak boleh sebelum tanggal keberangkatan.');
                    return false;
                }
                let diff = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
                if (diff > 7) {
                    alert('Durasi liburan maksimal adalah 7 hari untuk kualitas hasil terbaik.');
                    return false;
                }
            }
            this.step = targetStep;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };
}
</script>
<?= $this->endSection() ?>
