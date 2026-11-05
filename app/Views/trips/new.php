<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $destConfig = new \Config\Destinations();
    $featuredDests = $destConfig->list;
    $prefilledDest = esc($this->data['prefilledDest'] ?? $_GET['destination'] ?? old('destination', ''));
    $llmService = new \App\Libraries\Llm\LlmService();
    $quota = $llmService->getQuotaStatus(auth()->id());
?>

<div class="max-w-7xl mx-auto space-y-6" x-data="tripWizard()">

    <!-- Page Header & Quota Notice -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-line pb-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-brand-600">Travel Planner</span>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-ink mt-0.5">Rancang Liburan Impian</h1>
        </div>

        <div class="flex items-center gap-2 px-4 py-2 bg-brand-50 border border-brand-200 rounded-full text-xs font-bold text-brand-700">
            <i class="fa-solid fa-bolt text-brand-500"></i>
            <span>Sisa Kuota: <?= $quota['remaining'] ?>/<?= $quota['quota_limit'] ?> Generate Hari Ini</span>
        </div>
    </div>

    <!-- Mode Selector: Wizard vs Single Prompt Mode -->
    <div class="flex items-center justify-center">
        <div class="p-1 bg-surface border border-line rounded-full shadow-soft flex items-center gap-1">
            <button type="button" @click="plannerMode = 'wizard'"
                    class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2"
                    :class="plannerMode === 'wizard' ? 'bg-brand-500 text-white shadow-soft' : 'text-ink-soft hover:text-brand-600'">
                <i class="fa-solid fa-list-check"></i>
                <span>Panduan Lengkap (5 Langkah)</span>
            </button>
            <button type="button" @click="plannerMode = 'prompt'"
                    class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2"
                    :class="plannerMode === 'prompt' ? 'bg-brand-500 text-white shadow-soft' : 'text-ink-soft hover:text-brand-600'">
                <i class="fa-solid fa-bolt text-yellow-300"></i>
                <span>Mode Cepat (Ketik Prompt Saja)</span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════ MODE CEPAT (PROMPT ONLY) ═══ -->
    <div x-show="plannerMode === 'prompt'" x-cloak class="max-w-3xl mx-auto space-y-6">
        <div class="bg-surface rounded-card border border-line p-6 sm:p-10 shadow-soft space-y-6">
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
                                class="px-3.5 py-1.5 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-[11px] transition">
                            🌴 Bali 3 Hari Romantis (Rp3 Jt)
                        </button>
                        <button type="button" @click="setQuickPrompt('Solo trip 2 hari ke Jogja budget 800rb hemat, suka candi prambanan, gudeg, dan kopi joss')"
                                class="px-3.5 py-1.5 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-[11px] transition">
                            🏛️ Jogja 2 Hari Budaya (Rp800rb)
                        </button>
                        <button type="button" @click="setQuickPrompt('Petualangan 4 hari ke Labuan Bajo budget 6 juta bertiga, trekking pulau padar dan snorkeling manta')"
                                class="px-3.5 py-1.5 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-[11px] transition">
                            🦎 Labuan Bajo 4 Hari (Rp6 Jt)
                        </button>
                        <button type="button" @click="setQuickPrompt('Liburan 2 hari ke Bandung hawa sejuk kawah putih dan kafe estetik berempat budget 2.5 juta')"
                                class="px-3.5 py-1.5 rounded-full bg-canvas border border-line hover:border-brand-300 hover:bg-brand-50 text-ink-soft text-[11px] transition">
                            ☕ Bandung 2 Hari Sejuk (Rp2.5 Jt)
                        </button>
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit"
                            class="w-full py-4 bg-brand-500 hover:bg-brand-600 text-white font-extrabold rounded-full text-sm sm:text-base transition shadow-lift hover:shadow-xl flex items-center justify-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles text-base"></i>
                        <span>Generate Itinerary Seketika</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════ MODE WIZARD 5-LANGKAH ═══ -->
    <div x-show="plannerMode === 'wizard'" class="space-y-6">

    <!-- Stepper (5 Steps: Destinasi, Waktu, Budget, Preferensi, Review) -->
    <div class="bg-surface rounded-2xl p-4 border border-line shadow-soft">
        <div class="flex justify-between items-center relative max-w-2xl mx-auto">
            <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-1 bg-line -z-0"></div>
            <div class="absolute left-6 top-1/2 -translate-y-1/2 h-1 bg-brand-500 transition-all duration-300 -z-0"
                 :style="'width: ' + ((step - 1) / 4 * 100) + '%'"></div>

            <template x-for="(sName, sIdx) in ['Destinasi', 'Waktu', 'Budget', 'Filter', 'Review']">
                <button type="button" @click="goToStep(sIdx + 1)"
                        class="relative z-10 flex flex-col items-center focus:outline-none"
                        :class="step >= (sIdx + 1) ? 'text-brand-600 font-bold' : 'text-ink-faint'">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition shadow-sm"
                          :class="step > (sIdx + 1) ? 'bg-brand-500 text-white' : (step === (sIdx + 1) ? 'bg-brand-500 text-white ring-4 ring-brand-200' : 'bg-canvas text-ink-soft border border-line')">
                        <span x-show="!(step > (sIdx + 1))" x-text="sIdx + 1"></span>
                        <i x-show="step > (sIdx + 1)" class="fa-solid fa-check text-[10px]"></i>
                    </span>
                    <span class="text-[11px] mt-1.5 hidden sm:inline" x-text="sName"></span>
                </button>
            </template>
        </div>
    </div>

    <!-- 2-COLUMN LAYOUT: Wizard (2/3) + Sticky Trip Summary (1/3) per design.md Section 8.7 -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: Wizard Form Card (8 Columns) -->
        <div class="lg:col-span-8 bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft">
            <form action="<?= site_url('/trips') ?>" method="post" id="plannerForm">
                <?= csrf_field() ?>

                <input type="hidden" name="destination" :value="destination">
                <input type="hidden" name="start_date" :value="startDate">
                <input type="hidden" name="end_date" :value="endDate">
                <input type="hidden" name="start_time" :value="startTime">
                <input type="hidden" name="end_time" :value="endTime">
                <input type="hidden" name="budget" :value="budget">
                <input type="hidden" name="currency" value="IDR">
                <input type="hidden" name="people_count" :value="peopleCount">

                <!-- Submit selected styles/transports/dietary as array fields -->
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

                <!-- STEP 1: DESTINASI DI SELURUH INDONESIA -->
                <div x-show="step === 1" class="space-y-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Langkah 1 dari 4</span>
                        <h2 class="font-display font-bold text-2xl text-ink mt-0.5">Kemana Anda Ingin Berlibur?</h2>
                        <p class="text-xs text-ink-soft mt-1">Pilih atau ketik kota, pulau, maupun destinasi wisata impian Anda di seluruh nusantara.</p>
                    </div>

                    <!-- Destination Text Input with Indonesian Autocomplete -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider">Nama Destinasi di Indonesia</label>
                            <span class="text-[11px] font-semibold text-brand-700 bg-brand-50 px-2.5 py-0.5 rounded-full border border-brand-200">
                                <i class="fa-solid fa-earth-asia mr-1"></i> Mendukung 38 Provinsi
                            </span>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-brand-500">
                                <i class="fa-solid fa-location-dot"></i>
                            </span>
                            <input type="text" x-model="destination" list="indonesia-destinations" 
                                   placeholder="Ketik kota/daerah wisata (cth: Sabang, Dieng, Wakatobi, Raja Ampat, Sumba, Belitung)..."
                                   class="w-full pl-11 pr-4 py-3.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                        </div>
                        <p class="text-[11px] text-ink-faint mt-1.5">
                            Bebas memasukkan nama kota, kabupaten, pulau, atau kawasan wisata apapun di seluruh Indonesia.
                        </p>
                    </div>

                    <!-- Autocomplete Datalist for All Indonesia Destinations -->
                    <datalist id="indonesia-destinations">
                        <?php foreach ($destConfig->allIndonesia as $destItem): ?>
                            <option value="<?= esc($destItem) ?>"><?= esc($destItem) ?>, Indonesia</option>
                        <?php endforeach; ?>
                    </datalist>

                    <!-- Jelajahi Destinasi Seluruh Indonesia (Filter per Wilayah) -->
                    <div class="space-y-3 pt-2" x-data="{ activeRegion: 'semua' }">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <label class="block text-xs font-bold text-ink-soft">Pilih Cepat Berdasarkan Wilayah Nusantara:</label>
                            <span class="text-[11px] text-ink-faint font-medium" x-text="activeRegion === 'semua' ? 'Menampilkan Destinasi Unggulan Populer' : 'Kawasan ' + activeRegion"></span>
                        </div>

                        <!-- Region Navigation Tabs -->
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1.5 scrollbar-none">
                            <button type="button" @click="activeRegion = 'semua'"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer"
                                    :class="activeRegion === 'semua' ? 'bg-brand-500 text-white shadow-soft' : 'bg-canvas hover:bg-brand-50 text-ink-soft border border-line'">
                                Populer
                            </button>
                            <?php foreach ($destConfig->regions as $regKey => $regData): ?>
                                <button type="button" @click="activeRegion = '<?= esc($regKey) ?>'"
                                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer"
                                        :class="activeRegion === '<?= esc($regKey) ?>' ? 'bg-brand-500 text-white shadow-soft' : 'bg-canvas hover:bg-brand-50 text-ink-soft border border-line'">
                                    <?= esc($regKey) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Tab 1: Default 8 Featured Popular Tiles -->
                        <div x-show="activeRegion === 'semua'" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <?php foreach ($featuredDests as $destKey => $destVal): ?>
                                <button type="button" @click="selectTile('<?= esc($destVal['name']) ?>')"
                                        class="group relative rounded-2xl overflow-hidden aspect-[4/3] border transition text-left cursor-pointer"
                                        :class="destination === '<?= esc($destVal['name']) ?>' ? 'border-brand-500 ring-2 ring-brand-500' : 'border-line hover:border-brand-300'">
                                    <img src="<?= esc($destVal['photo']) ?>" alt="<?= esc($destVal['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/30 to-transparent"></div>
                                    <div class="absolute bottom-2 inset-x-2 text-white">
                                        <p class="font-display font-bold text-xs leading-tight"><?= esc($destVal['name']) ?></p>
                                        <p class="text-[9px] text-white/70 truncate"><?= esc($destVal['object']) ?></p>
                                    </div>
                                    <div x-show="destination === '<?= esc($destVal['name']) ?>'" class="absolute top-2 right-2 w-5 h-5 rounded-full bg-brand-500 text-white flex items-center justify-center text-[10px]">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Specific Region Grids Across All Indonesia -->
                        <?php foreach ($destConfig->regions as $regKey => $regData): ?>
                            <div x-show="activeRegion === '<?= esc($regKey) ?>'" class="space-y-2">
                                <p class="text-[11px] text-ink-soft bg-brand-50/70 p-2.5 rounded-xl border border-brand-200/60">
                                    <span class="font-bold text-brand-700"><i class="fa-solid fa-map-location-dot mr-1"></i> <?= esc($regKey) ?>:</span> <?= esc($regData['desc']) ?>
                                </p>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                                    <?php foreach ($regData['items'] as $itemKey => $itemVal): ?>
                                        <button type="button" @click="selectTile('<?= esc($itemVal['name']) ?>')"
                                                class="group relative rounded-2xl overflow-hidden aspect-[4/3] border transition text-left cursor-pointer"
                                                :class="destination === '<?= esc($itemVal['name']) ?>' ? 'border-brand-500 ring-2 ring-brand-500' : 'border-line hover:border-brand-300'">
                                            <img src="<?= esc($itemVal['photo']) ?>" alt="<?= esc($itemVal['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                            <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/30 to-transparent"></div>
                                            <div class="absolute bottom-2 inset-x-2 text-white">
                                                <p class="font-display font-bold text-xs leading-tight"><?= esc($itemVal['name']) ?></p>
                                                <p class="text-[9px] text-white/70 truncate"><?= esc($itemVal['object']) ?></p>
                                            </div>
                                            <div x-show="destination === '<?= esc($itemVal['name']) ?>'" class="absolute top-2 right-2 w-5 h-5 rounded-full bg-brand-500 text-white flex items-center justify-center text-[10px]">
                                                <i class="fa-solid fa-check"></i>
                                            </div>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="button" @click="validateStep(2)"
                                class="px-7 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2 cursor-pointer">
                            <span>Lanjut: Atur Tanggal</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 2: TANGGAL & WAKTU -->
                <div x-show="step === 2" class="space-y-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Langkah 2 dari 4</span>
                        <h2 class="font-display font-bold text-2xl text-ink mt-0.5">Kapan Anda Berangkat & Pulang?</h2>
                        <p class="text-xs text-ink-soft mt-1">Pilih rentang tanggal liburan (1 sampai 7 hari) serta jam mulai dan selesai aktivitas harian.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Tanggal Berangkat</label>
                            <input type="date" x-model="startDate" required
                                   class="w-full px-4 py-3.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Tanggal Pulang</label>
                            <input type="date" x-model="endDate" required
                                   class="w-full px-4 py-3.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>

                    <!-- Duration Badge -->
                    <div class="p-4 rounded-2xl bg-brand-50 border border-brand-200 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-regular fa-calendar-days text-brand-500 text-lg"></i>
                            <div>
                                <span class="text-xs font-bold text-brand-900">Total Durasi Perjalanan:</span>
                                <span class="text-xs font-extrabold text-brand-600 ml-1" x-text="calcDuration() + ' Hari'"></span>
                            </div>
                        </div>
                        <span class="text-[11px] text-brand-700 font-semibold" x-show="!(calcDuration() > 7)">Memenuhi syarat (Maks. 7 Hari)</span>
                        <span class="text-[11px] text-danger-500 font-bold" x-show="calcDuration() > 7">Melebihi batas 7 hari!</span>
                    </div>

                    <!-- Daily Activity Hours -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Jam Mulai Harian</label>
                            <input type="time" x-model="startTime" class="w-full px-4 py-3 bg-canvas border border-line rounded-field text-sm font-semibold">
                            <span class="text-[10px] text-ink-faint">Waktu mulai jalan di pagi hari</span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Jam Selesai Harian</label>
                            <input type="time" x-model="endTime" class="w-full px-4 py-3 bg-canvas border border-line rounded-field text-sm font-semibold">
                            <span class="text-[10px] text-ink-faint">Waktu istirahat kembali ke penginapan</span>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-between">
                        <button type="button" @click="step = 1" class="px-5 py-2.5 border border-line text-ink-soft hover:bg-canvas text-xs font-bold rounded-full transition">
                            &larr; Kembali
                        </button>
                        <button type="button" @click="validateStep(3)"
                                class="px-7 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2">
                            <span>Lanjut: Anggaran</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 3: BUDGET & PEOPLE -->
                <div x-show="step === 3" class="space-y-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Langkah 3 dari 4</span>
                        <h2 class="font-display font-bold text-2xl text-ink mt-0.5">Berapa Anggaran Liburan Anda?</h2>
                        <p class="text-xs text-ink-soft mt-1">Pilih metode perhitungan anggaran: per orang atau total keseluruhan.</p>
                    </div>

                    <!-- Budget Calculation Mode Toggle: Total vs Per Person -->
                    <div class="flex items-center gap-2 p-1 bg-canvas border border-line rounded-xl w-fit">
                        <button type="button" @click="setBudgetMode('total')"
                                class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                                :class="budgetMode === 'total' ? 'bg-surface text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                            <i class="fa-solid fa-wallet text-[11px]"></i>
                            <span>Total Rombongan</span>
                        </button>
                        <button type="button" @click="setBudgetMode('per_person')"
                                class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                                :class="budgetMode === 'per_person' ? 'bg-surface text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                            <i class="fa-solid fa-user-tag text-[11px]"></i>
                            <span>Per Orang (Per Pax)</span>
                        </button>
                    </div>

                    <!-- Hidden inputs sent to server -->
                    <input type="hidden" name="budget" :value="budget">
                    <input type="hidden" name="budget_mode" :value="budgetMode">

                    <!-- Mode: PER ORANG -->
                    <div x-show="budgetMode === 'per_person'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-ink-soft uppercase tracking-wider block">Anggaran Per Orang (IDR)</span>
                                <span class="text-[11px] text-brand-600 font-semibold"
                                      x-text="formatRupiah(budgetPerPerson) + ' &times; ' + peopleCount + ' orang = Total ' + formatRupiah(budget)"></span>
                            </div>
                            <span class="font-display font-extrabold text-2xl text-brand-600" x-text="formatRupiah(budgetPerPerson) + ' / pax'"></span>
                        </div>

                        <!-- Per Person Slider (Rp300rb - Rp10jt) -->
                        <input type="range" x-model.number="budgetPerPerson" @input="updateFromBudgetPerPerson()" min="300000" max="10000000" step="50000"
                               class="w-full accent-brand-500 cursor-pointer">

                        <!-- Preset Buttons Per Person -->
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" @click="budgetPerPerson = 500000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">Rp500rb / pax</button>
                            <button type="button" @click="budgetPerPerson = 1000000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">Rp1 Jt / pax</button>
                            <button type="button" @click="budgetPerPerson = 2000000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">Rp2 Jt / pax</button>
                            <button type="button" @click="budgetPerPerson = 3500000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">Rp3.5 Jt / pax</button>
                            <button type="button" @click="budgetPerPerson = 5000000; updateFromBudgetPerPerson()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">Rp5 Jt / pax</button>
                        </div>
                    </div>

                    <!-- Mode: TOTAL ROMBONGAN -->
                    <div x-show="budgetMode === 'total'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-ink-soft uppercase tracking-wider block">Total Anggaran Rombongan (IDR)</span>
                                <span class="text-[11px] text-ink-faint"
                                      x-text="'Setara ' + formatRupiah(Math.round(budget / (peopleCount || 1))) + ' per orang'"></span>
                            </div>
                            <span class="font-display font-extrabold text-2xl text-brand-600" x-text="formatRupiah(budget)"></span>
                        </div>

                        <!-- Budget Slider (Rp500rb - Rp25jt) per Section 8.7 -->
                        <input type="range" x-model.number="budget" @input="updateFromTotalBudget()" min="500000" max="25000000" step="100000"
                               class="w-full accent-brand-500 cursor-pointer">

                        <!-- Preset Buttons -->
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" @click="budget = 1000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">1 Jt</button>
                            <button type="button" @click="budget = 2500000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">2.5 Jt</button>
                            <button type="button" @click="budget = 5000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">5 Jt</button>
                            <button type="button" @click="budget = 10000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">10 Jt</button>
                            <button type="button" @click="budget = 15000000; updateFromTotalBudget()" class="px-3 py-1 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand-500 transition">15 Jt</button>
                        </div>
                    </div>

                    <!-- People Count & Budget Breakdown Calculation -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Jumlah Orang (1-10)</label>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="changePeople(-1)"
                                        class="w-10 h-10 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink">-</button>
                                <span class="font-display font-extrabold text-xl text-ink w-8 text-center" x-text="peopleCount"></span>
                                <button type="button" @click="changePeople(1)"
                                        class="w-10 h-10 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink">+</button>
                                <span class="text-xs text-ink-soft">Orang</span>
                            </div>
                        </div>

                        <!-- Live Category Tier (Hemat, Nyaman, Leluasa) per Section 8.7 -->
                        <div class="p-4 rounded-2xl border border-line bg-surface space-y-1">
                            <span class="text-[10px] text-ink-faint uppercase font-bold tracking-wider">Perkiraan Biaya / Orang / Hari:</span>
                            <p class="text-sm font-bold text-ink" x-text="formatRupiah(perPersonPerDay())"></p>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="tierBudget().color" x-text="tierBudget().label"></span>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-between">
                        <button type="button" @click="step = 2" class="px-5 py-2.5 border border-line text-ink-soft hover:bg-canvas text-xs font-bold rounded-full transition">
                            &larr; Kembali
                        </button>
                        <button type="button" @click="validateStep(4)"
                                class="px-7 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2">
                            <span>Lanjut: Preferensi</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 4: PREFERENSI & FILTER -->
                <div x-show="step === 4" class="space-y-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Langkah 4 dari 4</span>
                        <h2 class="font-display font-bold text-2xl text-ink mt-0.5">Preferensi & Catatan Tambahan</h2>
                        <p class="text-xs text-ink-soft mt-1">Pilih gaya perjalanan agar rekomendasi itinerary sesuai keinginan Anda.</p>
                    </div>

                    <!-- Styles Chips -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-ink uppercase tracking-wider">Gaya Liburan (Pilih beberapa)</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="s in ['Kuliner', 'Budaya & Sejarah', 'Alam & Pantai', 'Santai & Me Time', 'Petualangan', 'Foto Estetik', 'Belanja']">
                                <button type="button" @click="toggleItem(styles, s)"
                                        class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5"
                                        :class="styles.includes(s) ? 'bg-brand-500 text-white shadow-sm' : 'bg-canvas text-ink-soft border border-line hover:border-brand-300'">
                                    <i x-show="styles.includes(s)" class="fa-solid fa-check text-[10px]"></i>
                                    <span x-text="s"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Transport Chips -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-ink uppercase tracking-wider">Pilihan Transportasi Lokal</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="t in ['Rental Mobil / Motor', 'Transportasi Umum', 'Taksi Online', 'Jalan Kaki']">
                                <button type="button" @click="toggleItem(transports, t)"
                                        class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5"
                                        :class="transports.includes(t) ? 'bg-brand-500 text-white shadow-sm' : 'bg-canvas text-ink-soft border border-line hover:border-brand-300'">
                                    <i x-show="transports.includes(t)" class="fa-solid fa-check text-[10px]"></i>
                                    <span x-text="t"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Dietary Chips -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-ink uppercase tracking-wider">Preferensi Makanan</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="d in ['Halal', 'Vegetarian', 'Seafood', 'Bebas Alergi Kacang', 'Semua Jenis']">
                                <button type="button" @click="toggleItem(dietary, d)"
                                        class="px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5"
                                        :class="dietary.includes(d) ? 'bg-brand-500 text-white shadow-sm' : 'bg-canvas text-ink-soft border border-line hover:border-brand-300'">
                                    <i x-show="dietary.includes(d)" class="fa-solid fa-check text-[10px]"></i>
                                    <span x-text="d"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-ink uppercase tracking-wider">Catatan Khusus (Maksimal 200 karakter)</label>
                        <textarea x-model="notes" maxlength="200" rows="3" placeholder="Contoh: Tolong sertakan pantai tersembunyi yang sepi di pagi hari..."
                                  class="w-full p-3 bg-canvas border border-line rounded-field text-xs text-ink focus:ring-2 focus:ring-brand-500"></textarea>
                    </div>

                    <div class="pt-4 flex justify-between">
                        <button type="button" @click="step = 3" class="px-5 py-2.5 border border-line text-ink-soft hover:bg-canvas text-xs font-bold rounded-full transition">
                            &larr; Kembali
                        </button>
                        <button type="button" @click="step = 5"
                                class="px-7 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2">
                            <span>Review & Rencanakan</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>
                </div>

                <!-- STEP 5: REVIEW & KONFIRMASI -->
                <div x-show="step === 5" class="space-y-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Review Akhir</span>
                        <h2 class="font-display font-bold text-2xl text-ink mt-0.5">Periksa Kembali Rencana Anda</h2>
                        <p class="text-xs text-ink-soft mt-1">Pastikan seluruh parameter sudah sesuai sebelum diproses oleh AI.</p>
                    </div>

                    <div class="space-y-3">
                        <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                            <div>
                                <span class="text-[10px] text-ink-faint uppercase font-bold">Destinasi</span>
                                <p class="text-sm font-bold text-ink" x-text="destination"></p>
                            </div>
                            <button type="button" @click="step = 1" class="text-xs font-bold text-brand-600 hover:underline">Ubah</button>
                        </div>

                        <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                            <div>
                                <span class="text-[10px] text-ink-faint uppercase font-bold">Tanggal & Durasi</span>
                                <p class="text-sm font-bold text-ink" x-text="startDate + ' s/d ' + endDate + ' (' + calcDuration() + ' Hari)'"></p>
                            </div>
                            <button type="button" @click="step = 2" class="text-xs font-bold text-brand-600 hover:underline">Ubah</button>
                        </div>

                        <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                            <div>
                                <span class="text-[10px] text-ink-faint uppercase font-bold">Anggaran & Jumlah Orang</span>
                                <p class="text-sm font-bold text-ink" x-text="formatRupiah(budget) + ' untuk ' + peopleCount + ' Orang'"></p>
                            </div>
                            <button type="button" @click="step = 3" class="text-xs font-bold text-brand-600 hover:underline">Ubah</button>
                        </div>

                        <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center">
                            <div>
                                <span class="text-[10px] text-ink-faint uppercase font-bold">Preferensi Gaya</span>
                                <p class="text-xs font-semibold text-ink" x-text="styles.join(', ') || 'Standar'"></p>
                            </div>
                            <button type="button" @click="step = 4" class="text-xs font-bold text-brand-600 hover:underline">Ubah</button>
                        </div>
                    </div>

                    <?php if ($quota['remaining'] <= 0): ?>
                        <div class="p-4 rounded-2xl bg-danger-50 border border-danger-500/20 text-danger-500 text-xs font-bold flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Kuota generate harian Anda telah habis (0 tersisa). Kuota akan direset pukul 00:00 WIB.</span>
                        </div>
                    <?php endif; ?>

                    <div class="pt-4 flex justify-between items-center">
                        <button type="button" @click="step = 4" class="px-5 py-2.5 border border-line text-ink-soft hover:bg-canvas text-xs font-bold rounded-full transition">
                            &larr; Kembali
                        </button>
                        
                        <button type="submit" <?= $quota['remaining'] <= 0 ? 'disabled' : '' ?>
                                class="px-8 py-4 bg-brand-500 hover:bg-brand-600 disabled:opacity-50 text-white font-bold text-sm rounded-full shadow-lift transition flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>Buat Itinerary Sekarang</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right: Sticky Live Trip Summary (1/3 - 4 Columns) per design.md Section 8.7 -->
        <div class="lg:col-span-4 sticky top-28 space-y-4">
            <div class="bg-surface rounded-card border border-line p-5 shadow-soft overflow-hidden space-y-4">
                
                <!-- Destination Photo Header Preview -->
                <div class="relative aspect-[16/9] rounded-2xl overflow-hidden bg-gradient-to-tr from-brand-600 to-amber-500 flex items-center justify-center">
                    <template x-if="activePhoto">
                        <img :src="activePhoto" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!activePhoto">
                        <div class="text-center text-white/80 p-4">
                            <i class="fa-regular fa-compass text-3xl mb-1"></i>
                            <p class="text-xs font-bold">Pilih Destinasi</p>
                        </div>
                    </template>
                    <div class="absolute inset-0 bg-gradient-to-t from-brand-900/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-3 left-3 text-white">
                        <span class="text-[9px] uppercase font-bold tracking-wider text-brand-300">Ringkasan Perjalanan</span>
                        <h4 class="font-display font-bold text-lg leading-tight" x-text="destination || 'Belum Dipilih'"></h4>
                    </div>
                </div>

                <!-- Live Summary Rows -->
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between items-center py-1.5 border-b border-line/60">
                        <span class="text-ink-soft">Durasi:</span>
                        <span class="font-bold text-ink" x-text="calcDuration() + ' Hari'"></span>
                    </div>

                    <div class="flex justify-between items-center py-1.5 border-b border-line/60">
                        <span class="text-ink-soft">Jadwal:</span>
                        <span class="font-bold text-ink" x-text="startTime + ' - ' + endTime"></span>
                    </div>

                    <div class="flex justify-between items-center py-1.5 border-b border-line/60">
                        <span class="text-ink-soft">Jumlah Orang:</span>
                        <span class="font-bold text-ink" x-text="peopleCount + ' Orang'"></span>
                    </div>

                    <div class="flex justify-between items-center py-1.5 border-b border-line/60">
                        <span class="text-ink-soft">Total Anggaran:</span>
                        <span class="font-bold text-brand-600" x-text="formatRupiah(budget)"></span>
                    </div>

                    <div class="flex justify-between items-center py-1.5">
                        <span class="text-ink-soft">Kategori Anggaran:</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="tierBudget().color" x-text="tierBudget().label"></span>
                    </div>
                </div>

                <div class="pt-2 border-t border-line text-[11px] text-ink-faint leading-relaxed">
                    <i class="fa-solid fa-circle-info mr-1 text-brand-500"></i>
                    AI akan mengoptimalkan rute perjalanan berdasarkan jam dan anggaran Anda.
                </div>
            </div>
        </div>

    </div>
    </div> <!-- Close x-show="plannerMode === 'wizard'" -->
