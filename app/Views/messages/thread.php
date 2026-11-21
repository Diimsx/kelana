<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto space-y-4">

    <!-- Thread Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= site_url('/messages') ?>" class="text-ink-soft hover:text-brand-600 transition p-1.5 rounded-lg hover:bg-canvas">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <?php $contactAvatar = avatar_url($contact['avatar'] ?? null); ?>
            <?php if (! empty($contactAvatar)): ?>
                <img src="<?= esc($contactAvatar) ?>" class="w-10 h-10 rounded-full object-cover border border-brand-200 shadow-soft flex-shrink-0" alt=""
                     onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft flex-shrink-0" style="display: none;">
                    <?= strtoupper(substr($contact['username'], 0, 1)) ?>
                </span>
            <?php else: ?>
                <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft flex-shrink-0">
                    <?= strtoupper(substr($contact['username'], 0, 1)) ?>
                </span>
            <?php endif; ?>
            <div>
                <a href="<?= site_url('/u/' . $contact['username']) ?>" class="font-display font-bold text-sm text-ink hover:text-brand-600 transition">
                    <?= esc($contact['display_name']) ?>
                </a>
                <p class="text-[10px] text-ink-faint">@<?= esc($contact['username']) ?></p>
            </div>
        </div>
    </div>

    <!-- Messages Area -->
    <div class="bg-surface rounded-card border border-line shadow-soft flex flex-col" style="height: 60vh;">
        <!-- Messages scroll container -->
        <div id="messages-container" class="flex-1 overflow-y-auto p-4 space-y-3 bg-canvas/40">
            <?php if (empty($messages)): ?>
                <div class="text-center py-12">
                    <i class="fa-regular fa-paper-plane text-3xl text-ink-faint/60 mb-2"></i>
                    <p class="text-xs text-ink-faint">Belum ada pesan. Kirim pesan pertama!</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <?= view('messages/_bubble', ['msg' => $msg, 'userId' => $userId]) ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- HTMX polling target for new messages -->
            <div id="new-messages"
                 hx-get="<?= site_url('/messages/' . $contact['id'] . '/poll') ?>"
                 hx-trigger="every 5s"
                 hx-swap="beforebegin"></div>
        </div>

        <!-- Input Area -->
        <?php if ($canMessage['allowed']): ?>
            <div class="border-t border-line p-3 bg-surface" x-data="chatInput(<?= (int) $contact['id'] ?>)">
                <!-- File Preview Chip -->
                <div x-show="selectedFile" x-cloak class="mb-2 p-2 bg-canvas rounded-xl border border-line flex items-center justify-between text-xs animate-fadeIn">
                    <div class="flex items-center gap-2 truncate pr-2">
                        <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs flex-shrink-0">
                            <i :class="fileIcon"></i>
                        </span>
                        <div class="truncate">
                            <span class="font-bold text-ink truncate" x-text="selectedFile?.name"></span>
                            <span class="text-[10px] text-ink-faint ml-1" x-text="'(' + formatFileSize(selectedFile?.size) + ')'"></span>
                        </div>
                    </div>
                    <button type="button" @click="clearFile()" class="w-6 h-6 rounded-full hover:bg-line text-ink-faint hover:text-ink flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Voice Recording Live Bar -->
                <div x-show="isRecording" x-cloak class="flex items-center justify-between gap-3 p-2 bg-rose-50/70 border border-rose-200 rounded-xl animate-fadeIn">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rose-500 animate-ping"></span>
                        <span class="text-xs font-bold text-rose-600 font-mono" x-text="formatRecordTime(recordSeconds)"></span>
                        <span class="text-[11px] text-rose-700 font-medium ml-1">Merekam pesan suara...</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="cancelRecording()" class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-100 text-xs font-bold transition flex items-center gap-1 cursor-pointer">
                            <i class="fa-regular fa-trash-can text-[11px]"></i>
                            <span>Batal</span>
                        </button>
                        <button type="button" @click="stopAndSendRecording()" class="px-3.5 py-1.5 rounded-lg bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold transition flex items-center gap-1 shadow-xs cursor-pointer">
                            <i class="fa-solid fa-paper-plane text-[11px]"></i>
                            <span>Kirim VN</span>
                        </button>
                    </div>
                </div>

                <!-- Normal Message Form -->
                <form x-show="!isRecording"
                      action="<?= site_url('/messages/' . $contact['id'] . '/send') ?>"
                      method="post"
                      enctype="multipart/form-data"
                      hx-post="<?= site_url('/messages/' . $contact['id'] . '/send') ?>"
                      hx-encoding="multipart/form-data"
                      hx-target="#new-messages"
                      hx-swap="beforebegin"
                      hx-on::after-request="this.reset(); clearFile(); document.getElementById('messages-container').scrollTop = document.getElementById('messages-container').scrollHeight;"
                      class="flex items-center gap-2 relative">
                    <?= csrf_field() ?>

                    <!-- Hidden File Inputs -->
                    <input type="file" name="attachment" id="dm-attachment-input" class="hidden"
                           @change="onFileSelected($event)">

                    <!-- Attachment Trigger Menu -->
                    <div class="relative" x-data="{ showMenu: false }">
                        <button type="button" @click="showMenu = !showMenu" title="Lampirkan File"
                                class="w-9 h-9 rounded-xl bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line flex items-center justify-center text-sm transition cursor-pointer">
                            <i class="fa-solid fa-paperclip"></i>
                        </button>

                        <!-- Dropdown Menu -->
                        <div x-show="showMenu" @click.outside="showMenu = false" x-cloak
                             class="absolute bottom-12 left-0 bg-surface rounded-2xl shadow-lift border border-line p-2 w-48 space-y-1 z-30 animate-scaleIn">
                            <button type="button" @click="pickMedia('image/*,video/*'); showMenu = false"
                                    class="w-full px-3 py-2 text-left text-xs font-semibold text-ink hover:bg-brand-50 hover:text-brand-700 rounded-xl flex items-center gap-2.5 transition cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-brand-100 text-brand-600 flex items-center justify-center text-xs">
                                    <i class="fa-regular fa-image"></i>
                                </span>
                                <span>Foto & Video</span>
                            </button>
                            <button type="button" @click="pickMedia('.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar'); showMenu = false"
                                    class="w-full px-3 py-2 text-left text-xs font-semibold text-ink hover:bg-brand-50 hover:text-brand-700 rounded-xl flex items-center gap-2.5 transition cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs">
                                    <i class="fa-regular fa-file-lines"></i>
                                </span>
                                <span>Dokumen</span>
                            </button>
                        </div>
                    </div>

                    <!-- Voice Note (VN) Button -->
                    <button type="button" @click="startRecording()" title="Kirim Voice Note (VN)"
                            class="w-9 h-9 rounded-xl bg-canvas hover:bg-rose-50 text-ink-soft hover:text-rose-600 border border-line flex items-center justify-center text-sm transition cursor-pointer">
                        <i class="fa-solid fa-microphone"></i>
                    </button>

                    <!-- Text input -->
                    <input type="text" name="body" placeholder="Ketik pesan..." maxlength="1000"
                           :required="!selectedFile"
                           class="flex-1 px-4 py-2.5 text-xs bg-canvas border border-line rounded-xl focus:ring-2 focus:ring-brand-500 text-ink"
                           autocomplete="off">

                    <!-- Send button -->
                    <button type="submit" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-soft transition flex items-center gap-1.5 cursor-pointer flex-shrink-0">
                        <i class="fa-regular fa-paper-plane text-[11px]"></i>
                        <span>Kirim</span>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="border-t border-line p-4 text-center bg-canvas">
                <p class="text-xs text-ink-faint italic flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-lock text-[11px]"></i>
                    <span><?= esc($canMessage['reason']) ?></span>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Auto scroll to bottom on page load
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('messages-container');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    });

    function chatInput(contactId) {
        return {
            selectedFile: null,
            fileIcon: 'fa-solid fa-paperclip',
            isRecording: false,
            recordSeconds: 0,
            recordTimer: null,
            mediaRecorder: null,
            audioChunks: [],
            
            pickMedia(accept) {
                const input = document.getElementById('dm-attachment-input');
                if (input) {
                    input.accept = accept;
                    input.click();
                }
            },
            onFileSelected(e) {
                const file = e.target.files[0];
                if (!file) return;
                this.selectedFile = file;
                if (file.type.startsWith('image/')) {
                    this.fileIcon = 'fa-regular fa-image text-brand-600';
                } else if (file.type.startsWith('video/')) {
                    this.fileIcon = 'fa-solid fa-video text-brand-600';
                } else if (file.type.startsWith('audio/')) {
                    this.fileIcon = 'fa-solid fa-microphone text-rose-600';
                } else {
                    this.fileIcon = 'fa-regular fa-file-lines text-amber-600';
                }
            },
            clearFile() {
                this.selectedFile = null;
                const input = document.getElementById('dm-attachment-input');
                if (input) input.value = '';
            },
            formatFileSize(bytes) {
                if (!bytes) return '0 B';
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
                return (bytes / 1024).toFixed(0) + ' KB';
            },
            formatRecordTime(sec) {
                const m = Math.floor(sec / 60).toString().padStart(2, '0');
                const s = (sec % 60).toString().padStart(2, '0');
                return m + ':' + s;
            },
            async startRecording() {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.audioChunks = [];
                    const mimeType = MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : 'audio/ogg';
                    this.mediaRecorder = new MediaRecorder(stream, { mimeType });
                    
                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) {
                            this.audioChunks.push(e.data);
                        }
                    };

                    this.mediaRecorder.start();
                    this.isRecording = true;
                    this.recordSeconds = 0;
                    this.recordTimer = setInterval(() => {
                        this.recordSeconds++;
                        if (this.recordSeconds >= 120) {
                            this.stopAndSendRecording();
                        }
                    }, 1000);
                } catch (err) {
                    alert('Tidak dapat mengakses mikrofon. Pastikan Anda mengizinkan izin mikrofon di browser.');
                }
            },
            cancelRecording() {
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                    this.mediaRecorder.stop();
                    this.mediaRecorder.stream.getTracks().forEach(t => t.stop());
                }
                clearInterval(this.recordTimer);
                this.isRecording = false;
                this.audioChunks = [];
            },
            stopAndSendRecording() {
                if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') return;
                
                clearInterval(this.recordTimer);
                
                this.mediaRecorder.onstop = () => {
                    this.mediaRecorder.stream.getTracks().forEach(t => t.stop());
                    const blob = new Blob(this.audioChunks, { type: 'audio/webm' });
                    this.sendVoiceNote(blob);
                };
                this.mediaRecorder.stop();
                this.isRecording = false;
            },
            sendVoiceNote(blob) {
                const formData = new FormData();
                formData.append('is_vn', '1');
                formData.append('vn', blob, 'voicenote.webm');
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch('<?= site_url('/messages/' . $contact['id'] . '/send') ?>', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(res => res.text())
                .then(html => {
                    const target = document.getElementById('new-messages');
                    if (target && html) {
                        target.insertAdjacentHTML('beforebegin', html);
                        const container = document.getElementById('messages-container');
                        if (container) container.scrollTop = container.scrollHeight;
                    }
                })
                .catch(err => {
                    alert('Gagal mengirim voice note. Silakan coba lagi.');
                });
            }
        };
    }
</script>
<?= $this->endSection() ?>
