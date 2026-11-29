<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" type="image/x-icon" href="{{ asset('sigap.ico') }}">
<link rel="shortcut icon" href="{{ asset('sigap.ico') }}">

{{-- Google Fonts: Plus Jakarta Sans (500-800) & Inter (400-600) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    {{-- Fallback Tailwind CDN dengan Design Tokens SIGAP v2.0 (Apple-inspired, Green-forward) --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#1B5E3B',
                            mid: '#2C7A52',
                            soft: '#3D9668',
                            dark: '#0F3D26',
                            light: '#E7F1E9',
                            softer: '#F0F6F1',
                            glow: '#A7D9B8',
                        },
                        secondary: {
                            DEFAULT: '#A7C957',
                            light: '#EDF5D8',
                        },
                        canvas: '#F1F5EE',
                        ink: {
                            DEFAULT: '#0F1A14',
                            soft: '#5B6670',
                            muted: '#98A2AC',
                        },
                        success: '#16A34A',
                        warning: '#E08A1E',
                        danger: '#DC2626',
                        info: '#2563EB',
                    },
                    fontFamily: {
                        heading: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    letterSpacing: {
                        tightest: '-0.025em',
                    },
                    boxShadow: {
                        soft: '0 1px 2px rgba(16,24,40,0.03), 0 12px 32px -12px rgba(16,24,40,0.08)',
                        lift: '0 1px 2px rgba(16,24,40,0.03), 0 20px 48px -16px rgba(16,24,40,0.14)',
                        glass: '0 0 0 1px rgba(255,255,255,0.5) inset, 0 20px 40px -20px rgba(16,24,40,0.12)',
                        button: '0 1px 0 rgba(255,255,255,0.25) inset, 0 10px 24px -8px rgba(27,94,59,0.55)',
                        green: '0 1px 2px rgba(16,24,40,0.03), 0 18px 40px -18px rgba(27,94,59,0.35)',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; background-color: #F1F5EE; color: #0F1A14; }
        h1, h2, h3, h4, .font-heading { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
@endif

{{-- Lucide Icons & GSAP CDN --}}
<script defer src="https://unpkg.com/lucide@latest"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>

<script>
    window.SigapUI = {
        init() {
            if (window.lucide) {
                window.lucide.createIcons();
            }

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (window.gsap && !prefersReduced) {
                const fadeItems = document.querySelectorAll('[data-gsap="fade-up"]');
                if (fadeItems.length > 0) {
                    window.gsap.fromTo(
                        fadeItems,
                        { y: 10, opacity: 0 },
                        { y: 0, opacity: 1, duration: 0.28, stagger: 0.035, ease: 'power2.out', clearProps: 'transform,opacity' }
                    );
                }
            }
        }
    };

    document.addEventListener('DOMContentLoaded', () => window.SigapUI.init());
    document.addEventListener('livewire:navigated', () => window.SigapUI.init());
    document.addEventListener('livewire:init', () => {
        if (window.Livewire) {
            window.Livewire.hook('morphed', () => {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        }
    });
</script>
