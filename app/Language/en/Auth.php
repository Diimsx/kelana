<?php

// Override CodeIgniter Shield Auth messages in Indonesian
return [
    'badAttempt'            => 'Email atau password salah. Silakan periksa kembali kredensial Anda.',
    'invalidPassword'       => 'Password salah. Silakan periksa kembali password Anda.',
    'bannedUser'            => 'Akun Anda sedang dinonaktifkan / terkena sanksi.',
    'logOutBannedUser'      => 'Anda telah keluar karena akun sedang dinonaktifkan.',
    'invalidEmail'          => 'Email "{0}" belum terdaftar di sistem KELANA.',
    'unableSendEmailToUser' => 'Gagal mengirim email ke "{0}". Server email (SMTP) belum dikonfigurasi. Jika menggunakan Gmail, silakan masuk dengan tombol "Lanjutkan dengan Google".',
    'throttled'             => 'Terlalu banyak percobaan. Silakan coba lagi dalam {0} detik.',

    'email'           => 'Alamat Email',
    'username'        => 'Username',
    'password'        => 'Password',
    'passwordConfirm' => 'Konfirmasi Password',

    'registerDisabled' => 'Pendaftaran akun baru saat ini sedang ditutup.',
    'registerSuccess'  => 'Selamat datang di KELANA! Akun Anda berhasil dibuat.',

    'magicLinkSubject'   => 'Tautan Masuk Instan (Magic Link) — KELANA',
    'magicTokenNotFound' => 'Tautan masuk tidak valid atau sudah digunakan.',
    'magicLinkExpired'   => 'Maaf, tautan masuk sudah kedaluwarsa. Silakan minta tautan baru.',
    'magicLinkDisabled'  => 'Fitur masuk tanpa password sedang dinonaktifkan.',
    'successLogout'      => 'Anda telah berhasil keluar.',

    'errorPasswordLength'       => 'Password minimal harus terdiri dari {0, number} karakter.',
    'suggestPasswordLength'     => 'Gunakan minimal 8 karakter dengan kombinasi huruf dan angka agar lebih aman.',
    'errorPasswordCommon'       => 'Password terlalu umum dan mudah ditebak. Gunakan kombinasi yang lebih unik.',
    'suggestPasswordCommon'     => 'Hindari password yang sering digunakan seperti 12345678 atau password.',
    'errorPasswordPersonal'     => 'Password tidak boleh mirip atau mengandung nama/bagian dari email atau username Anda.',
    'suggestPasswordPersonal'   => 'Jangan gunakan kata dari alamat email atau username sebagai password.',
    'errorPasswordTooSimilar'   => 'Password terlalu mirip dengan username Anda.',
    'suggestPasswordTooSimilar' => 'Gunakan password yang berbeda dari username Anda.',
    'errorPasswordEmpty'        => 'Password wajib diisi.',
    'errorPasswordTooLongBytes' => 'Password melebihi batas panjang maksimum.',
];
