<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Periksa Email Anda — KELANA</title>

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <script src="<?= base_url('assets/js/tailwind.js') ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        canvas: '#fffaf5',
                        surface: '#ffffff',
                        ink: '#26170e',
                        'ink-soft': '#6e5a4c',
                        'ink-faint': '#a8958a',
                        line: '#f5e6d8',
                        brand: {
                            50: '#fff7ed', 100: '#ffedd5', 200: '#fed7aa', 300: '#fdba74',
                            400: '#fb923c', 500: '#f97316', 600: '#ea580c', 700: '#c2410c',
                            800: '#9a3412', 900: '#7c2d12',
                        },
                    },
                    fontFamily: {
                        display: ['"Bricolage Grotesque"', 'sans-serif'],
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    borderRadius: { card: '1.75rem', field: '1rem' },
                    boxShadow: {
                        soft: '0 1px 2px rgb(124 45 18 / 0.04), 0 10px 30px -12px rgb(124 45 18 / 0.14)',
                    }
                }
            }
        }
    </script>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<div class="min-h-full flex items-center justify-center px-6 py-12 sm:px-12">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="flex items-center gap-3 mb-8 justify-center">
            <div class="w-11 h-11 rounded-full bg-brand-500 flex items-center justify-center text-white shadow-soft">
                <i class="fa-solid fa-compass text-lg"></i>
            </div>
            <span class="font-display text-2xl font-bold text-ink tracking-tight">KELANA</span>
        </div>

        <div class="bg-surface rounded-card border border-line p-8 shadow-soft text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-4 text-2xl border border-emerald-200">
                <i class="fa-solid fa-envelope-circle-check"></i>
            </div>
            <h2 class="font-display text-2xl font-extrabold text-ink">Periksa Kotak Masuk Anda!</h2>
            <p class="text-xs text-ink-soft mt-2 leading-relaxed">
                Kami telah mengirimkan tautan masuk rahasia (Magic Link) ke email Anda. Silakan klik tautan di email tersebut untuk langsung masuk ke akun Kelana Anda.
            </p>

            <div class="mt-6 pt-5 border-t border-line">
                <a href="<?= url_to('login') ?>" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-canvas hover:bg-line border border-line text-xs font-bold text-ink transition">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
