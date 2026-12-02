<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="max-w-4xl mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <a href="<?= site_url("/trips/{$trip['id']}") ?>" class="text-brand-500 hover:underline text-sm mb-2 inline-block">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Trip
            </a>
            <h1 class="text-2xl font-bold text-ink font-display">
                <i class="fa-solid fa-users mr-2 text-brand-600" aria-hidden="true"></i>
                Kolaborator: <?= esc($trip['destination']) ?>
            </h1>
            <p class="text-ink-soft mt-1">Undang teman untuk merencanakan perjalanan bersama</p>
        </div>
    </div>

    <!-- Invite Form -->
    <div class="bg-surface rounded-2xl shadow-soft p-6 mb-6 border border-ink/5">
        <h2 class="text-lg font-semibold text-ink mb-4">
            <i class="fa-solid fa-user-plus mr-2 text-brand-500"></i>
            Undang Kolaborator Baru
        </h2>
        <form action="<?= site_url("/trips/{$trip['id']}/collaborators/invite") ?>" method="POST" class="flex flex-col sm:flex-row gap-3">
            <?= csrf_field() ?>
            <div class="flex-1">
                <input type="text" name="username" placeholder="Username atau email teman..."
                    class="w-full px-4 py-3 rounded-xl border border-ink/10 bg-canvas text-ink placeholder-ink/40 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition"
                    required>
            </div>
            <div class="w-full sm:w-40">
                <select name="role" aria-label="Peran kolaborator" class="w-full min-h-[44px] px-4 py-3 rounded-xl border border-line bg-canvas text-ink transition">
                    <option value="viewer">Viewer</option>
                    <option value="editor">Editor</option>
                </select>
            </div>
            <button type="submit" class="min-h-[44px] px-6 py-3 bg-brand-600 text-white rounded-xl font-semibold hover:bg-brand-700 transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-paper-plane mr-2" aria-hidden="true"></i> Kirim Undangan
            </button>
        </form>
        <div class="mt-3 text-xs text-ink-soft">
            <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
            <strong>Viewer</strong>: hanya dapat melihat itinerary. <strong>Editor</strong>: dapat mengedit, menambah, dan menghapus aktivitas.
        </div>
    </div>

    <!-- Collaborators List -->
    <div class="bg-surface rounded-2xl shadow-soft border border-ink/5 overflow-hidden">
        <div class="px-6 py-4 border-b border-ink/5">
            <h2 class="text-lg font-semibold text-ink">
                <i class="fa-solid fa-people-group mr-2 text-brand-500"></i>
                Daftar Kolaborator
                <span class="text-sm font-normal text-ink/50 ml-2">(<?= count($collaborators) ?> orang)</span>
            </h2>
        </div>

        <?php if (empty($collaborators)): ?>
            <div class="px-6 py-12 text-center text-ink/50">
                <i class="fa-solid fa-user-group text-4xl mb-3 text-ink/20"></i>
                <p class="text-lg font-medium">Belum ada kolaborator</p>
                <p class="text-sm mt-1">Undang teman menggunakan form di atas untuk mulai merencanakan bersama!</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-ink/5">
                <?php foreach ($collaborators as $collab): ?>
                    <div class="px-6 py-4 flex items-center justify-between hover:bg-canvas/50 transition" x-data="{ showActions: false }">
                        <div class="flex items-center gap-4">
                            <!-- Avatar -->
                            <div class="w-12 h-12 rounded-full bg-brand-500/10 flex items-center justify-center overflow-hidden">
                                <?php $cAvatar = avatar_url($collab['avatar'] ?? null); ?>
                                <?php if (! empty($cAvatar)): ?>
                                    <img src="<?= esc($cAvatar) ?>" alt="" class="w-full h-full object-cover"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='block';">
                                    <span class="text-brand-500 font-bold text-lg" style="display: none;">
                                        <?= strtoupper(substr($collab['display_name'] ?? $collab['username'] ?? '?', 0, 1)) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-brand-500 font-bold text-lg">
                                        <?= strtoupper(substr($collab['display_name'] ?? $collab['username'] ?? '?', 0, 1)) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Info -->
                            <div>
                                <div class="flex items-center gap-2">
                                    <a href="<?= site_url('/u/' . esc($collab['username'])) ?>" class="font-semibold text-ink hover:text-brand-500 transition">
                                        <?= esc($collab['display_name'] ?? $collab['username']) ?>
                                    </a>
                                    <span class="text-xs text-ink/40">@<?= esc($collab['username']) ?></span>
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <!-- Role Badge -->
                                    <?php if ($collab['role'] === 'editor'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i> Editor
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                            <i class="fa-solid fa-eye mr-1"></i> Viewer
                                        </span>
                                    <?php endif; ?>

                                    <!-- Status Badge -->
                                    <?php if ($collab['status'] === 'pending'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                                            <i class="fa-solid fa-clock mr-1"></i> Menunggu
                                        </span>
                                    <?php elseif ($collab['status'] === 'accepted'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                            <i class="fa-solid fa-check mr-1"></i> Aktif
                                        </span>
                                    <?php elseif ($collab['status'] === 'rejected'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                            <i class="fa-solid fa-xmark mr-1"></i> Ditolak
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Actions (Owner only) -->
                        <div class="flex items-center gap-2 relative">
                            <button @click="showActions = !showActions" class="p-2 rounded-lg hover:bg-ink/5 text-ink/40 hover:text-ink transition">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div x-show="showActions" @click.outside="showActions = false"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 top-10 w-48 bg-surface rounded-xl shadow-lg border border-ink/10 py-1 z-20">

                                <?php if ($collab['status'] === 'accepted'): ?>
                                    <!-- Change Role -->
                                    <form action="<?= site_url("/trips/{$trip['id']}/collaborators/{$collab['id']}/role") ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <?php if ($collab['role'] === 'viewer'): ?>
                                            <input type="hidden" name="role" value="editor">
                                            <button type="submit" class="w-full px-4 py-2 text-left text-sm hover:bg-canvas transition flex items-center gap-2 text-ink">
                                                <i class="fa-solid fa-pen-to-square w-4 text-emerald-500"></i> Jadikan Editor
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="role" value="viewer">
                                            <button type="submit" class="w-full px-4 py-2 text-left text-sm hover:bg-canvas transition flex items-center gap-2 text-ink">
                                                <i class="fa-solid fa-eye w-4 text-blue-500"></i> Jadikan Viewer
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>

                                <!-- Remove -->
                                <form action="<?= site_url("/trips/{$trip['id']}/collaborators/{$collab['user_id']}/remove") ?>" method="POST"
                                    onsubmit="return confirm('Yakin ingin mengeluarkan kolaborator ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="w-full px-4 py-2 text-left text-sm hover:bg-red-50 transition flex items-center gap-2 text-red-600">
                                        <i class="fa-solid fa-user-minus w-4"></i> Keluarkan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info Card -->
    <div class="mt-6 bg-blue-50 border border-blue-200 rounded-2xl p-5">
        <h3 class="font-semibold text-blue-800 mb-2">
            <i class="fa-solid fa-circle-info mr-2"></i> Tentang Kolaborasi Trip
        </h3>
        <ul class="text-sm text-blue-700 space-y-1.5">
            <li><i class="fa-solid fa-check text-blue-500 mr-2"></i> <strong>Viewer</strong> dapat melihat seluruh itinerary, packing list, dan budget trip.</li>
            <li><i class="fa-solid fa-check text-blue-500 mr-2"></i> <strong>Editor</strong> dapat menambah, mengedit, menghapus aktivitas, dan mengubah urutan jadwal.</li>
            <li><i class="fa-solid fa-check text-blue-500 mr-2"></i> Hanya <strong>pemilik trip</strong> yang bisa mengundang, mengeluarkan, dan mengubah role kolaborator.</li>
            <li><i class="fa-solid fa-check text-blue-500 mr-2"></i> Kolaborator akan menerima <strong>notifikasi</strong> saat diundang.</li>
        </ul>
    </div>
</div>

<?= $this->endSection() ?>