</div>

<script>
function tripWizard() {
    return {
        plannerMode: 'wizard',
        quickPrompt: '',
        budgetMode: 'total',
        budgetPerPerson: Math.round(<?= (int) old('budget', 3500000) ?> / <?= (int) old('people_count', 2) ?>),
        step: 1,
        destination: <?= json_encode((string) $prefilledDest) ?>,
        startDate: <?= json_encode((string) old('start_date', date('Y-m-d', strtotime('+3 days')))) ?>,
        endDate: <?= json_encode((string) old('end_date', date('Y-m-d', strtotime('+5 days')))) ?>,
        startTime: <?= json_encode((string) old('start_time', '08:00')) ?>,
        endTime: <?= json_encode((string) old('end_time', '21:00')) ?>,
        budget: <?= (int) old('budget', 3500000) ?>,
        currency: 'IDR',
        peopleCount: <?= (int) old('people_count', 2) ?>,
        styles: <?= json_encode((array) old('style', ['Kuliner', 'Santai'])) ?>,
        transports: <?= json_encode((array) old('transport', ['Rental Mobil / Motor'])) ?>,
        dietary: <?= json_encode((array) old('dietary', ['Halal'])) ?>,
        notes: <?= json_encode((string) old('notes', '')) ?>,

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
            if (!this.destination) return '';
            let d = this.destination.toLowerCase();
            for (let k in this.destPhotos) {
                if (d.includes(k.toLowerCase()) || k.toLowerCase().includes(d)) {
                    return this.destPhotos[k];
                }
            }
            // Smart Indonesian regional fallback matching
            if (/(papua|raja|ambon|banda|maluku|kei|morotai|sorong|sentani|jayapura)/.test(d)) return this.destPhotos['Raja Ampat'];
            if (/(komodo|bajo|padar|flores|sumba|alor|timor|kupang|kelimutu)/.test(d)) return this.destPhotos['Labuan Bajo'];
            if (/(sumatera|toba|samosir|padang|aceh|sabang|belitung|medan|palembang|lampung)/.test(d)) return this.destPhotos['Danau Toba'];
            if (/(lombok|rinjani|gili|mandalika)/.test(d)) return this.destPhotos['Lombok'];
            if (/(bali|ubud|kuta|sanur|uluwatu|penida)/.test(d)) return this.destPhotos['Bali'];
            if (/(bandung|lembang|ciwidey|bogor|kawah|jakarta)/.test(d)) return this.destPhotos['Bandung'];
            if (/(malang|bromo|surabaya|banyuwangi|ijen|baluran)/.test(d)) return this.destPhotos['Malang'];
            if (/(jogja|yogya|solo|semarang|dieng|borobudur|prambanan)/.test(d)) return this.destPhotos['Yogyakarta'];
            return this.destPhotos['Bali'];
        },

        calcDuration() {
            if (!this.startDate || !this.endDate) return 1;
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
            if (daily < 300000) return { label: 'Hemat (Backpacker)', color: 'text-amber-600 bg-amber-50' };
            if (daily < 750000) return { label: 'Nyaman (Standar)', color: 'text-brand-600 bg-brand-50' };
            return { label: 'Leluasa (Premium)', color: 'text-purple-600 bg-purple-50' };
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
            if (target < this.step) {
                this.step = target;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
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
