<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $photoUrl = \Config\Destinations::getPhoto($trip['destination']);
?>

<div class="max-w-xl mx-auto py-8 sm:py-12" x-data="loadingTrip()" x-init="startProcess()">

    <!-- Main Loading Card with Photo Backdrop (Section 8.7) -->
    <div class="relative bg-surface rounded-card border border-line p-8 sm:p-12 shadow-lift overflow-hidden text-center space-y-6">
        
        <?php if (! empty($photoUrl)): ?>
            <!-- Photo Backdrop with warm dark orange overlay -->
            <div class="absolute inset-0 -z-0 opacity-15 overflow-hidden">
                <img src="<?= esc($photoUrl) ?>" alt="<?= esc($trip['destination']) ?>" 
                     class="w-full h-full object-cover scale-110 blur-sm animate-pulse">
            </div>
        <?php endif; ?>

        <!-- Animated Center Icon -->
        <div class="relative w-28 h-28 mx-auto flex items-center justify-center z-10">
            <template x-if="status !== 'failed'">
                <div class="relative">
                    <div class="w-28 h-28 border-4 border-brand-100 border-t-brand-500 rounded-full animate-spin"></div>
                    <div class="absolute inset-0 flex items-center justify-center text-brand-600 text-3xl animate-bounce">
                        <i class="fa-solid fa-plane-departure"></i>
                    </div>
                </div>
            </template>
            <template x-if="status === 'failed'">
                <div class="w-24 h-24 bg-danger-50 text-danger-500 rounded-full flex items-center justify-center text-3xl shadow-soft">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </template>
        </div>

        <!-- Headline & Stepped Status Message -->
        <div class="relative z-10 space-y-2">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-600">AI Sedang Merancang</span>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink" x-show="status !== 'failed'">
                Liburan ke <?= esc($trip['destination']) ?>
            </h1>
            <h1 class="font-display font-extrabold text-2xl text-danger-500" x-show="status === 'failed'">
                Penyusunan Jadwal Terkendala
            </h1>

            <p class="text-xs sm:text-sm text-ink-soft min-h-[40px] flex items-center justify-center transition-all duration-300 font-medium" 
               x-text="errorMessage || messages[stepIdx]"></p>
        </div>

        <!-- Shimmer Progress Bar (Section 8.3 & 8.7) -->
        <div class="relative z-10 w-full bg-line rounded-full h-3 overflow-hidden shadow-inner" x-show="status !== 'failed'">
            <div class="bg-gradient-to-r from-brand-500 via-amber-400 to-brand-600 h-3 rounded-full transition-all duration-700 animate-shimmer"
                 :style="'width: ' + percent + '%'"></div>
        </div>

        <!-- Failure State Actions -->
        <div x-show="status === 'failed'" class="relative z-10 pt-4 flex flex-col sm:flex-row justify-center gap-3">
            <button type="button" @click="location.reload()"
                    class="px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-rotate-right"></i>
                <span>Coba Lagi (Tanpa Kuota Terpotong)</span>
            </button>
            <a href="<?= site_url('/trips/new') ?>" class="px-6 py-3 border border-line bg-surface hover:bg-canvas text-ink-soft font-bold text-xs rounded-full transition">
                Kembali ke Wizard
            </a>
        </div>

        <!-- Live Estimate Footnote -->
        <div class="relative z-10 pt-4 border-t border-line/60 text-[11px] text-ink-faint flex items-center justify-center gap-1.5">
            <i class="fa-regular fa-clock"></i>
            <span>Proses biasanya memakan waktu 8 hingga 15 detik. Kuota hanya terpotong bila hasil selesai sempurna.</span>
        </div>
    </div>
</div>

<script>
function loadingTrip() {
    return {
        status: <?= json_encode((string) $trip['status']) ?>,
        errorMessage: '',
        stepIdx: 0,
        messages: [
            'Membaca destinasi & menganalisis preferensi...',
            'Menyusun jadwal harian per jam yang terkurasi...',
            'Menyiapkan rencana cadangan & mitigasi risiko (worst case)...',
            'Menyusun daftar bawaan cerdas (smart packing)...',
            'Menghitung ulang rincian biaya (spending) murni di PHP...',
            'Menyimpan versi itinerary & menyiapkan dokumen...'
        ],
        percent: 15,
        pollTimer: null,
        msgTimer: null,

        startProcess() {
            if (this.status === 'pending') {
                this.triggerGenerate();
            }
            this.pollTimer = setInterval(() => this.checkStatus(), 2000);
            this.msgTimer = setInterval(() => {
                if (this.stepIdx < this.messages.length - 1 && this.status !== 'failed') {
                    this.stepIdx++;
                    this.percent = Math.min(95, this.percent + 16);
                }
            }, 3000);
        },

        triggerGenerate() {
            fetch('<?= site_url('/trips/' . $trip['id'] . '/generate') ?>', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=X-CSRF-TOKEN]') ? document.querySelector('meta[name=X-CSRF-TOKEN]').content : ''
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.redirect_url) {
                    this.percent = 100;
                    window.location.href = data.redirect_url;
                } else if (data.error) {
                    this.status = 'failed';
                    this.errorMessage = data.error;
                    clearInterval(this.pollTimer);
                    clearInterval(this.msgTimer);
                }
            })
            .catch(err => {
                console.error(err);
            });
        },

        checkStatus() {
            if (this.status === 'done') return;

            fetch('<?= site_url('/trips/' . $trip['id'] . '/status') ?>')
            .then(res => res.json())
            .then(data => {
                this.status = data.status;
                if (data.status === 'done' && data.redirect_url) {
                    this.percent = 100;
                    clearInterval(this.pollTimer);
                    clearInterval(this.msgTimer);
                    setTimeout(() => { window.location.href = data.redirect_url; }, 600);
                } else if (data.status === 'failed') {
                    clearInterval(this.pollTimer);
                    clearInterval(this.msgTimer);
                    this.errorMessage = 'Penyusunan jadwal terhenti. Silakan coba kembali.';
                }
            });
        }
    };
}
</script>
<?= $this->endSection() ?>
