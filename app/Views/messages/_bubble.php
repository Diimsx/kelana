<?php
    $isMine = ((int) $msg['sender_id'] === $userId);
    $attType = $msg['attachment_type'] ?? null;
    $attPath = $msg['attachment_path'] ?? null;
?>
<div class="flex <?= $isMine ? 'justify-end' : 'justify-start' ?>">
    <div class="max-w-[85%] sm:max-w-[70%] <?= $isMine ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink border border-line shadow-soft' ?> rounded-2xl p-3 text-xs leading-relaxed">
        
        <?php if (! empty($attPath)): ?>
            <?php if ($attType === 'image'): ?>
                <a href="<?= site_url('/messages/attachment/' . $attPath) ?>" target="_blank" class="block mb-2 overflow-hidden rounded-xl group relative">
                    <img src="<?= site_url('/messages/attachment/' . $attPath) ?>" alt="Foto" class="max-h-64 max-w-full rounded-xl object-cover hover:scale-101 transition">
                </a>
            <?php elseif ($attType === 'video'): ?>
                <div class="mb-2 rounded-xl overflow-hidden bg-black/40">
                    <video src="<?= site_url('/messages/attachment/' . $attPath) ?>" controls playsinline class="max-h-64 max-w-full rounded-xl"></video>
                </div>
            <?php elseif ($attType === 'audio'): ?>
                <div class="mb-2 flex items-center gap-3 p-2 rounded-xl <?= $isMine ? 'bg-white/15' : 'bg-canvas border border-line' ?>">
                    <div class="w-8 h-8 rounded-full <?= $isMine ? 'bg-white text-brand-600' : 'bg-brand-500 text-white' ?> flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i class="fa-solid fa-microphone text-xs"></i>
                    </div>
                    <div class="flex-1 min-w-[180px] sm:min-w-[220px]">
                        <audio src="<?= site_url('/messages/attachment/' . $attPath) ?>" controls class="w-full h-8" style="<?= $isMine ? 'filter: invert(0.9) hue-rotate(180deg);' : '' ?>"></audio>
                    </div>
                </div>
            <?php elseif ($attType === 'document'): ?>
                <a href="<?= site_url('/messages/attachment/' . $attPath) ?>" download="<?= esc($msg['attachment_name']) ?>"
                   class="mb-2 p-2.5 rounded-xl flex items-center gap-3 <?= $isMine ? 'bg-white/15 hover:bg-white/25 text-white' : 'bg-canvas hover:bg-line border border-line text-ink' ?> transition">
                    <div class="w-9 h-9 rounded-lg <?= $isMine ? 'bg-white text-brand-600' : 'bg-brand-50 text-brand-700' ?> flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <div class="flex-1 min-w-0 pr-2">
                        <p class="font-bold text-xs truncate leading-tight"><?= esc($msg['attachment_name'] ?: 'Dokumen') ?></p>
                        <p class="text-[10px] <?= $isMine ? 'text-white/70' : 'text-ink-faint' ?>"><?= $msg['attachment_size'] ? number_format($msg['attachment_size'] / 1024, 1) . ' KB' : 'Unduh Dokumen' ?></p>
                    </div>
                    <i class="fa-solid fa-arrow-down-to-bracket text-xs <?= $isMine ? 'text-white/80' : 'text-ink-soft' ?>"></i>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (! empty($msg['body'])): ?>
            <p><?= esc($msg['body']) ?></p>
        <?php endif; ?>

        <p class="text-[9px] mt-1 <?= $isMine ? 'text-white/80' : 'text-ink-faint' ?> text-right flex items-center justify-end gap-1">
            <span><?= date('H:i', strtotime($msg['created_at'])) ?></span>
            <?php if ($isMine && $msg['is_read']): ?>
                <i class="fa-solid fa-check-double text-[9px]"></i>
            <?php endif; ?>
        </p>
    </div>
</div>
