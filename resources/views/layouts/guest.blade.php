<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'VitalHealth') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Inter','system-ui','sans-serif'] } } }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * { box-sizing:border-box; -webkit-font-smoothing:antialiased; }
        body { margin:0; padding:0; font-family:'Inter',system-ui,sans-serif; }

        .input-icon-wrap { position:relative; }
        .input-icon-wrap .icon {
            position:absolute;left:13px;top:50%;transform:translateY(-50%);
            font-size:13px;color:#94A3B8;pointer-events:none;transition:color .15s;
        }
        .input-icon-wrap input {
            width:100%;border:1.5px solid #E8EEF4;border-radius:10px;
            padding:10.5px 14px 10.5px 38px;font-size:13px;color:#1E293B;
            background:#F7FAFC;font-family:inherit;
            transition:border-color .15s, box-shadow .15s, background .15s;outline:none;
        }
        .input-icon-wrap input:focus {
            border-color:#0891B2;
            box-shadow:0 0 0 3px rgba(8,145,178,.12);
            background:#fff;
        }
        .input-icon-wrap input:focus + .icon,
        .input-icon-wrap:focus-within .icon { color:#0891B2; }
        .input-icon-wrap input.error-field { border-color:#FCA5A5; background:#FEF2F2; }

        .btn-submit {
            width:100%;background:#0891B2;color:#fff;border:none;
            border-radius:11px;padding:13px;font-size:13.5px;font-weight:700;
            cursor:pointer;font-family:inherit;letter-spacing:-.1px;
            box-shadow:0 4px 16px rgba(8,145,178,.3);
            display:flex;align-items:center;justify-content:center;gap:8px;
            transition:background .15s, box-shadow .15s, transform .1s;
        }
        .btn-submit:hover { background:#0E7490; box-shadow:0 6px 22px rgba(8,145,178,.38); }
        .btn-submit:active { transform:scale(0.98); }

        /* SVG wave */
        .hero-wave {
            position:absolute;bottom:-1px;left:0;width:100%;overflow:hidden;line-height:0;
        }
    </style>
</head>
<body style="min-height:100vh;background:#EEF4FB;">

    {{-- ══ Hero banner ══ --}}
    <div style="position:relative;width:100%;background:linear-gradient(130deg,#0C4A6E 0%,#0369A1 45%,#0891B2 100%);padding:42px 24px 90px;overflow:hidden;">

        {{-- Dot texture --}}
        <div style="position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.055) 1px,transparent 1px);background-size:22px 22px;pointer-events:none;"></div>

        {{-- Decorative rings --}}
        <div style="position:absolute;right:-80px;top:-80px;width:280px;height:280px;border-radius:50%;border:1px solid rgba(255,255,255,.06);pointer-events:none;"></div>
        <div style="position:absolute;right:-40px;top:-40px;width:180px;height:180px;border-radius:50%;border:1px solid rgba(255,255,255,.08);pointer-events:none;"></div>
        <div style="position:absolute;left:-60px;bottom:40px;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.05),transparent 70%);pointer-events:none;"></div>

        {{-- Logo + brand centered --}}
        <div style="position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:10px;">
            <div style="width:52px;height:52px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);border-radius:16px;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(0,0,0,.15);">
                <svg width="24" height="24" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="6" y="0" width="4" height="16" rx="1.5" fill="white"/>
                        <rect x="0" y="6" width="16" height="4" rx="1.5" fill="white"/>
                    </svg>
            </div>
            <div style="text-align:center;">
                <div style="font-size:20px;font-weight:900;color:#fff;letter-spacing:-.5px;line-height:1;">VitalHealth</div>
                <div style="font-size:10.5px;font-weight:500;color:rgba(255,255,255,.55);letter-spacing:.1em;text-transform:uppercase;margin-top:3px;">Plateforme médicale</div>
            </div>
        </div>

        {{-- Pill chips --}}
        <div style="position:relative;z-index:1;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:20px;flex-wrap:wrap;">
            @foreach([
                ['icon'=>'bi-calendar2-check','label'=>'RDV en ligne'],
                ['icon'=>'bi-shield-check',   'label'=>'Données sécurisées'],
                ['icon'=>'bi-cpu',            'label'=>'IA médicale'],
            ] as $chip)
            <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18);padding:5px 12px;border-radius:20px;">
                <i class="bi {{ $chip['icon'] }}" style="font-size:11px;color:#BAE6FD;"></i>
                <span style="font-size:11px;font-weight:600;color:rgba(255,255,255,.85);">{{ $chip['label'] }}</span>
            </div>
            @endforeach
        </div>

        {{-- Wave SVG --}}
        <div class="hero-wave">
            <svg viewBox="0 0 1440 54" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" style="display:block;width:100%;height:54px;">
                <path d="M0,32 C360,60 1080,0 1440,32 L1440,54 L0,54 Z" fill="#EEF4FB"/>
            </svg>
        </div>
    </div>

    {{-- ══ Card (overlapping hero) ══ --}}
    <div style="display:flex;flex-direction:column;align-items:center;padding:0 20px 60px;margin-top:-48px;position:relative;z-index:10;">

        <div style="width:100%;max-width:420px;">

            {{-- Form card --}}
            <div style="background:#fff;border-radius:20px;padding:34px 34px 28px;box-shadow:0 8px 8px rgba(0,0,0,.04),0 16px 48px rgba(0,0,0,.1);border:1px solid rgba(255,255,255,.9);">
                {{ $slot }}
            </div>

            {{-- Trust badges --}}
            <div style="display:flex;align-items:center;justify-content:center;gap:20px;margin-top:20px;flex-wrap:wrap;">
                @foreach([
                    ['icon'=>'bi-lock-fill',   'label'=>'SSL sécurisé'],
                    ['icon'=>'bi-eye-slash',   'label'=>'Confidentialité'],
                    ['icon'=>'bi-award',       'label'=>'RGPD conforme'],
                ] as $t)
                <div style="display:flex;align-items:center;gap:5px;">
                    <i class="bi {{ $t['icon'] }}" style="font-size:11px;color:#94A3B8;"></i>
                    <span style="font-size:11px;color:#94A3B8;font-weight:500;">{{ $t['label'] }}</span>
                </div>
                @endforeach
            </div>

            <p style="text-align:center;font-size:11px;color:#CBD5E1;margin-top:16px;">&copy; {{ date('Y') }} VitalHealth · Tous droits réservés</p>
        </div>

    </div>

</body>
</html>
