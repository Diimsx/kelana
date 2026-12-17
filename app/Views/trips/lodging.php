<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $tripBudget = (int) ($trip['budget'] ?? 0);
    $bookingTotal = $activeBooking ? (int) ($activeBooking['total_price'] ?? 0) : 0;
    $projectedTotal = $nonLodgingTotal + $bookingTotal;
    $remainingBudget = $tripBudget - $projectedTotal;
    $isOverBudget = ($tripBudget > 0 && $remainingBudget < 0);
    $overAmount = $isOverBudget ? abs($remainingBudget) : 0;
    $status = $activeBooking['status'] ?? 'none';
    $isPaid = in_array($status, ['paid', 'confirmed'], true);
?>

<div class="max-w-6xl mx-auto space-y-6" x-data="{ paymentMethod: <?= json_encode((string) old('payment_method', 'QRIS Instan')) ?> }">

    <!-- Top Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-line pb-4">
        <div class="space-y-1">
            <a href="<?= site_url('/trips/' . $trip['id'] . '#hotel') ?>"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 hover:text-brand-700 transition">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Kembali ke Daftar Hotel &amp; Trip <?= esc($trip['destination']) ?></span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                <span class="px-3 py-1 rounded-full bg-brand-50 text-brand-700 text-[11px] font-extrabold uppercase tracking-wider border border-brand-200">
                    Dashboard Penginapan &amp; Pembayaran
                </span>
                <?php if ($activeBooking): ?>
                    <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider <?= $isPaid ? 'bg-success-500 text-white' : 'bg-amber-100 text-amber-900 border border-amber-300' ?>">
                        <?= $isPaid ? 'Lunas &amp; E-Voucher Aktif' : 'Menunggu Pembayaran' ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink tracking-tight">
                <?= $activeBooking ? esc($activeBooking['hotel_name']) : 'Pilih Penginapan di ' . esc($trip['destination']) ?>
            </h1>
        </div>

        <?php if ($activeBooking): ?>
            <div class="bg-white px-4 py-3 rounded-2xl border border-line shadow-2xs text-left sm:text-right shrink-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Kode Transaksi Penginapan</span>
                <span class="font-mono font-extrabold text-sm text-ink"><?= esc($activeBooking['booking_reference']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($activeBooking)): ?>
        <!-- Empty State if user opened /lodging before selecting any hotel -->
        <div class="bg-surface rounded-card border border-line p-8 text-center space-y-4 shadow-soft">
            <div class="w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto">
                <i class="fa-solid fa-hotel text-2xl"></i>
            </div>
            <h2 class="font-display font-bold text-xl text-ink">Belum Ada Penginapan Aktif</h2>
            <p class="text-xs sm:text-sm text-ink-soft max-w-lg mx-auto">
                Silakan pilih salah satu rekomendasi akomodasi di bawah untuk mencatat transaksi penginapan dan melanjutkan ke pembayaran.
            </p>
            <a href="<?= site_url('/trips/' . $trip['id'] . '#hotel') ?>"
               class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-soft">
                <i class="fa-solid fa-bed"></i>
                <span>Pilih Hotel dari Tab Penginapan</span>
            </a>
        </div>
    <?php else: ?>
        <!-- Step Tracker -->
        <div class="bg-surface rounded-2xl border border-line p-4 shadow-soft">
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-success-50 text-success-700 font-bold flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>1. Penginapan Dipilih</span>
                </div>
                <div class="p-2.5 rounded-xl font-bold flex items-center justify-center gap-1.5 <?= $isPaid ? 'bg-success-50 text-success-700' : 'bg-brand-50 text-brand-700 border border-brand-200' ?>">
                    <i class="fa-solid <?= $isPaid ? 'fa-circle-check' : 'fa-credit-card' ?>"></i>
                    <span>2. Pembayaran</span>
                </div>
                <div class="p-2.5 rounded-xl font-bold flex items-center justify-center gap-1.5 <?= $isPaid ? 'bg-success-500 text-white shadow-sm' : 'bg-canvas text-ink-faint' ?>">
                    <i class="fa-solid fa-ticket"></i>
                    <span>3. E-Voucher Terbit</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT COLUMN (8 Cols): Property Details + Checkout / E-Voucher -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Property Stay Overview Card -->
                <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
                    <div class="grid grid-cols-1 sm:grid-cols-12">
                        <div class="sm:col-span-4 relative min-h-[180px] bg-stone-200">
                            <img src="<?= esc($destinationPhoto) ?>" alt="<?= esc($activeBooking['hotel_name']) ?>"
                                 class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent"></div>
                            <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-lg bg-white/95 text-ink text-[10px] font-extrabold uppercase tracking-wider shadow-sm">
                                <?= esc($activeBooking['nights']) ?> Malam
                            </span>
                        </div>
                        <div class="sm:col-span-8 p-6 space-y-4">
                            <div>
                                <h2 class="font-display font-extrabold text-xl text-ink"><?= esc($activeBooking['hotel_name']) ?></h2>
                                <p class="text-xs text-ink-soft mt-0.5 flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-dot text-brand-500"></i>
                                    <span><?= esc($activeBooking['location'] ?: $trip['destination']) ?></span>
                                </p>
                                <p class="text-xs text-ink-soft mt-1 flex items-center gap-1.5">
                                    <i class="fa-solid fa-bed text-brand-500"></i>
                                    <span>Tipe Kamar: <strong class="text-ink"><?= esc($activeBooking['room_type'] ?? 'Standard Room') ?></strong> · <?= (int) ($trip['people_count'] ?? 1) ?> Tamu</span>
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-line text-xs">
                                <div class="p-3 rounded-xl bg-canvas border border-line">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Check-in</span>
                                    <strong class="text-ink text-sm block mt-0.5"><?= date('d M Y', strtotime($activeBooking['checkin_date'])) ?></strong>
                                    <span class="text-[11px] text-ink-soft">Mulai pukul 14:00 WIB</span>
                                </div>
                                <div class="p-3 rounded-xl bg-canvas border border-line">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Check-out</span>
                                    <strong class="text-ink text-sm block mt-0.5"><?= date('d M Y', strtotime($activeBooking['checkout_date'])) ?></strong>
                                    <span class="text-[11px] text-ink-soft">Sebelum pukul 12:00 WIB</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isPaid): ?>
                    <!-- E-Voucher & Confirmed Receipt Dashboard -->
                    <div class="bg-surface rounded-card border-2 border-success-500/40 p-6 sm:p-8 shadow-soft space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-line">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-success-50 text-success-600 flex items-center justify-center">
                                    <i class="fa-solid fa-shield-check text-xl"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-success-600">Pembayaran Berhasil &amp; E-Voucher Terbit</span>
                                    <h3 class="font-display font-extrabold text-xl text-ink">Bukti Reservasi Penginapan</h3>
                                </div>
                            </div>
                            <button type="button" onclick="window.print()"
                                    class="min-h-[40px] px-4 py-2 rounded-xl bg-canvas hover:bg-brand-50 border border-line text-ink text-xs font-bold transition flex items-center gap-1.5 cursor-pointer print:hidden">
                                <i class="fa-solid fa-print text-brand-600"></i>
                                <span>Cetak E-Voucher</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="p-4 rounded-2xl bg-canvas border border-line space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Nama Tamu Utama</span>
                                <strong class="text-sm text-ink"><?= esc($activeBooking['guest_name'] ?: $defaultGuestName) ?></strong>
                                <?php if (! empty($activeBooking['guest_email'])): ?>
                                    <span class="block text-ink-soft"><?= esc($activeBooking['guest_email']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4 rounded-2xl bg-canvas border border-line space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Metode Pembayaran</span>
                                <strong class="text-sm text-ink"><?= esc($activeBooking['payment_method'] ?: 'Terkonfirmasi') ?></strong>
                                <?php if (! empty($activeBooking['paid_at'])): ?>
                                    <span class="block text-ink-soft">Lunas pada <?= date('d M Y H:i', strtotime($activeBooking['paid_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (! empty($activeBooking['notes'])): ?>
                            <div class="p-3.5 rounded-xl bg-success-50 border border-success-500/20 text-xs text-success-700 font-medium">
                                <i class="fa-solid fa-circle-info mr-1.5"></i><?= esc($activeBooking['notes']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 print:hidden">
                            <a href="<?= esc($activeBooking['property_url']) ?>" target="_blank" rel="noopener"
                               class="min-h-[42px] px-5 py-2.5 rounded-xl bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition flex items-center gap-2 shadow-sm">
                                <i class="fa-solid fa-hotel"></i>
                                <span>Lihat Detail Properti &amp; Tanggal di Booking.com</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>

                            <a href="<?= site_url('/trips/' . $trip['id'] . '#itinerary') ?>"
                               class="min-h-[42px] px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-sm">
                                <i class="fa-regular fa-calendar-check"></i>
                                <span>Kembali ke Itinerary Trip</span>
                            </a>
                        </div>
                    </div>
                <?php elseif ($canEdit): ?>
                    <!-- Interactive Payment / Checkout Form -->
                    <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/pay') ?>" method="post"
                          class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6">
                        <?= csrf_field() ?>

                        <div>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-600">Langkah Pembayaran</span>
                            <h3 class="font-display font-extrabold text-xl text-ink mt-0.5">Selesaikan Pembayaran Penginapan</h3>
                            <p class="text-xs text-ink-soft mt-0.5">Pilih metode pembayaran yang paling nyaman untuk mengonfirmasi reservasi dan menerbitkan E-Voucher KELANA.</p>
                        </div>

                        <!-- Payment Method Options -->
                        <div class="space-y-2.5">
                            <label class="block text-xs font-bold text-ink">Metode Pembayaran</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <?php
                                    $methods = [
                                        ['id' => 'QRIS Instan', 'icon' => 'fa-qrcode', 'desc' => 'GoPay, OVO, DANA, ShopeePay, BCA QR'],
                                        ['id' => 'Virtual Account Bank (BCA / Mandiri / BNI / BRI)', 'icon' => 'fa-building-columns', 'desc' => 'Verifikasi otomatis nomor VA'],
                                        ['id' => 'Kartu Kredit / Debit', 'icon' => 'fa-credit-card', 'desc' => 'Visa, Mastercard, JCB aman'],
                                        ['id' => 'Partner Booking.com Direct', 'icon' => 'fa-hotel', 'desc' => 'Bayar di properti / partner Booking.com'],
                                    ];
                                ?>
                                <?php foreach ($methods as $m): ?>
                                    <label class="min-h-[56px] p-3.5 rounded-2xl border cursor-pointer transition flex items-start gap-3"
                                           :class="paymentMethod === '<?= esc($m['id']) ?>' ? 'bg-brand-50/70 border-brand-500 ring-2 ring-brand-500/20' : 'bg-canvas border-line hover:border-brand-300'">
                                        <input type="radio" name="payment_method" value="<?= esc($m['id']) ?>"
                                               x-model="paymentMethod" class="mt-1 accent-brand-600">
                                        <div>
                                            <span class="font-bold text-xs text-ink flex items-center gap-1.5">
                                                <i class="fa-solid <?= esc($m['icon']) ?> text-brand-600"></i>
                                                <span><?= esc($m['id']) ?></span>
                                            </span>
                                            <span class="text-[11px] text-ink-soft block mt-0.5"><?= esc($m['desc']) ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Guest Info -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-line">
                            <div>
                                <label for="guest_name" class="block text-xs font-bold text-ink mb-1.5">Nama Lengkap Tamu (Sesuai KTP)</label>
                                <input type="text" id="guest_name" name="guest_name" required
                                       value="<?= esc(old('guest_name', $defaultGuestName)) ?>"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                            <div>
                                <label for="guest_email" class="block text-xs font-bold text-ink mb-1.5">Email Penerima E-Voucher</label>
                                <input type="email" id="guest_email" name="guest_email" required
                                       value="<?= esc(old('guest_email', $defaultGuestEmail)) ?>"
                                       placeholder="nama@email.com"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                        </div>

                        <div>
                            <label for="checkin_notes" class="block text-xs font-bold text-ink mb-1.5">Permintaan Khusus Check-in (Opsional)</label>
                            <input type="text" id="checkin_notes" name="checkin_notes" maxlength="200"
                                   value="<?= esc(old('checkin_notes', '')) ?>"
                                   placeholder="Contoh: Kamar bebas asap rokok, check-in pukul 15:00"
                                   class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-line">
                            <a href="<?= esc($activeBooking['property_url']) ?>" target="_blank" rel="noopener"
                               class="min-h-[42px] px-4 py-2 rounded-xl bg-white border border-line hover:border-[#003580] text-[#003580] text-xs font-bold transition flex items-center gap-1.5">
                                <span>Cek Ketersediaan Langsung di Booking.com</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>

                            <button type="submit"
                                    class="min-h-[48px] px-8 py-3 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs sm:text-sm transition shadow-lift flex items-center gap-2 cursor-pointer tabular-nums">
                                <i class="fa-solid fa-lock"></i>
                                <span>Bayar &amp; Terbitkan E-Voucher (Rp <?= number_format($bookingTotal, 0, ',', '.') ?>)</span>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- RIGHT COLUMN (4 Cols): Cost & Budget Impact Summary -->
            <div class="lg:col-span-4 space-y-5 print:hidden">
                <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
                    <h3 class="font-display font-extrabold text-base text-ink border-b border-line pb-3">Rincian Biaya &amp; Budget</h3>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Tarif per malam</span>
                            <span class="font-bold text-ink tabular-nums">Rp <?= number_format((int) $activeBooking['price_per_night'], 0, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Durasi menginap</span>
                            <span class="font-bold text-ink tabular-nums"><?= (int) $activeBooking['nights'] ?> Malam</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Pajak &amp; biaya layanan</span>
                            <span class="font-bold text-success-600">Termasuk</span>
                        </div>
                        <div class="pt-3 border-t border-line flex justify-between items-center">
                            <span class="font-extrabold text-ink text-sm">Total Penginapan</span>
                            <span class="font-display font-extrabold text-lg text-brand-600 tabular-nums">Rp <?= number_format($bookingTotal, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <!-- Trip Budget Check -->
                    <div class="p-4 rounded-2xl border space-y-2 text-xs <?= $isOverBudget ? 'bg-danger-50 border-danger-500/30' : 'bg-success-50 border-success-500/25' ?>">
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Batas Budget Trip</span>
                            <strong class="text-ink tabular-nums">Rp <?= number_format($tripBudget, 0, ',', '.') ?></strong>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Aktivitas Non-Hotel</span>
                            <strong class="text-ink tabular-nums">Rp <?= number_format($nonLodgingTotal, 0, ',', '.') ?></strong>
                        </div>
                        <div class="flex justify-between items-center pt-1.5 border-t <?= $isOverBudget ? 'border-danger-500/20 text-danger-500' : 'border-success-500/20 text-success-700' ?> font-extrabold">
                            <span><?= $isOverBudget ? 'Kelebihan Budget' : 'Sisa Budget Aman' ?></span>
                            <span class="tabular-nums">Rp <?= number_format(abs($remainingBudget), 0, ',', '.') ?></span>
                        </div>

                        <?php if ($isOverBudget && $canEdit): ?>
                            <div class="pt-2 space-y-2">
                                <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="mode" value="downgrade_lodging">
                                    <button type="submit" class="w-full min-h-[38px] px-3 py-2 rounded-xl bg-danger-500 hover:bg-red-700 text-white text-xs font-bold transition cursor-pointer">
                                        Turunkan ke Penginapan Termurah
                                    </button>
                                </form>
                                <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="mode" value="auto_balance">
                                    <button type="submit" class="w-full min-h-[38px] px-3 py-2 rounded-xl bg-white hover:bg-canvas border border-line text-ink text-xs font-bold transition cursor-pointer">
                                        Sesuaikan Itinerary ke Budget
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($canEdit): ?>
                        <div class="pt-2 flex flex-col gap-2">
                            <a href="<?= site_url('/trips/' . $trip['id'] . '#hotel') ?>"
                               class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-canvas hover:bg-brand-50 border border-line text-ink text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-repeat text-brand-600"></i>
                                <span>Ganti Pilihan Penginapan</span>
                            </a>
                            <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/cancel') ?>" method="post"
                                  onsubmit="return confirm('Batalkan transaksi penginapan ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-danger-50 border border-line text-danger-500 text-xs font-bold transition cursor-pointer">
                                    Batalkan Transaksi Penginapan
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
