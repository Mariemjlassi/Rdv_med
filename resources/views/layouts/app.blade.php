<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'VitalHealth') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand:      '#0891B2',
                        'brand-dk': '#0E7490',
                        'brand-lt': '#D6E7EF',
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        * { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 8px; }
        ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }

        /* Global teal focus ring for all inputs */
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0891B2 !important;
            box-shadow: 0 0 0 3px rgba(214, 231, 239, 0.8);
        }
    </style>
</head>
<body class="font-sans bg-white text-gray-900">

@php
    $isPatient = Auth::user()->isPatient();
    $navUser     = Auth::user();
    $navParts    = explode(' ', $navUser->name);
    $navInitials = strtoupper(substr($navParts[0], 0, 1) . (isset($navParts[1]) ? substr($navParts[1], 0, 1) : ''));
@endphp

@if($isPatient)

    {{-- ══════════════════════════════════════════════════════════
         PATIENT — Navbar horizontale
    ══════════════════════════════════════════════════════════ --}}

    <nav style="position:sticky;top:0;z-index:40;width:100%;height:62px;background:#fff;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;padding:0 28px;gap:24px;box-shadow:0 1px 3px rgba(0,0,0,.04);">

        {{-- Logo --}}
        <a href="{{ route('rendezvous.index') }}"
           style="display:flex;align-items:center;gap:9px;text-decoration:none;flex-shrink:0;">
            <div style="width:32px;height:32px;background:#0891B2;border-radius:9px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(8,145,178,.25);">
                <svg width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="6" y="0" width="4" height="16" rx="1.5" fill="white"/>
                        <rect x="0" y="6" width="16" height="4" rx="1.5" fill="white"/>
                    </svg>
            </div>
            <span style="font-size:15px;font-weight:800;color:#0F172A;letter-spacing:-.4px;">VitalHealth</span>
        </a>

        {{-- Séparateur --}}
        <div style="width:1px;height:24px;background:#E2E8F0;flex-shrink:0;"></div>

        {{-- Liens --}}
        <div style="display:flex;align-items:center;gap:2px;">
            <a href="{{ route('rendezvous.index') }}"
               style="display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:500;text-decoration:none;transition:all .15s;
                      {{ request()->routeIs('rendezvous.index') ? 'color:#0891B2;background:#D6E7EF;' : 'color:#64748B;' }}"
               onmouseover="if(!this.classList.contains('active'))this.style.background='#F8F9FA';this.style.color='#0F172A';"
               onmouseout="if({{ request()->routeIs('rendezvous.index') ? 'false' : 'true' }})this.style.background='';this.style.color='{{ request()->routeIs('rendezvous.index') ? '#0891B2' : '#64748B' }}';">
                <i class="bi bi-calendar-check" style="font-size:13px;"></i>
                Mes Rendez-vous
            </a>

            <a href="{{ route('rendezvous.create') }}"
               style="display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:500;text-decoration:none;transition:all .15s;
                      {{ request()->routeIs('rendezvous.create') ? 'color:#0891B2;background:#D6E7EF;' : 'color:#64748B;' }}"
               onmouseover="if({{ request()->routeIs('rendezvous.create') ? 'false' : 'true' }})this.style.background='#F8F9FA';this.style.color='#0F172A';"
               onmouseout="if({{ request()->routeIs('rendezvous.create') ? 'false' : 'true' }})this.style.background='';this.style.color='#64748B';">
                <i class="bi bi-plus-circle" style="font-size:13px;"></i>
                Nouveau RDV
            </a>

            <a href="{{ route('profile.edit') }}"
               style="display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:500;text-decoration:none;transition:all .15s;
                      {{ request()->routeIs('profile.*') ? 'color:#0891B2;background:#D6E7EF;' : 'color:#64748B;' }}"
               onmouseover="if({{ request()->routeIs('profile.*') ? 'false' : 'true' }})this.style.background='#F8F9FA';this.style.color='#0F172A';"
               onmouseout="if({{ request()->routeIs('profile.*') ? 'false' : 'true' }})this.style.background='';this.style.color='#64748B';">
                <i class="bi bi-person" style="font-size:13px;"></i>
                Mon Profil
            </a>
        </div>

        {{-- Spacer --}}
        <div style="flex:1;"></div>

        {{-- Avatar + Nom + Déconnexion --}}
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <div style="width:32px;height:32px;border-radius:50%;background:#0891B2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-size:11px;font-weight:700;color:#fff;">{{ $navInitials }}</span>
                </div>
                <div style="line-height:1.2;">
                    <div style="font-size:12px;font-weight:600;color:#1E293B;">{{ $navUser->name }}</div>
                    <div style="font-size:10px;color:#94A3B8;">Patient</div>
                </div>
            </div>

            <div style="width:1px;height:24px;background:#E2E8F0;flex-shrink:0;"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        style="display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-size:12.5px;font-weight:600;color:#EF4444;border:none;background:none;cursor:pointer;transition:background .15s;"
                        onmouseover="this.style.background='#FEF2F2';"
                        onmouseout="this.style.background='none';">
                    <i class="bi bi-box-arrow-right" style="font-size:13px;"></i>
                    Déconnexion
                </button>
            </form>
        </div>

    </nav>

    {{-- Contenu pleine largeur --}}
    <main style="width:100%;min-height:calc(100vh - 62px);background:#F8F9FA;">
        {{ $slot }}
    </main>

