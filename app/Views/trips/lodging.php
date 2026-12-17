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

<div class="max-w-6xl mx-auto space-y-6" x-data="{ paymentMethod: <?= json_encode((string) old('payment_method', 'Booking.com - Kartu Kredit / Debit')) ?> }">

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
                    Dashboard Penginapan &amp; Transaksi Booking.com
                </span>
                <span class="px-3 py-1 rounded-full bg-[#003580] text-white text-[11px] font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle-check text-[10px] text-amber-300"></i>
                    <span>Properti Terverifikasi Booking.com</span>
                </span>
                <?php if ($activeBooking): ?>
                    <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider <?= $isPaid ? 'bg-success-500 text-white' : 'bg-amber-100 text-amber-900 border border-amber-300' ?>">
                        <?= $isPaid ? 'Terkonfirmasi via Booking.com' : 'Menunggu Transaksi di Booking.com' ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink tracking-tight">
                <?= $activeBooking ? esc($activeBooking['hotel_name']) : 'Pilih Penginapan di ' . esc($trip['destination']) ?>
            </h1>
        </div>

        <?php if ($activeBooking): ?>
            <div class="bg-white px-4 py-3 rounded-2xl border border-line shadow-2xs text-left sm:text-right shrink-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Kode Pencatatan KELANA</span>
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
                Silakan pilih salah satu properti hotel terverifikasi Booking.com terlebih dahulu untuk menyinkronkan anggaran trip dan membuka halaman transaksi Booking.com resmi.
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
                    <span>1. Properti Booking.com Dipilih</span>
                </div>
                <div class="p-2.5 rounded-xl font-bold flex items-center justify-center gap-1.5 <?= $isPaid ? 'bg-success-50 text-success-700' : 'bg-[#003580]/10 text-[#003580] border border-[#003580]/25' ?>">
                    <i class="fa-solid <?= $isPaid ? 'fa-circle-check' : 'fa-arrow-up-right-from-square' ?>"></i>
                    <span>2. Pembayaran di Booking.com</span>
                </div>
                <div class="p-2.5 rounded-xl font-bold flex items-center justify-center gap-1.5 <?= $isPaid ? 'bg-success-500 text-white shadow-sm' : 'bg-canvas text-ink-faint' ?>">
                    <i class="fa-solid fa-ticket"></i>
                    <span>3. Bukti Booking Tercatat</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT COLUMN (8 Cols): Verified Property Details + Booking.com Transaction & Confirmation -->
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
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="font-display font-extrabold text-xl text-ink"><?= esc($activeBooking['hotel_name']) ?></h2>
                                    <a href="<?= esc($activeBooking['property_url']) ?>" target="_blank" rel="noopener"
                                       class="text-[11px] font-bold text-[#003580] hover:underline flex items-center gap-1">
                                        <span>Halaman Properti Booking.com</span>
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                    </a>
                                </div>
                                <p class="text-xs text-ink-soft mt-1 flex items-center gap-1.5">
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
                                    <span class="text-[11px] text-ink-soft">Mulai pukul 14:00 lokal</span>
                                </div>
                                <div class="p-3 rounded-xl bg-canvas border border-line">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Check-out</span>
                                    <strong class="text-ink text-sm block mt-0.5"><?= date('d M Y', strtotime($activeBooking['checkout_date'])) ?></strong>
                                    <span class="text-[11px] text-ink-soft">Sebelum pukul 12:00 lokal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isPaid): ?>
                    <!-- Confirmed Booking.com Transaction Receipt -->
                    <div class="bg-surface rounded-card border-2 border-success-500/40 p-6 sm:p-8 shadow-soft space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-line">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-success-50 text-success-600 flex items-center justify-center">
                                    <i class="fa-solid fa-shield-check text-xl"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-success-600">Transaksi Booking.com Terkonfirmasi</span>
                                    <h3 class="font-display font-extrabold text-xl text-ink">Bukti Pencatatan Transaksi Booking.com</h3>
                                </div>
                            </div>
                            <button type="button" onclick="window.print()"
                                    class="min-h-[40px] px-4 py-2 rounded-xl bg-canvas hover:bg-brand-50 border border-line text-ink text-xs font-bold transition flex items-center gap-1.5 cursor-pointer print:hidden">
                                <i class="fa-solid fa-print text-brand-600"></i>
                                <span>Cetak Ringkasan</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="p-4 rounded-2xl bg-canvas border border-line space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Nama Tamu Pemesan</span>
                                <strong class="text-sm text-ink"><?= esc($activeBooking['guest_name'] ?: $defaultGuestName) ?></strong>
                                <?php if (! empty($activeBooking['guest_email'])): ?>
                                    <span class="block text-ink-soft"><?= esc($activeBooking['guest_email']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4 rounded-2xl bg-canvas border border-line space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-ink-faint block">Metode Transaksi Booking.com</span>
                                <strong class="text-sm text-ink"><?= esc($activeBooking['payment_method'] ?: 'Booking.com') ?></strong>
                                <?php if (! empty($activeBooking['paid_at'])): ?>
                                    <span class="block text-ink-soft">Dicatat pada <?= date('d M Y H:i', strtotime($activeBooking['paid_at'])) ?></span>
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
                                <span>Buka Properti &amp; Tanggal di Booking.com</span>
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
                    <!-- Official Booking.com Checkout Handoff -->
                    <div class="bg-[#003580]/[0.04] rounded-card border-2 border-[#003580]/25 p-6 sm:p-7 shadow-soft space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#003580] text-white text-[10px] font-extrabold uppercase tracking-wider">
                                    <i class="fa-solid fa-hotel text-[9px]"></i> Langkah Wajib Transaksi Resmi
                                </span>
                                <h3 class="font-display font-extrabold text-xl text-ink">Selesaikan Pemesanan &amp; Pembayaran di Booking.com</h3>
                                <p class="text-xs text-ink-soft max-w-2xl leading-relaxed">
                                    Semua transaksi pemesanan kamar dan pembayaran dilakukan secara langsung di situs resmi <strong>Booking.com</strong>. Tombol di bawah akan membuka halaman properti <strong><?= esc($activeBooking['hotel_name']) ?></strong> dengan tanggal menginap (<?= date('d M', strtotime($activeBooking['checkin_date'])) ?> &ndash; <?= date('d M Y', strtotime($activeBooking['checkout_date'])) ?>) dan jumlah tamu sudah terisi otomatis.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="<?= esc($activeBooking['property_url']) ?>" target="_blank" rel="noopener"
                               class="min-h-[48px] px-6 py-3 rounded-full bg-[#003580] hover:bg-[#00224f] text-white font-extrabold text-xs sm:text-sm transition shadow-lift flex items-center gap-2">
                                <i class="fa-solid fa-lock"></i>
                                <span>Lanjutkan Pembayaran di Booking.com</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                            <span class="text-[11px] text-ink-soft font-medium">
                                Estimasi total <?= (int) $activeBooking['nights'] ?> malam: <strong class="text-ink tabular-nums">Rp <?= number_format($bookingTotal, 0, ',', '.') ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Record Completed Booking.com Confirmation in KELANA -->
                    <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/pay') ?>" method="post"
                          class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6">
                        <?= csrf_field() ?>

                        <div>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-600">Sinkronisasi Setelah Bayar di Booking.com</span>
                            <h3 class="font-display font-extrabold text-lg text-ink mt-0.5">Sudah Menyelesaikan Transaksi di Booking.com?</h3>
                            <p class="text-xs text-ink-soft mt-0.5">Masukkan kode konfirmasi Booking.com (jika sudah diterima) dan data pemesan agar status penginapan di itinerary KELANA berubah menjadi Terkonfirmasi.</p>
                        </div>

                        <!-- Booking.com Payment Method Used -->
                        <div class="space-y-2.5">
                            <label class="block text-xs font-bold text-ink">Metode yang Dipakai di Booking.com</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <?php
                                    $methods = [
                                        ['id' => 'Booking.com - Kartu Kredit / Debit', 'icon' => 'fa-credit-card', 'desc' => 'Visa / Mastercard / Debit langsung di Booking.com'],
                                        ['id' => 'Booking.com - Pay at Property (Bayar di Properti)', 'icon' => 'fa-building', 'desc' => 'Pesan di Booking.com & bayar saat check-in di hotel'],
                                        ['id' => 'Booking.com - Instant Bank Transfer / VA', 'icon' => 'fa-building-columns', 'desc' => 'Transfer / VA sesuai instruksi checkout Booking.com'],
                                        ['id' => 'Booking.com - E-Wallet / PayPal', 'icon' => 'fa-wallet', 'desc' => 'Dompet digital resmi pada halaman Booking.com'],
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

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-line">
                            <div>
                                <label for="booking_confirmation_code" class="block text-xs font-bold text-ink mb-1.5">No. Konfirmasi Booking.com (Opsional)</label>
                                <input type="text" id="booking_confirmation_code" name="booking_confirmation_code" maxlength="32"
                                       value="<?= esc(old('booking_confirmation_code', '')) ?>"
                                       placeholder="Contoh: 4829104821"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-sm font-mono font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                            <div>
                                <label for="guest_name" class="block text-xs font-bold text-ink mb-1.5">Nama Lengkap Tamu</label>
                                <input type="text" id="guest_name" name="guest_name" required
                                       value="<?= esc(old('guest_name', $defaultGuestName)) ?>"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                            <div>
                                <label for="guest_email" class="block text-xs font-bold text-ink mb-1.5">Email Booking.com Anda</label>
                                <input type="email" id="guest_email" name="guest_email" required
                                       value="<?= esc(old('guest_email', $defaultGuestEmail)) ?>"
                                       placeholder="nama@email.com"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-sm font-semibold text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                            </div>
                        </div>

                        <div>
                            <label for="checkin_notes" class="block text-xs font-bold text-ink mb-1.5">Catatan Check-in (Opsional)</label>
                            <input type="text" id="checkin_notes" name="checkin_notes" maxlength="200"
                                   value="<?= esc(old('checkin_notes', '')) ?>"
                                   placeholder="Contoh: Kamar bebas asap rokok, check-in pukul 15:00"
                                   class="w-full min-h-[44px] px-4 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
                        </div>

                        <div class="flex justify-end pt-3 border-t border-line">
                            <button type="submit"
                                    class="min-h-[44px] px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs sm:text-sm transition shadow-sm flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-check-double"></i>
                                <span>Catat Sudah Dibayar di Booking.com</span>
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
                            <span class="text-ink-soft">Estimasi tarif / malam</span>
                            <span class="font-bold text-ink tabular-nums">Rp <?= number_format((int) $activeBooking['price_per_night'], 0, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Durasi menginap</span>
                            <span class="font-bold text-ink tabular-nums"><?= (int) $activeBooking['nights'] ?> Malam</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-ink-soft">Platform transaksi</span>
                            <span class="font-bold text-[#003580]">Booking.com</span>
                        </div>
                        <div class="pt-3 border-t border-line flex justify-between items-center">
                            <span class="font-extrabold text-ink text-sm">Estimasi Total Menginap</span>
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
                                <span>Ganti Pilihan Hotel Booking.com</span>
                            </a>
                            <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/cancel') ?>" method="post"
                                  onsubmit="return confirm('Batalkan pilihan penginapan ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-danger-50 border border-line text-danger-500 text-xs font-bold transition cursor-pointer">
                                    Batalkan Penginapan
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
