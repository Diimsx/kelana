<!-- Fonts & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= base_url('assets/css/fontawesome.min.css') ?>">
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
                    'ink-soft': '#5e4b3f',
                    'ink-faint': '#736054',
                    line: '#ead9c9',
                    brand: {
                        50: '#fff7ed',
                        100: '#ffedd5',
                        200: '#fed7aa',
                        300: '#fdba74',
                        400: '#fb923c',
                        500: '#f97316',
                        600: '#cc440a',
                        700: '#b83c09',
                        800: '#9a3412',
                        900: '#7c2d12',
                    },
                    success: {
                        50: '#ecfdf3',
                        500: '#15803d',
                    },
                    warning: {
                        50: '#fffbeb',
                        500: '#b45309',
                    },
                    danger: {
                        50: '#fef2f2',
                        500: '#b91c1c',
                    }
                },
                fontFamily: {
                    display: ['"Bricolage Grotesque"', 'sans-serif'],
                    sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                },
                borderRadius: {
                    card: '1.75rem',
                    field: '1rem',
                },
                boxShadow: {
                    soft: '0 1px 2px rgb(124 45 18 / 0.04), 0 10px 30px -12px rgb(124 45 18 / 0.14)',
                    lift: '0 2px 6px rgb(124 45 18 / 0.06), 0 22px 44px -18px rgb(204 68 10 / 0.38)',
                    glow: '0 0 0 4px rgb(249 115 22 / 0.22)',
                }
            }
        }
    }
</script>
<style>
    html, body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background-color: #fffaf5;
        overflow-x: clip;
    }
    h1, h2, h3, .font-display {
        font-family: 'Bricolage Grotesque', sans-serif;
    }
    [x-cloak] {
        display: none !important;
    }

    /* Native pointer affordance across interactive controls (R-39) */
    a[href], button, summary, select, label[for],
    label:has(> input[type="checkbox"], > input[type="radio"]),
    [role="button"], [role="link"], [role="tab"], [role="menuitem"], [role="option"], [role="switch"],
    input[type="checkbox"], input[type="radio"], input[type="file"],
    input[type="submit"], input[type="button"], input[type="reset"], input[type="range"] {
        cursor: pointer;
    }
    :disabled, [aria-disabled="true"] {
        cursor: not-allowed;
    }

    /* High-contrast visible keyboard focus ring replacing outline: none (R-32) */
    :where(a, button, input, select, textarea, summary, [tabindex], [role="button"], [role="tab"]):focus-visible {
        outline: 2px solid #9a3412;
        outline-offset: 2px;
        box-shadow: 0 0 0 4px rgb(249 115 22 / 0.24);
    }

    /* Keyboard skip link */
    .skip-link {
        position: fixed;
        top: -120px;
        left: 1rem;
        z-index: 100;
        background-color: #26170e;
        color: #ffffff;
        padding: 0.65rem 1.15rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
        transition: top 150ms ease;
    }
    .skip-link:focus {
        top: 1rem;
    }

    @keyframes floatSlow {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-6px); }
    }
    .animate-float {
        animation: floatSlow 5s ease-in-out infinite;
    }

    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    .animate-shimmer {
        background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
    }

    /* Respect reduced-motion preferences (R-19, R-39) */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
        .animate-float, .animate-shimmer, .animate-pulse, .animate-ping, .animate-bounce {
            animation: none !important;
        }
    }
</style>
