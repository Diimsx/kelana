<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto space-y-4">

    <!-- Thread Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= site_url('/messages') ?>" class="text-ink-soft hover:text-brand-600 transition p-1.5 rounded-lg hover:bg-canvas">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <span class="w-10 h-10 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-soft">
                <?= strtoupper(substr($contact['username'], 0, 1)) ?>
            </span>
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
            <div class="border-t border-line p-3 bg-surface">
                <form action="<?= site_url('/messages/' . $contact['id'] . '/send') ?>"
                      method="post"
                      hx-post="<?= site_url('/messages/' . $contact['id'] . '/send') ?>"
                      hx-target="#new-messages"
                      hx-swap="beforebegin"
                      hx-on::after-request="this.reset(); document.getElementById('messages-container').scrollTop = document.getElementById('messages-container').scrollHeight;"
                      class="flex items-center gap-2">
                    <?= csrf_field() ?>
                    <input type="text" name="body" placeholder="Ketik pesan..." required maxlength="1000"
                           class="flex-1 px-4 py-2.5 text-xs bg-canvas border border-line rounded-xl focus:ring-2 focus:ring-brand-500 text-ink"
                           autocomplete="off">
                    <button type="submit" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-soft transition flex items-center gap-1.5">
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
</script>
<?= $this->endSection() ?>
