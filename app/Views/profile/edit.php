<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-xl mx-auto space-y-8">
    <div>
        <h1 class="text-2xl font-display font-extrabold text-ink">Pengaturan Profil</h1>
        <p class="text-xs text-ink-soft">Kelola identitas, privasi akun, dan preferensi profil Anda di KELANA.</p>
    </div>

    <!-- Edit Profile Form -->
    <form action="<?= site_url('/profile/edit') ?>" method="post" enctype="multipart/form-data"
          class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6"
          x-data="{
              avatarPreview: '<?= ! empty($profile['avatar']) ? (str_starts_with($profile['avatar'], 'http') ? esc($profile['avatar'], 'js') : site_url('/uploads/avatars/' . esc($profile['avatar'], 'js'))) : '' ?>',
              previewImage(event) {
                  const file = event.target.files[0];
                  if (file) {
                      this.avatarPreview = URL.createObjectURL(file);
                  }
              }
          }">
        <?= csrf_field() ?>

        <div>
            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Foto Profil (Avatar)</label>
            <div class="flex items-center gap-4">
                <template x-if="avatarPreview">
                    <img :src="avatarPreview" alt="Avatar" class="w-16 h-16 rounded-full object-cover border-2 border-brand-500 shadow-soft">
                </template>
                <template x-if="!avatarPreview">
                    <span class="w-16 h-16 rounded-full bg-gradient-to-tr from-brand-500 to-amber-500 text-white font-display font-extrabold text-2xl flex items-center justify-center shadow-soft">
                        <?= strtoupper(substr($user->username, 0, 1)) ?>
                    </span>
                </template>

                <div>
                    <input type="file" name="avatar" @change="previewImage($event)" accept="image/jpeg,image/png,image/webp,image/gif"
                           class="text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-600 hover:file:bg-brand-100 transition cursor-pointer">
                    <p class="text-[10px] text-ink-faint mt-1">Format: JPG, PNG, WEBP, GIF. Maksimal 5MB.</p>
                </div>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1">Nama Tampilan <span class="text-danger-500">*</span></label>
            <input type="text" name="display_name" value="<?= esc($profile['display_name'] ?? $user->username) ?>" required maxlength="100"
                   class="w-full px-4 py-2.5 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink">
        </div>

        <div>
            <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1">Bio Singkat</label>
            <textarea name="bio" rows="3" maxlength="255" placeholder="Ceritakan sedikit tentang minat jalan-jalan Anda..."
                      class="w-full p-3 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink"><?= esc($profile['bio'] ?? '') ?></textarea>
        </div>

        <div class="pt-2 border-t border-line">
            <label class="flex items-center gap-3 cursor-pointer select-none">
                <input type="checkbox" name="is_private" value="1" <?= ! empty($profile['is_private']) ? 'checked' : '' ?> class="rounded text-brand-500 focus:ring-brand-500 border-line">
                <div>
                    <span class="text-xs font-bold text-ink">Akun Privat</span>
                    <p class="text-[11px] text-ink-faint">Hanya pengikut yang Anda setujui yang dapat melihat detail postingan Anda.</p>
                </div>
            </label>
        </div>

        <div class="flex justify-between items-center pt-4 border-t border-line">
            <a href="<?= site_url('/profile/blocks') ?>" class="text-xs text-ink-soft hover:text-brand-600 font-semibold transition flex items-center gap-1.5">
                <i class="fa-solid fa-ban text-[11px]"></i>
                <span>Kelola Blokir Pengguna</span>
            </a>
            <button type="submit" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                Simpan Perubahan
            </button>
        </div>
    </form>

    <!-- Danger Zone: Account Deletion (F-14) -->
    <div class="bg-danger-50/70 rounded-card border border-danger-500/20 p-6 sm:p-8 space-y-4 shadow-soft">
        <h3 class="text-sm font-display font-bold text-danger-500 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>Zona Berbahaya: Hapus Akun</span>
        </h3>
        <p class="text-xs text-danger-500/90 leading-relaxed">
            Menghapus akun akan memusnahkan seluruh rencana liburan, postingan, foto, dan preferensi Anda secara permanen. Komentar yang pernah Anda buat akan dianonimkan menjadi &ldquo;Pengguna terhapus&rdquo;.
        </p>

        <form action="<?= site_url('/profile/delete-account') ?>" method="post" class="space-y-3 pt-2">
            <?= csrf_field() ?>
            <label class="block text-xs font-bold text-danger-500">
                Ketik <span class="font-mono bg-white px-2 py-0.5 rounded border border-danger-300">HAPUS AKUN</span> untuk konfirmasi:
            </label>
            <div class="flex gap-2">
                <input type="text" name="confirm_delete" required placeholder="HAPUS AKUN"
                       class="flex-1 px-4 py-2 text-xs rounded-xl border border-danger-300 bg-white focus:ring-2 focus:ring-danger-500 font-mono text-danger-500">
                <button type="submit" class="px-5 py-2 bg-danger-500 hover:bg-danger-600 text-white font-extrabold text-xs rounded-full transition shadow-sm">
                    Hapus Selamanya
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
