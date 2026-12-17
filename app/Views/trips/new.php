<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $destConfig = new \Config\Destinations();
    $queryDestRaw = $this->data['prefilledDest'] ?? ($_GET['destination'] ?? old('destination', ''));
    $hasQueryDest = trim((string) $queryDestRaw) !== '';
    $prefilledDest = esc($hasQueryDest ? trim((string) $queryDestRaw) : 'Yogyakarta');
    $llmService = new \App\Libraries\Llm\LlmService();
    $quota = $llmService->getQuotaStatus(auth()->id());

    // Featured destinations enriched with per-person/day & lodging minimums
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

    foreach ($figmaDestinations as &$fd) {
        $fd['min_daily'] = \Config\Destinations::getMinBudgetPerDay($fd['name']);
        $fd['min_lodging'] = \Config\Destinations::getMinLodgingPerNight($fd['name']);
    }
    unset($fd);

    $cityMinBudgetsMap = [];
    foreach ($destConfig->allIndonesia as $cityName) {
        $cityMinBudgetsMap[strtolower($cityName)] = \Config\Destinations::getMinBudgetPerDay($cityName);
    }
    foreach ($figmaDestinations as $fd) {
        $cityMinBudgetsMap[strtolower($fd['name'])] = $fd['min_daily'];
    }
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

                    <!-- Step 1: Wallet/Budget (Budget-First) -->
                    <button type="button" @click="goToStep(1)" aria-label="Langkah 1: Anggaran & Rombongan"
                            class="relative z-10 focus:outline-none cursor-pointer w-11 h-11 flex items-center justify-center">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold transition shadow-sm"
                              :class="step === 1 ? 'bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30' : (step > 1 ? 'bg-brand-500 text-white' : 'w-9 h-9 rounded-xl bg-white border border-gray-200 text-ink/40')">
                            <i class="fa-solid fa-wallet"></i>
                        </span>
                    </button>

                    <!-- Step 2: Calendar -->
                    <button type="button" @click="goToStep(2)" aria-label="Langkah 2: Tanggal & Durasi"
                            class="relative z-10 focus:outline-none cursor-pointer w-11 h-11 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 2 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 2 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/40')">
                            <i class="fa-regular fa-calendar-days"></i>
                        </span>
                    </button>

                    <!-- Step 3: Location Pin (Budget-Matched Destination) -->
                    <button type="button" @click="goToStep(3)" aria-label="Langkah 3: Rekomendasi Destinasi"
                            class="relative z-10 focus:outline-none cursor-pointer w-11 h-11 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 3 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 3 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/40')">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                    </button>

                    <!-- Step 4: Sliders/Filter -->
                    <button type="button" @click="goToStep(4)" aria-label="Langkah 4: Preferensi"
                            class="relative z-10 focus:outline-none cursor-pointer w-11 h-11 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 4 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : (step > 4 ? 'bg-brand-500 text-white shadow-sm' : 'bg-white border border-gray-200 text-ink/40')">
                            <i class="fa-solid fa-sliders"></i>
                        </span>
                    </button>

                    <!-- Step 5: Checkmark (Final) -->
                    <button type="button" @click="goToStep(5)" aria-label="Langkah 5: Review Akhir"
                            class="relative z-10 focus:outline-none cursor-pointer w-11 h-11 flex items-center justify-center">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition"
                              :class="step === 5 ? 'w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white shadow-md shadow-brand-500/30 text-sm' : 'bg-white border border-gray-200 text-ink/40')">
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
                    <input type="hidden" name="include_lodging" :value="includeLodging">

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

                    <!-- Step 1: Budget & Travelers FIRST -->
                    <div x-show="step === 1" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 1 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Tentukan Anggaran Anda Dulu
                            </h2>
                            <p class="text-xs sm:text-sm text-ink-soft">
                                Masukkan batas budget dan jumlah rombongan agar kami rekomendasikan destinasi & penginapan yang paling pas tanpa jebol anggaran.
                            </p>
                        </div>

                        <?php if ($hasQueryDest): ?>
                            <div class="p-3.5 rounded-2xl bg-brand-50 border border-brand-200 text-xs text-brand-900 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-compass text-brand-600"></i>
                                    <span>Destinasi pilihan awal dari Explore: <strong><?= $prefilledDest ?></strong> (Min. <strong class="tabular-nums" x-text="formatRupiah(getDestMinDaily('<?= $prefilledDest ?>'))"></strong>/org/hr).</span>
                                </div>
                                <button type="button" @click="fitBudgetToDest('<?= $prefilledDest ?>')"
                                        class="px-3 py-1 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-[11px] cursor-pointer">
                                    Pas-kan Budget ke <?= $prefilledDest ?>
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Budget Calculation Mode Toggle -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2 p-1 bg-canvas border border-line rounded-2xl w-fit">
                                <button type="button" @click="setBudgetMode('total')"
                                        class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                        :class="budgetMode === 'total' ? 'bg-white text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                    <i class="fa-solid fa-wallet text-[11px]"></i>
                                    <span>Total Rombongan</span>
                                </button>
                                <button type="button" @click="setBudgetMode('per_person')"
                                        class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
                                        :class="budgetMode === 'per_person' ? 'bg-white text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                    <i class="fa-solid fa-user-tag text-[11px]"></i>
                                    <span>Per Orang (Per Pax)</span>
                                </button>
                            </div>

                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border"
                                 :class="affordableCount() > 0 ? 'bg-success-50 border-success-500/20 text-success-600' : 'bg-amber-50 border-amber-300 text-amber-800'">
                                <i class="fa-solid fa-map-pin"></i>
                                <span x-text="affordableCount() + ' dari 8 destinasi unggulan sesuai budget'"></span>
                            </div>
                        </div>

                        <!-- Mode: PER ORANG -->
                        <div x-show="budgetMode === 'per_person'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-ink-soft uppercase tracking-wider block">Anggaran Per Orang (IDR)</span>
                                    <span class="text-[11px] text-brand-700 font-semibold tabular-nums"
                                          x-text="formatRupiah(budgetPerPerson) + ' × ' + peopleCount + ' orang = Total ' + formatRupiah(budget)"></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="number" x-model.number="budgetPerPerson" @input="updateFromBudgetPerPerson()" min="100000" max="50000000" step="50000"
                                           aria-label="Nominal budget per orang"
                                           class="w-40 px-3 py-2 rounded-xl border border-line bg-white font-display font-bold text-base text-brand-700 tabular-nums text-right">
                                </div>
                            </div>

                            <input type="range" x-model.number="budgetPerPerson" @input="updateFromBudgetPerPerson()" min="100000" max="10000000" step="50000"
                                   aria-label="Geser anggaran per orang"
                                   class="w-full accent-brand-500 cursor-pointer">

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" @click="budgetPerPerson = 250000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp250rb / pax</button>
                                <button type="button" @click="budgetPerPerson = 500000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp500rb / pax</button>
                                <button type="button" @click="budgetPerPerson = 1000000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp1 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 1750000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp1.75 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 3500000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp3.5 Jt / pax</button>
                                <button type="button" @click="budgetPerPerson = 5000000; updateFromBudgetPerPerson()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">Rp5 Jt / pax</button>
                            </div>
                        </div>

                        <!-- Mode: TOTAL ROMBONGAN -->
                        <div x-show="budgetMode === 'total'" class="p-6 rounded-2xl bg-canvas border border-line space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-ink-soft uppercase tracking-wider block">Total Anggaran Rombongan (IDR)</span>
                                    <span class="text-[11px] text-ink-soft tabular-nums"
                                          x-text="'Setara ' + formatRupiah(Math.round(budget / (peopleCount || 1))) + ' per orang'"></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="number" x-model.number="budget" @input="updateFromTotalBudget()" min="100000" max="100000000" step="50000"
                                           aria-label="Nominal total anggaran"
                                           class="w-44 px-3 py-2 rounded-xl border border-line bg-white font-display font-bold text-base text-brand-700 tabular-nums text-right">
                                </div>
                            </div>

                            <input type="range" x-model.number="budget" @input="updateFromTotalBudget()" min="100000" max="25000000" step="50000"
                                   aria-label="Geser total anggaran"
                                   class="w-full accent-brand-500 cursor-pointer">

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" @click="budget = 500000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">500rb (Super Hemat)</button>
                                <button type="button" @click="budget = 1000000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">1 Jt</button>
                                <button type="button" @click="budget = 2000000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">2 Jt</button>
                                <button type="button" @click="budget = 3500000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">3.5 Jt</button>
                                <button type="button" @click="budget = 5000000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">5 Jt</button>
                                <button type="button" @click="budget = 10000000; updateFromTotalBudget()" class="min-h-[36px] px-3 py-1 rounded-full text-xs font-bold border border-line bg-white hover:border-brand-500 transition cursor-pointer">10 Jt</button>
                            </div>
                        </div>

                        <!-- People Count & Budget Breakdown Calculation -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl border border-line bg-white">
                                <label class="block text-xs font-bold text-ink mb-2">Jumlah Orang (1-10)</label>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="changePeople(-1)" aria-label="Kurangi jumlah orang"
                                            class="w-11 h-11 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink cursor-pointer">-</button>
                                    <span class="font-display font-extrabold text-xl text-ink w-8 text-center tabular-nums" x-text="peopleCount"></span>
                                    <button type="button" @click="changePeople(1)" aria-label="Tambah jumlah orang"
                                            class="w-11 h-11 rounded-full border border-line bg-canvas hover:bg-brand-50 font-bold text-ink cursor-pointer">+</button>
                                    <span class="text-xs text-ink-soft">Orang</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl border border-line bg-white space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] text-ink-soft uppercase font-bold tracking-wider">Daya Beli / Org / Hari:</span>
                                    <span class="text-sm font-extrabold text-brand-700 tabular-nums" x-text="formatRupiah(perPersonPerDay())"></span>
                                </div>
                                <div class="text-[11px] text-ink-soft font-semibold">Gaya Anggaran (Atur Cepat):</div>
                                <div class="flex flex-wrap gap-2 pt-0.5">
                                    <button type="button" @click="applyTierBudget('backpacker')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'backpacker' ? 'bg-amber-700 text-white border-amber-800 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-amber-400 hover:bg-amber-50'">
                                        <span>Hemat</span>
                                        <span class="text-[11px] opacity-90">~250rb</span>
                                    </button>
                                    <button type="button" @click="applyTierBudget('standar')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'standar' ? 'bg-brand-600 text-white border-brand-700 shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-brand-400 hover:bg-brand-50'">
                                        <span>Standar</span>
                                        <span class="text-[11px] opacity-90">~450rb</span>
                                    </button>
                                    <button type="button" @click="applyTierBudget('premium')"
                                            class="min-h-[40px] px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
                                            :class="tierBudget().tier === 'premium' ? 'bg-ink text-white border-ink shadow-sm' : 'bg-canvas text-ink-soft border-line hover:border-ink/40 hover:bg-canvas'">
                                        <span>Premium</span>
                                        <span class="text-[11px] opacity-90">&ge;900rb</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" disabled class="text-ink/30 text-xs font-semibold flex items-center gap-1.5 cursor-not-allowed min-h-[44px]">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>
                            <button type="button" @click="validateStep(2)"
                                    class="min-h-[44px] px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut: Tanggal & Durasi</span>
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
                            <p class="text-xs sm:text-sm text-ink-soft">
                                Durasi menentukan kebutuhan penginapan (<span class="font-bold text-ink" x-text="calcNights() + ' malam'"></span>) dan filter destinasi sesuai budget harian Anda.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Tanggal Berangkat</label>
                                <input type="date" x-model="startDate" required
                                       :min="minStartDate" :max="maxStartDate"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Tanggal Pulang</label>
                                <input type="date" x-model="endDate" required
                                       :min="startDate || minStartDate" max="<?= date('Y-m-d', strtotime('+371 days')) ?>"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                        </div>
                        <p class="text-[11px] text-ink-soft -mt-3 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-brand-500"></i>
                            <span>Periode keberangkatan tersedia mulai hari ini hingga 12 bulan ke depan (maks. 7 hari/trip) agar ketersediaan penginapan Booking.com &amp; estimasi biaya tetap valid.</span>
                        </p>

                        <!-- Duration & Per-Day Budget Allocation Badge -->
                        <div class="p-4 rounded-2xl bg-brand-50/80 border border-brand-200/80 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-regular fa-calendar-days text-brand-600 text-lg"></i>
                                <div>
                                    <span class="text-xs font-bold text-brand-900">Durasi & Akomodasi:</span>
                                    <span class="text-xs font-extrabold text-brand-700 ml-1 tabular-nums" x-text="calcDuration() + ' Hari (' + calcNights() + ' Malam)'"></span>
                                </div>
                            </div>
                            <div class="text-xs font-bold text-brand-900 tabular-nums">
                                <span>Daya beli: </span>
                                <span class="text-brand-700 font-extrabold" x-text="formatRupiah(perPersonPerDay()) + '/org/hr'"></span>
                            </div>
                        </div>

                        <!-- Daily Activity Hours -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Jam Mulai Harian</label>
                                <input type="time" x-model="startTime" class="w-full min-h-[44px] px-4 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-semibold">
                                <span class="text-[11px] text-ink-soft mt-1 block">Waktu mulai aktivitas di pagi hari</span>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink mb-2">Jam Selesai Harian</label>
                                <input type="time" x-model="endTime" class="w-full min-h-[44px] px-4 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-semibold">
                                <span class="text-[11px] text-ink-soft mt-1 block">Waktu istirahat kembali ke penginapan</span>
                            </div>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" @click="step = 1" class="min-h-[44px] text-ink-soft hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali: Budget</span>
                            </button>
                            <button type="button" @click="validateStep(3)"
                                    class="min-h-[44px] px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut: Rekomendasi Destinasi</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Budget-Matched Destination Recommendations + Min Budget per Place -->
                    <div x-show="step === 3" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 3 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Rekomendasi Tempat Sesuai Budget
                            </h2>
                            <p class="text-xs sm:text-sm text-ink-soft">
                                Setiap destinasi dilengkapi minimal budget standar (<span class="font-semibold text-ink tabular-nums" x-text="calcDuration() + ' hari, ' + peopleCount + ' org'"></span>). Tempat yang cocok dengan budget <strong class="text-brand-700 tabular-nums" x-text="formatBudgetShort(budget)"></strong> ditampilkan paling atas.
                            </p>
                        </div>

                        <!-- Filter Tabs & Custom Search -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2 p-1 bg-canvas border border-line rounded-2xl">
                                <button type="button" @click="destFilter = 'all'"
                                        class="min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer"
                                        :class="destFilter === 'all' ? 'bg-white text-brand-700 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                    Semua Destinasi (8)
                                </button>
                                <button type="button" @click="destFilter = 'affordable'"
                                        class="min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5"
                                        :class="destFilter === 'affordable' ? 'bg-white text-success-600 shadow-sm border border-line/80' : 'text-ink-soft hover:text-ink'">
                                    <i class="fa-solid fa-circle-check text-[11px]"></i>
                                    <span x-text="'Sesuai Budget (' + affordableCount() + ')'"></span>
                                </button>
                            </div>

                            <span class="text-[11px] text-ink-soft font-semibold tabular-nums"
                                  x-text="'Budget/org/hr Anda: ' + formatRupiah(perPersonPerDay())"></span>
                        </div>

                        <!-- Search / Custom Input Box -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-ink">Cari atau Pilih Kota Tujuan di Indonesia</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-ink-soft">
                                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                                </span>
                                <input type="text" x-model="destination" list="indonesia-destinations"
                                       placeholder="Yogyakarta"
                                       class="w-full min-h-[44px] pl-11 pr-4 py-3.5 bg-white border border-gray-200 rounded-2xl text-sm font-semibold text-ink placeholder:text-ink/40 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition shadow-xs">
                            </div>

                            <!-- Live Selected Destination Minimal Budget Check Bar -->
                            <div x-show="destination && destination.trim().length >= 2"
                                 class="p-3.5 rounded-2xl border flex flex-wrap items-center justify-between gap-2 text-xs"
                                 :class="isOverMinBudget() ? 'bg-amber-50 border-amber-300 text-amber-950' : 'bg-success-50 border-success-500/25 text-success-700'">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid" :class="isOverMinBudget() ? 'fa-triangle-exclamation text-amber-600' : 'fa-circle-check text-success-600'"></i>
                                    <span>
                                        Minimal budget <strong x-text="destination"></strong>:
                                        <strong class="tabular-nums" x-text="formatRupiah(getDestMinDaily(destination)) + '/org/hr'"></strong>
                                        <span class="text-[11px] opacity-85 tabular-nums" x-text="' (Min. total: ' + formatRupiah(getDestMinTotal(destination)) + ')'"></span>
                                    </span>
                                </div>
                                <span class="px-2.5 py-1 rounded-full font-extrabold text-[11px] tabular-nums"
                                      :class="isOverMinBudget() ? 'bg-amber-200/70 text-amber-950' : 'bg-white text-success-700 border border-success-500/20'"
                                      x-text="isOverMinBudget() ? ('Kurang ' + formatRupiah(budgetGap())) : ('Aman (Sisa +' + formatBudgetShort(budget - getDestMinTotal(destination)) + ')')"></span>
                            </div>
                        </div>

                        <!-- Autocomplete Datalist with Min Budget Hints -->
                        <datalist id="indonesia-destinations">
                            <?php foreach ($destConfig->allIndonesia as $destItem): ?>
                                <?php $minD = \Config\Destinations::getMinBudgetPerDay($destItem); ?>
                                <option value="<?= esc($destItem) ?>"><?= esc($destItem) ?> (Min. Rp <?= number_format($minD, 0, ',', '.') ?>/org/hr)</option>
                            <?php endforeach; ?>
                        </datalist>

                        <!-- Dynamic Sorted 8-Destination Recommendation Grid -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 pt-1">
                            <template x-for="fDest in filteredRecommendations()" :key="fDest.name">
                                <button type="button" @click="selectTile(fDest.name)"
                                        class="group relative rounded-2xl overflow-hidden aspect-[4/3] cursor-pointer transition-all duration-300 border-2 text-left"
                                        :class="destination === fDest.name ? 'border-brand-500 ring-4 ring-brand-500/15 shadow-md scale-[1.02]' : (fDest.isAffordable ? 'border-transparent hover:border-brand-300 hover:shadow-sm' : 'border-transparent opacity-85 hover:opacity-100 hover:border-amber-400')">

                                    <img :src="fDest.photo" :alt="fDest.name"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">

                                    <div class="absolute inset-0 bg-gradient-to-t from-[#20130a]/95 via-[#20130a]/45 to-[#20130a]/25"></div>

                                    <!-- Top-Left Selected Check OR Match Pill -->
                                    <div x-show="destination === fDest.name"
                                         class="absolute top-2 left-2 w-6 h-6 rounded-full bg-white text-brand-600 shadow-md border border-brand-200/80 flex items-center justify-center text-xs font-extrabold z-10">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                    <div x-show="destination !== fDest.name && fDest.isAffordable"
                                         class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-emerald-600/95 text-white text-[9px] font-extrabold uppercase tracking-wider shadow-sm z-10">
                                        Cocok
                                    </div>

                                    <!-- Top-Right Minimum Budget Pill -->
                                    <div class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-black/75 text-white text-[10px] font-bold backdrop-blur-xs z-10 tabular-nums"
                                         x-text="'Min ' + formatBudgetShort(fDest.min_daily) + '/hr'"></div>

                                    <!-- Bottom Destination Title & Budget Fit Status -->
                                    <div class="absolute bottom-2 inset-x-2 text-white z-10 space-y-0.5">
                                        <p class="font-display font-bold text-xs sm:text-sm leading-tight drop-shadow-sm" x-text="fDest.name"></p>
                                        <p class="text-[10px] font-bold leading-tight truncate tabular-nums"
                                           :class="fDest.isAffordable ? 'text-emerald-300' : 'text-amber-300'"
                                           x-text="fDest.isAffordable ? ('Min Total ' + formatBudgetShort(fDest.minTotal)) : ('Kurang ' + formatBudgetShort(fDest.gap))"></p>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <!-- Empty filter notice if user budget is below all 8 featured minimums -->
                        <div x-show="filteredRecommendations().length === 0"
                             class="p-5 rounded-2xl bg-amber-50 border border-amber-200 text-center space-y-3">
                            <p class="text-xs font-bold text-amber-950">
                                Belum ada destinasi unggulan dengan minimal total &le; <span x-text="formatRupiah(budget)" class="tabular-nums"></span> untuk <span x-text="calcDuration() + ' hari &times; ' + peopleCount + ' orang'"></span>.
                            </p>
                            <div class="flex flex-wrap justify-center gap-2">
                                <button type="button" @click="destFilter = 'all'"
                                        class="min-h-[40px] px-4 py-2 rounded-full bg-white border border-line text-xs font-bold text-ink hover:border-brand-400 cursor-pointer">
                                    Tampilkan Semua + Mode Mitigasi
                                </button>
                                <button type="button" @click="fitBudgetToDest('Yogyakarta')"
                                        class="min-h-[40px] px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold cursor-pointer">
                                    Sesuaikan ke Min. Yogyakarta (<span x-text="formatBudgetShort(getDestMinTotal('Yogyakarta'))"></span>)
                                </button>
                            </div>
                        </div>

                        <!-- Interactive Over-Budget / Below-Minimum Resolution Box -->
                        <div x-show="isOverMinBudget()" x-transition
                             class="p-5 rounded-2xl bg-danger-50 border border-danger-500/25 space-y-4">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-danger-500 text-white flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </div>
                                <div class="space-y-1">
                                    <h3 class="font-display font-bold text-sm text-ink">
                                        Solusi Budget Kurang / Worst Case Over-Budget (<span x-text="destination"></span>)
                                    </h3>
                                    <p class="text-xs text-ink-soft leading-relaxed">
                                        Total minimal ke <strong x-text="destination"></strong> adalah <strong class="text-ink tabular-nums" x-text="formatRupiah(getDestMinTotal(destination))"></strong>, sedangkan anggaran Anda <strong class="text-ink tabular-nums" x-text="formatRupiah(budget)"></strong> (selisih <strong class="text-danger-500 tabular-nums" x-text="formatRupiah(budgetGap())"></strong>). Atasi langsung dengan salah satu langkah berikut:
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="fitBudgetToDest(destination)"
                                        class="min-h-[40px] px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-sm cursor-pointer">
                                    Naikkan Budget ke <span x-text="formatBudgetShort(getDestMinTotal(destination))" class="tabular-nums"></span>
                                </button>

                                <template x-if="bestAffordableAlternative()">
                                    <button type="button" @click="selectTile(bestAffordableAlternative().name)"
                                            class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-emerald-50 border border-emerald-500/40 text-success-600 text-xs font-bold transition cursor-pointer">
                                        Ganti ke <span x-text="bestAffordableAlternative().name"></span> (<span x-text="formatBudgetShort(bestAffordableAlternative().minTotal)"></span>)
                                    </button>
                                </template>

                                <template x-if="calcDuration() > 1">
                                    <button type="button" @click="shortenDurationToFit()"
                                            class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-canvas border border-line text-ink text-xs font-bold transition cursor-pointer">
                                        Kurangi Durasi Perjalanan
                                    </button>
                                </template>
                            </div>

                            <label class="flex items-start gap-2.5 pt-2 border-t border-danger-500/15 cursor-pointer text-xs text-ink">
                                <input type="checkbox" x-model="allowLowBudget" class="mt-0.5 accent-brand-600 rounded">
                                <span><strong>Tetap lanjutkan dengan Mode Mitigasi Hemat (Worst Case):</strong> AI akan memprioritaskan wisata gratis/murah, memangkas item opsional, dan menyiapkan skenario cadangan kelebihan budget.</span>
                            </label>
                        </div>

                        <!-- Bottom Navigation Buttons -->
                        <div class="pt-6 flex items-center justify-between border-t border-gray-100">
                            <button type="button" @click="step = 2" class="min-h-[44px] text-ink-soft hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali: Tanggal</span>
                            </button>
                            <button type="button" @click="validateStep(4)"
                                    class="min-h-[44px] px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
                                <span>Lanjut: Preferensi</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Preferences & Lodging Preference -->
                    <div x-show="step === 4" class="space-y-6">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 text-brand-600 font-extrabold text-[11px] uppercase tracking-wider">
                                <span class="w-4 h-0.5 bg-brand-500 rounded-full inline-block"></span>
                                <span>LANGKAH 4 DARI 4</span>
                            </div>
                            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-ink tracking-tight">
                                Preferensi Gaya & Penginapan
                            </h2>
                            <p class="text-xs sm:text-sm text-ink-soft">
                                Pilih gaya perjalanan dan kebutuhan penginapan agar alokasi biaya penginapan dan aktivitas akurat.
                            </p>
                        </div>

                        <!-- Accommodation Option -->
                        <div x-show="calcNights() > 0" class="p-4 rounded-2xl bg-canvas border border-line space-y-2.5">
                            <label class="block text-xs font-bold text-ink">Opsi Penginapan (<span x-text="calcNights() + ' malam'"></span>)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <button type="button" @click="includeLodging = 'yes'"
                                        class="min-h-[44px] p-3 rounded-xl border text-left transition cursor-pointer flex items-center gap-2.5"
                                        :class="includeLodging === 'yes' ? 'bg-white border-brand-500 ring-2 ring-brand-500/20 text-ink' : 'bg-white/60 border-line text-ink-soft'">
                                    <i class="fa-solid fa-hotel text-brand-600"></i>
                                    <div>
                                        <span class="block text-xs font-bold">Sertakan Estimasi Penginapan</span>
                                        <span class="block text-[11px] text-ink-soft">Alokasikan hotel/homestay dalam budget</span>
                                    </div>
                                </button>
                                <button type="button" @click="includeLodging = 'no'"
                                        class="min-h-[44px] p-3 rounded-xl border text-left transition cursor-pointer flex items-center gap-2.5"
                                        :class="includeLodging === 'no' ? 'bg-white border-brand-500 ring-2 ring-brand-500/20 text-ink' : 'bg-white/60 border-line text-ink-soft'">
                                    <i class="fa-solid fa-house-user text-brand-600"></i>
                                    <div>
                                        <span class="block text-xs font-bold">Tanpa Penginapan Berbayar</span>
                                        <span class="block text-[11px] text-ink-soft">Hemat biaya hotel (menginap gratis / PP)</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Styles Chips -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-ink">Gaya Liburan (Pilih beberapa)</label>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="s in ['Kuliner', 'Budaya & Sejarah', 'Alam & Pantai', 'Santai & Me Time', 'Petualangan', 'Foto Estetik', 'Belanja']">
                                    <button type="button" @click="toggleItem(styles, s)"
                                            class="min-h-[40px] px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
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
                                            class="min-h-[40px] px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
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
                                            class="min-h-[40px] px-3.5 py-2 rounded-full text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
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
                            <button type="button" @click="step = 3" class="min-h-[44px] text-ink-soft hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali: Destinasi</span>
                            </button>
                            <button type="button" @click="step = 5"
                                    class="min-h-[44px] px-8 py-3.5 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 text-white font-extrabold text-xs sm:text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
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
                            <p class="text-xs sm:text-sm text-ink-soft">
                                Pastikan seluruh parameter sudah sesuai sebelum diproses oleh AI.
                            </p>
                        </div>

                        <div class="space-y-3">
                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center gap-3">
                                <div>
                                    <span class="text-[10px] text-ink-soft uppercase font-bold">Anggaran & Jumlah Orang</span>
                                    <p class="text-sm font-bold text-ink tabular-nums" x-text="formatRupiah(budget) + ' untuk ' + peopleCount + ' Orang (' + formatRupiah(perPersonPerDay()) + '/org/hr)'"></p>
                                </div>
                                <button type="button" @click="step = 1" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer shrink-0">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center gap-3">
                                <div>
                                    <span class="text-[10px] text-ink-soft uppercase font-bold">Tanggal & Durasi</span>
                                    <p class="text-sm font-bold text-ink" x-text="startDate + ' s/d ' + endDate + ' (' + calcDuration() + ' Hari, ' + calcNights() + ' Malam)'"></p>
                                </div>
                                <button type="button" @click="step = 2" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer shrink-0">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center gap-3">
                                <div>
                                    <span class="text-[10px] text-ink-soft uppercase font-bold">Destinasi & Minimal Budget</span>
                                    <p class="text-sm font-bold text-ink" x-text="destination"></p>
                                    <p class="text-xs mt-0.5 tabular-nums"
                                       :class="isOverMinBudget() ? 'text-amber-700 font-bold' : 'text-success-600 font-semibold'"
                                       x-text="'Min. Standar: ' + formatRupiah(getDestMinTotal(destination)) + (isOverMinBudget() ? ' (Mode Mitigasi Hemat aktif)' : ' (Budget Mencukupi)')"></p>
                                </div>
                                <button type="button" @click="step = 3" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer shrink-0">Ubah</button>
                            </div>

                            <div class="p-4 rounded-2xl bg-canvas border border-line flex justify-between items-center gap-3">
                                <div>
                                    <span class="text-[10px] text-ink-soft uppercase font-bold">Preferensi Gaya & Penginapan</span>
                                    <p class="text-xs font-semibold text-ink" x-text="(styles.join(', ') || 'Standar') + ' · ' + (includeLodging === 'yes' ? 'Termasuk Penginapan' : 'Tanpa Penginapan')"></p>
                                </div>
                                <button type="button" @click="step = 4" class="text-xs font-bold text-brand-600 hover:underline cursor-pointer shrink-0">Ubah</button>
                            </div>
                        </div>

                        <?php if ($quota['remaining'] <= 0): ?>
                            <div class="p-4 rounded-2xl bg-danger-50 border border-danger-500/20 text-danger-500 text-xs font-bold flex items-center gap-2">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>Kuota generate harian Anda telah habis (0 tersisa). Kuota akan direset pukul 00:00 WIB.</span>
                            </div>
                        <?php endif; ?>

                        <div class="pt-6 flex justify-between items-center border-t border-gray-100">
                            <button type="button" @click="step = 4" class="min-h-[44px] text-ink-soft hover:text-ink text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali</span>
                            </button>

                            <button type="submit" <?= $quota['remaining'] <= 0 ? 'disabled' : '' ?>
                                    class="min-h-[48px] px-8 py-4 bg-gradient-to-r from-brand-500 to-amber-500 hover:from-brand-600 hover:to-amber-600 disabled:opacity-50 text-white font-extrabold text-sm rounded-full shadow-md shadow-brand-500/25 transition flex items-center gap-2 cursor-pointer">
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
                            <span class="text-ink-soft font-medium flex items-center gap-2">
                                <i class="fa-solid fa-user-group text-brand-500 w-4"></i>
                                <span>Rombongan</span>
                            </span>
                            <span class="font-bold text-ink tabular-nums" x-text="peopleCount + ' orang'"></span>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                            <span class="text-ink-soft font-medium flex items-center gap-2">
                                <i class="fa-solid fa-shield-halved text-brand-500 w-4"></i>
                                <span>Min. Budget</span>
                            </span>
                            <span class="font-bold tabular-nums"
                                  :class="isOverMinBudget() ? 'text-danger-500' : 'text-success-600'"
                                  x-text="formatBudgetShort(getDestMinTotal(destination))"></span>
                        </div>

                        <div class="p-2.5 rounded-xl text-[11px] font-bold flex items-center justify-between gap-2"
                             :class="isOverMinBudget() ? 'bg-amber-50 border border-amber-300 text-amber-950' : 'bg-success-50 border border-success-500/20 text-success-700'">
                            <span x-text="isOverMinBudget() ? 'Kurang dari minimal' : 'Budget Mencukupi'"></span>
                            <span class="tabular-nums" x-text="isOverMinBudget() ? ('-' + formatBudgetShort(budgetGap())) : ('+' + formatBudgetShort(budget - getDestMinTotal(destination)))"></span>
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
        destFilter: 'all',
        includeLodging: 'yes',
        allowLowBudget: false,
        budgetPerPerson: Math.round(<?= (int) old('budget', 3500000) ?> / <?= (int) old('people_count', 2) ?>),
        step: 1,
        destination: <?= json_encode((string) ($hasQueryDest ? trim((string) $queryDestRaw) : 'Yogyakarta')) ?>,
        minStartDate: <?= json_encode(date('Y-m-d')) ?>,
        maxStartDate: <?= json_encode(date('Y-m-d', strtotime('+365 days'))) ?>,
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
        destCatalog: <?= json_encode($figmaDestinations, JSON_UNESCAPED_UNICODE) ?>,
        cityMinBudgets: <?= json_encode($cityMinBudgetsMap, JSON_UNESCAPED_UNICODE) ?>,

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
            this.budget = Math.max(100000, Number(this.budgetPerPerson || 100000)) * this.peopleCount;
        },

        updateFromTotalBudget() {
            this.budget = Math.max(100000, Number(this.budget || 100000));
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

        calcNights() {
            return Math.max(0, this.calcDuration() - 1);
        },

        perPersonPerDay() {
            let dur = this.calcDuration();
            let pp = this.peopleCount || 1;
            return Math.round(this.budget / (pp * dur));
        },

        getDestMinDaily(name) {
            if (!name) return 250000;
            let q = name.toLowerCase().trim();
            for (let k in this.cityMinBudgets) {
                if (q === k || q.includes(k) || k.includes(q)) {
                    return Number(this.cityMinBudgets[k]);
                }
            }
            return 250000;
        },

        getDestMinTotal(name) {
            return this.getDestMinDaily(name) * this.calcDuration() * (this.peopleCount || 1);
        },

        isOverMinBudget() {
            if (!this.destination || this.destination.trim().length < 2) return false;
            return this.budget < this.getDestMinTotal(this.destination);
        },

        budgetGap() {
            return Math.max(0, this.getDestMinTotal(this.destination) - this.budget);
        },

        sortedRecommendations() {
            let dur = this.calcDuration();
            let pp = this.peopleCount || 1;
            let currentBudget = Number(this.budget || 0);
            let items = this.destCatalog.map(d => {
                let minTotal = Number(d.min_daily) * dur * pp;
                let isAffordable = currentBudget >= minTotal;
                let gap = Math.max(0, minTotal - currentBudget);
                return {
                    ...d,
                    minTotal: minTotal,
                    isAffordable: isAffordable,
                    gap: gap,
                };
            });

            items.sort((a, b) => {
                if (a.isAffordable !== b.isAffordable) {
                    return a.isAffordable ? -1 : 1;
                }
                if (a.isAffordable) {
                    return b.min_daily - a.min_daily;
                }
                return a.gap - b.gap;
            });

            return items;
        },

        filteredRecommendations() {
            let all = this.sortedRecommendations();
            if (this.destFilter === 'affordable') {
                return all.filter(d => d.isAffordable);
            }
            return all;
        },

        affordableCount() {
            return this.sortedRecommendations().filter(d => d.isAffordable).length;
        },

        bestAffordableAlternative() {
            let affordable = this.sortedRecommendations().filter(d => d.isAffordable);
            return affordable.length > 0 ? affordable[0] : null;
        },

        fitBudgetToDest(destName) {
            let target = this.getDestMinTotal(destName);
            this.budget = target;
            this.budgetPerPerson = Math.round(target / (this.peopleCount || 1));
            this.allowLowBudget = false;
        },

        shortenDurationToFit() {
            let minDaily = this.getDestMinDaily(this.destination);
            let pp = this.peopleCount || 1;
            let maxAffordableDays = Math.max(1, Math.min(7, Math.floor(this.budget / (minDaily * pp))));
            let s = new Date(this.startDate);
            if (!isNaN(s.getTime())) {
                let newEnd = new Date(s.getTime() + ((maxAffordableDays - 1) * 86400000));
                this.endDate = newEnd.toISOString().slice(0, 10);
            }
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
            let daily = 250000;
            if (tier === 'standar') daily = 450000;
            if (tier === 'premium') daily = 900000;

            this.budgetPerPerson = daily * dur;
            this.budget = this.budgetPerPerson * pp;
        },

        formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        selectTile(name) {
            this.destination = name;
            this.allowLowBudget = false;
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
                if (!this.budget || Number(this.budget) < 100000) {
                    alert('Minimal anggaran total adalah Rp 100.000.');
                    return false;
                }
            }
            if (this.step === 2) {
                if (!this.startDate || !this.endDate) {
                    alert('Silakan pilih tanggal keberangkatan dan kepulangan.');
                    return false;
                }
                if (this.startDate < this.minStartDate) {
                    alert('Tanggal berangkat tidak boleh di masa lalu (minimal hari ini).');
                    return false;
                }
                if (this.startDate > this.maxStartDate) {
                    alert('Batas maksimal perencanaan trip adalah 12 bulan (365 hari) ke depan agar ketersediaan Booking.com dan estimasi biaya tetap valid.');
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
            if (this.step === 3) {
                if (!this.destination || this.destination.trim().length < 2) {
                    alert('Silakan isi atau pilih destinasi tujuan Anda.');
                    return false;
                }
                if (this.isOverMinBudget() && !this.allowLowBudget) {
                    alert('Budget Anda di bawah minimal destinasi ' + this.destination + '. Silakan naikkan budget, pilih destinasi sesuai budget, kurangi durasi, atau centang Mode Mitigasi Hemat.');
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