@else

    {{-- ══════════════════════════════════════════════════════════
         ADMIN / MÉDECIN — Sidebar + Top bar
    ══════════════════════════════════════════════════════════ --}}

    <div class="flex min-h-screen">

        @include('layouts.navigation')

        {{-- ── Fixed top bar ── --}}
        <header style="position:fixed;top:0;left:240px;right:0;height:60px;background:#fff;border-bottom:1px solid #E2E8F0;z-index:30;display:flex;align-items:center;padding:0 24px;gap:16px;">

            {{-- Search --}}
            <div style="flex:1;max-width:300px;position:relative;">
                <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);font-size:12px;color:#94A3B8;pointer-events:none;"></i>
                <input type="text" placeholder="Rechercher…"
                       style="width:100%;padding:7px 12px 7px 32px;border:1px solid #E2E8F0;border-radius:9px;font-size:12.5px;font-family:inherit;color:#334155;background:#F8F9FA;outline:none;transition:all .15s;"
                       onfocus="this.style.borderColor='#0891B2';this.style.boxShadow='0 0 0 3px rgba(214,231,239,0.8)';this.style.background='#fff';"
                       onblur="this.style.borderColor='#E2E8F0';this.style.boxShadow='none';this.style.background='#F8F9FA';">
            </div>

            <div style="flex:1;"></div>

            {{-- Bell --}}
            <button style="width:34px;height:34px;border-radius:9px;border:1px solid #E2E8F0;background:#F8F9FA;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#64748B;position:relative;transition:all .15s;"
                    onmouseover="this.style.background='#D6E7EF';this.style.color='#0891B2';this.style.borderColor='#B2D4E2';"
                    onmouseout="this.style.background='#F8F9FA';this.style.color='#64748B';this.style.borderColor='#E2E8F0';">
                <i class="bi bi-bell" style="font-size:13px;"></i>
                <span style="position:absolute;top:7px;right:7px;width:7px;height:7px;background:#EF4444;border-radius:50%;border:1.5px solid #fff;"></span>
            </button>

            {{-- Mail --}}
            <button style="width:34px;height:34px;border-radius:9px;border:1px solid #E2E8F0;background:#F8F9FA;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#64748B;transition:all .15s;"
                    onmouseover="this.style.background='#D6E7EF';this.style.color='#0891B2';this.style.borderColor='#B2D4E2';"
                    onmouseout="this.style.background='#F8F9FA';this.style.color='#64748B';this.style.borderColor='#E2E8F0';">
                <i class="bi bi-envelope" style="font-size:13px;"></i>
            </button>

            <div style="width:1px;height:28px;background:#E2E8F0;flex-shrink:0;"></div>

            {{-- User info --}}
            <div style="display:flex;align-items:center;gap:9px;">
                <div style="width:32px;height:32px;border-radius:50%;background:#0891B2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-size:11px;font-weight:700;color:#fff;">{{ $navInitials }}</span>
                </div>
                <div style="line-height:1.2;">
                    <div style="font-size:12px;font-weight:600;color:#1E293B;">{{ $navUser->name }}</div>
                    <div style="font-size:10px;color:#94A3B8;">{{ match($navUser->role) { 'admin' => 'Admin', 'medecin' => 'Médecin', default => 'Patient' } }}</div>
                </div>
            </div>

            {{-- Gear --}}
            <a href="{{ route('profile.edit') }}"
               style="width:34px;height:34px;border-radius:9px;border:1px solid #E2E8F0;background:#F8F9FA;display:flex;align-items:center;justify-content:center;color:#64748B;text-decoration:none;transition:all .15s;"
               onmouseover="this.style.background='#D6E7EF';this.style.color='#0891B2';this.style.borderColor='#B2D4E2';"
               onmouseout="this.style.background='#F8F9FA';this.style.color='#64748B';this.style.borderColor='#E2E8F0';">
                <i class="bi bi-gear" style="font-size:13px;"></i>
            </a>

        </header>

        {{-- ── Main content area ── --}}
        <div class="flex-1 flex flex-col" style="margin-left:240px; padding-top:60px; min-height:100vh; background:#F8F9FA;">

            @isset($header)
                <div style="background:#fff;border-bottom:1px solid #F1F5F9;padding:14px 24px;">
                    {{ $header }}
                </div>
            @endisset

            <main class="flex-1">
                {{ $slot }}
            </main>

        </div>
    </div>

@endif

</body>
</html>
