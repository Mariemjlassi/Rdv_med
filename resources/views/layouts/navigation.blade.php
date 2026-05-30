<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
* { box-sizing: border-box; }
.sb-wrap { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; -webkit-font-smoothing: antialiased; }

/* ── Section label ── */
.sb-section {
    padding: 16px 16px 5px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: #94A3B8;
    user-select: none;
}

/* ── Nav item ── */
.sb-link {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 7px 12px;
    font-size: 13px;
    font-weight: 500;
    color: #64748B;
    text-decoration: none;
    transition: background 0.1s, color 0.1s;
    margin: 1px 8px;
    border-radius: 8px;
    position: relative;
    line-height: 1.45;
}
.sb-link:hover {
    background: transparent;
    color: #0F172A;
    text-decoration: none;
}
.sb-link.sb-active {
    background: #D6E7EF;
    color: #0891B2;
    font-weight: 600;
}

/* ── Sub items (collapsible) ── */
.sb-sub-link {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px 5px 40px;
    font-size: 12.5px;
    font-weight: 450;
    color: #475569;
    text-decoration: none;
    transition: color 0.1s;
    margin: 1px 8px;
    border-radius: 7px;
}
.sb-sub-link:hover { color: #0F172A; background: none !important; text-decoration: none; }
.sb-sub-link.sb-active { color: #0891B2; font-weight: 600; background: none; }

/* ── Icon box ── */
.sb-icon {
    width: 28px; height: 28px;
    border-radius: 7px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    background: transparent;
    transition: color .1s;
}
.sb-icon i { font-size: 13px; color: #94A3B8; transition: color .1s; }
.sb-link:hover .sb-icon i { color: #475569; }
.sb-link.sb-active .sb-icon { background: transparent; }
.sb-link.sb-active .sb-icon i { color: #0891B2; }

/* ── Badge ── */
.sb-badge {
    margin-left: auto;
    font-size: 10px; font-weight: 600;
    color: #94A3B8;
    background: #F1F5F9;
    border-radius: 5px;
    padding: 1px 7px;
    flex-shrink: 0;
}
.sb-link.sb-active .sb-badge { background: #B2D4E2; color: #0891B2; }

/* ── Divider ── */
.sb-divider { height: 1px; background: #F1F5F9; margin: 6px 14px; }

/* ── Logout item ── */
.sb-logout {
    display: flex; align-items: center; gap: 9px;
    padding: 7px 12px; margin: 1px 8px; border-radius: 8px;
    font-size: 13px; font-weight: 500; color: #EF4444;
    cursor: pointer; border: none; background: none; width: calc(100% - 16px);
    text-align: left; transition: background .1s;
}
.sb-logout:hover { background: #FEF2F2; }
.sb-logout .sb-icon { background: #FEF2F2; }
.sb-logout .sb-icon i { color: #F87171; }
.sb-logout:hover .sb-icon { background: #FECACA; }

/* ── User footer ── */
.sb-footer {
    padding: 10px 12px; border-top: 1px solid #F1F5F9;
    display: flex; align-items: center; gap: 9px;
}
.sb-avatar {
    width: 30px; height: 30px; border-radius: 50%;
    background: #0891B2;
    color: #fff; font-size: 11px; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.sb-uname { font-size: 12px; font-weight: 600; color: #1E293B; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sb-urole { font-size: 10px; color: #94A3B8; line-height: 1.2; }
</style>

<aside class="sb-wrap fixed left-0 top-0 h-screen z-40 flex flex-col"
       style="width:240px; background:#fff; border-right:1px solid #E2E8F0;">

    {{-- ── Logo ── --}}
    <a href="
        @if(Auth::user()->isAdmin())        {{ route('admin.dashboard') }}
        @elseif(Auth::user()->isMedecin())  {{ route('medecin.planning') }}
        @else                               {{ route('rendezvous.index') }}
        @endif
    " style="display:flex;align-items:center;gap:10px;padding:18px 16px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;">
        <div style="width:32px;height:32px;background:#0891B2;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 2px 10px rgba(8,145,178,.25);">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="6" y="0" width="4" height="16" rx="1.5" fill="white"/>
                    <rect x="0" y="6" width="16" height="4" rx="1.5" fill="white"/>
                </svg>
        </div>
        <span style="font-size:15px;font-weight:800;color:#0F172A;letter-spacing:-.5px;">VitalHealth</span>
    </a>

    {{-- ── Navigation ── --}}
    <nav style="flex:1; overflow-y:auto; padding:8px 0 12px;">

        @if(Auth::user()->isAdmin())

            <div class="sb-section">Applications</div>

            <a href="{{ route('admin.dashboard') }}"
               class="sb-link {{ request()->routeIs('admin.dashboard') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-grid-1x2-fill"></i></span>
                Dashboard
            </a>

            {{-- Médecins collapsible --}}
            <div x-data="{ open: {{ request()->routeIs('admin.medecins.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="sb-link {{ request()->routeIs('admin.medecins.*') ? 'sb-active' : '' }}"
                        style="width:calc(100% - 16px);border:none;cursor:pointer;text-align:left;">
                    <span class="sb-icon"><i class="bi bi-person-badge"></i></span>
                    Médecins
                    @php $nbMedecins = \App\Models\Medecin::count(); @endphp
                    @if($nbMedecins)
                        <span class="sb-badge">{{ $nbMedecins }}</span>
                    @endif
                    <i class="bi bi-chevron-down" style="font-size:9px;color:#CBD5E1;margin-left:auto;transition:transform .2s;" :style="open ? 'transform:rotate(180deg)' : ''"></i>
                </button>
                <div x-show="open" x-cloak x-transition>
                    <a href="{{ route('admin.medecins.create') }}"
                       class="sb-sub-link {{ request()->routeIs('admin.medecins.create') ? 'sb-active' : '' }}">
                        <i class="bi bi-plus-circle" style="font-size:11px;color:#CBD5E1;flex-shrink:0;"></i>
                        Ajouter un médecin
                    </a>
                    <a href="{{ route('admin.medecins.index') }}"
                       class="sb-sub-link {{ request()->routeIs('admin.medecins.index') ? 'sb-active' : '' }}">
                        <i class="bi bi-list-ul" style="font-size:11px;color:#CBD5E1;flex-shrink:0;"></i>
                        Liste des médecins
                    </a>
                </div>
            </div>

            <a href="{{ route('admin.patients.index') }}"
               class="sb-link {{ request()->routeIs('admin.patients.*') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-people-fill"></i></span>
                Patients
                @php $nbPatients = \App\Models\Patient::count(); @endphp
                @if($nbPatients)
                    <span class="sb-badge">{{ $nbPatients }}</span>
                @endif
            </a>

            <a href="{{ route('admin.rendezvous.index') }}"
               class="sb-link {{ request()->routeIs('admin.rendezvous.*') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-calendar3"></i></span>
                Rendez-vous
            </a>

        @elseif(Auth::user()->isMedecin())

            <div class="sb-section">Applications</div>

            <a href="{{ route('medecin.planning') }}"
               class="sb-link {{ request()->routeIs('medecin.planning') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-calendar-week-fill"></i></span>
                Mon Planning
            </a>

            <a href="{{ route('rendezvous.index') }}"
               class="sb-link {{ request()->routeIs('rendezvous.index') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-clipboard-check-fill"></i></span>
                Mes RDV
            </a>

        @else

            <div class="sb-section">Applications</div>

            <a href="{{ route('rendezvous.index') }}"
               class="sb-link {{ request()->routeIs('rendezvous.index') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-clipboard-check-fill"></i></span>
                Mes Rendez-vous
            </a>

            <a href="{{ route('rendezvous.create') }}"
               class="sb-link {{ request()->routeIs('rendezvous.create') ? 'sb-active' : '' }}">
                <span class="sb-icon"><i class="bi bi-plus-circle-fill"></i></span>
                Nouveau RDV
            </a>

        @endif

        <div class="sb-divider" style="margin-top:12px;"></div>
        <div class="sb-section">Autres</div>

        <a href="{{ route('profile.edit') }}"
           class="sb-link {{ request()->routeIs('profile.*') ? 'sb-active' : '' }}">
            <span class="sb-icon"><i class="bi bi-person-fill"></i></span>
            Mon Profil
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sb-logout">
                <span class="sb-icon"><i class="bi bi-box-arrow-right"></i></span>
                Se déconnecter
            </button>
        </form>

    </nav>

    {{-- ── Footer user ── --}}
    <div class="sb-footer">
        @php
            $nameParts = explode(' ', Auth::user()->name);
            $initials  = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
            $roleLabel = match(Auth::user()->role) {
                'admin'   => 'Administrateur',
                'medecin' => 'Médecin',
                default   => 'Patient',
            };
        @endphp
        <div class="sb-avatar">{{ $initials }}</div>
        <div style="flex:1;min-width:0;">
            <div class="sb-uname">{{ Auth::user()->name }}</div>
            <div class="sb-urole">{{ $roleLabel }}</div>
        </div>
        <div style="width:8px;height:8px;border-radius:50%;background:#10B981;flex-shrink:0;" title="En ligne"></div>
    </div>

</aside>
