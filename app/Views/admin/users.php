<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-users"></i>
                </span>
                <span>Kelola Pengguna & Peran</span>
            </h1>
            <p class="text-xs text-ink-soft">Atur hak akses moderator, suspend, serta sanksi ban permanen pengguna.</p>
        </div>
        <a href="<?= site_url('/admin') ?>" class="px-4 py-2 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Dashboard Admin</span>
        </a>
    </div>

    <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-xs text-left">
            <thead class="bg-canvas text-ink-soft uppercase font-bold text-[11px] border-b border-line">
                <tr>
                    <th class="p-4">Pengguna</th>
                    <th class="p-4">Email</th>
                    <th class="p-4">Peran (Grup)</th>
                    <th class="p-4">Terdaftar</th>
                    <th class="p-4 text-right">Tindakan Kelola</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-canvas transition">
                        <td class="p-4 font-bold text-ink">
                            @<?= esc($u->username) ?>
                            <?php if ($u->id === auth()->id()): ?>
                                <span class="ml-1 text-[10px] bg-brand-50 text-brand-700 px-2 py-0.5 rounded-full font-bold">Anda</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-ink-soft"><?= esc($u->email) ?></td>
                        <td class="p-4">
                            <?php foreach ($u->getGroups() as $grp): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold 
                                    <?= $grp === 'superadmin' ? 'bg-purple-100 text-purple-800' : ($grp === 'moderator' ? 'bg-amber-100 text-amber-800' : 'bg-canvas text-ink-soft border border-line') ?>">
                                    <?= strtoupper($grp) ?>
                                </span>
                            <?php endforeach; ?>
                        </td>
                        <td class="p-4 text-ink-faint"><?= date('d M Y', strtotime($u->created_at)) ?></td>
                        <td class="p-4 text-right">
                            <?php if ($u->id !== auth()->id() && ! $u->inGroup('superadmin')): ?>
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Toggle Moderator -->
                                    <form action="<?= site_url('/admin/users/' . $u->id . '/status') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_moderator">
                                        <button type="submit" class="px-3 py-1.5 text-xs rounded-full font-semibold transition
                                                <?= $u->inGroup('moderator') ? 'bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200' : 'bg-canvas text-ink-soft hover:bg-brand-50 hover:text-brand-600 border border-line' ?>">
                                            <?= $u->inGroup('moderator') ? 'Cabut Moderator' : 'Jadikan Moderator' ?>
                                        </button>
                                    </form>

                                    <!-- Permanent Ban Form -->
                                    <form action="<?= site_url('/admin/users/' . $u->id . '/status') ?>" method="post"
                                          onsubmit="let r = prompt('Alasan Ban Permanen untuk @<?= esc($u->username) ?>:'); if(!r) return false; this.reason.value = r;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="permanent_ban">
                                        <input type="hidden" name="reason" value="">
                                        <button type="submit" class="px-3 py-1.5 bg-danger-50 hover:bg-danger-100 text-danger-600 text-xs font-semibold rounded-full border border-danger-200 transition" title="Ban Permanen">
                                            Ban
                                        </button>
                                    </form>

                                    <!-- Lift Sanctions -->
                                    <form action="<?= site_url('/admin/users/' . $u->id . '/status') ?>" method="post" onsubmit="return confirm('Pulihkan seluruh status sanksi pengguna ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="lift_sanction">
                                        <button type="submit" class="p-1.5 text-success-500 hover:text-success-600 transition" title="Pulihkan Sanksi">
                                            <i class="fa-solid fa-rotate-left text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="text-[11px] text-ink-faint italic">Sistem Pemilik</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="mt-6">
        <?= $pager->links() ?>
    </div>
</div>
<?= $this->endSection() ?>
