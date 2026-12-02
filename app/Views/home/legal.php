<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-3xl mx-auto py-4 sm:py-8 space-y-6">
    <div class="flex items-center justify-between gap-4">
        <a href="<?= auth()->loggedIn() ? site_url('/dashboard') : site_url('/') ?>"
           class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full bg-surface border border-line text-xs font-bold text-ink hover:border-brand-300 hover:text-brand-700 transition">
            <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
            <span>Kembali</span>
        </a>
        <div class="inline-flex items-center gap-2 text-xs font-semibold text-ink-soft">
            <a href="<?= site_url('/terms') ?>" class="px-3 py-2 rounded-full transition <?= $docType === 'terms' ? 'bg-brand-50 text-brand-700 font-bold border border-brand-200' : 'hover:text-ink' ?>">Syarat &amp; Ketentuan</a>
            <a href="<?= site_url('/privacy') ?>" class="px-3 py-2 rounded-full transition <?= $docType === 'privacy' ? 'bg-brand-50 text-brand-700 font-bold border border-brand-200' : 'hover:text-ink' ?>">Kebijakan Privasi</a>
        </div>
    </div>

    <article class="bg-surface rounded-card border border-line p-6 sm:p-10 shadow-soft space-y-6">
        <header class="border-b border-line pb-5 space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Dokumen Layanan KELANA</p>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-ink">
                <?= $docType === 'privacy' ? 'Kebijakan Privasi' : 'Syarat dan Ketentuan Layanan' ?>
            </h1>
            <p class="text-xs text-ink-soft">Pembaruan terakhir: <?= date('d M Y') ?></p>
        </header>

        <?php if ($docType === 'privacy'): ?>
            <div class="space-y-5 text-sm text-ink-soft leading-relaxed">
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">1. Data yang Kami Simpan</h2>
                    <p>KELANA menyimpan informasi akun (username, alamat email, kata sandi terenkripsi atau identitas Google OAuth), profil publik, rencana perjalanan, ulasan destinasi, pesan langsung, dan catatan log audit sistem untuk menjaga keamanan platform.</p>
                </section>
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">2. Penggunaan Layanan Pihak Ketiga</h2>
                    <p>Permintaan penyusunan itinerary dikirimkan ke penyedia model AI (seperti Google Gemini bila diaktifkan) hanya berisi parameter destinasi, tanggal, budget, dan filter perjalanan tanpa menyertakan kredensial akun Anda.</p>
                </section>
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">3. Kontrol Privasi Pengguna</h2>
                    <p>Anda dapat mengatur visibilitas profil, menyembunyikan nominal anggaran saat membagikan itinerary ke Feed komunitas, memblokir akun lain, serta memindahkan atau menghapus rencana perjalanan Anda kapan saja.</p>
                </section>
            </div>
        <?php else: ?>
            <div class="space-y-5 text-sm text-ink-soft leading-relaxed">
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">1. Sifat Estimasi Perjalanan</h2>
                    <p>Seluruh jadwal aktivitas, harga tiket, jam operasional, dan estimasi anggaran di dalam rencana KELANA bersifat perkiraan awal untuk membantu perencanaan. Pastikan kembali ketersediaan dan tarif resmi lokasi wisata sebelum keberangkatan.</p>
                </section>
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">2. Batas Kuota Harian</h2>
                    <p>Setiap akun memiliki kuota pembuatan itinerary otomatis harian yang direset setiap pukul 00:00 WIB. Penyuntingan manual, pengisian checklist barang, maupun penyalinan itinerary dari Feed komunitas tidak memotong kuota harian.</p>
                </section>
                <section class="space-y-1.5">
                    <h2 class="font-display text-base font-bold text-ink">3. Etika Komunitas & Moderasi</h2>
                    <p>Pengguna bertanggung jawab atas foto, story, ulasan, dan pesan yang diunggah. Konten spam, penipuan, atau pelanggaran etika komunitas dapat ditindak oleh moderator berupa penghapusan konten, pembatasan sementara (suspend), atau penghentian akun.</p>
                </section>
            </div>
        <?php endif; ?>
    </article>
</div>
<?= $this->endSection() ?>
