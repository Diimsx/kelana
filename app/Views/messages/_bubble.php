<?php
    $isMine = ((int) $msg['sender_id'] === $userId);
?>
<div class="flex <?= $isMine ? 'justify-end' : 'justify-start' ?>">
    <div class="max-w-[75%] <?= $isMine ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink border border-line shadow-soft' ?> rounded-2xl px-4 py-2.5 text-xs leading-relaxed">
        <p><?= esc($msg['body']) ?></p>
        <p class="text-[9px] mt-1 <?= $isMine ? 'text-white/80' : 'text-ink-faint' ?> text-right flex items-center justify-end gap-1">
            <span><?= date('H:i', strtotime($msg['created_at'])) ?></span>
            <?php if ($isMine && $msg['is_read']): ?>
                <i class="fa-solid fa-check-double text-[9px]"></i>
            <?php endif; ?>
        </p>
    </div>
</div>
