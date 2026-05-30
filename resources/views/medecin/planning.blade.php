<x-app-layout>

    @php
        $selectedDate = request()->filled('day')
            ? \Carbon\Carbon::parse(request('day'))
            : \Carbon\Carbon::today();
        $selectedKey  = $selectedDate->format('Y-m-d');

        $weekDays = collect();
        $start    = \Carbon\Carbon::today()->startOfWeek(\Carbon\Carbon::MONDAY);
        for ($i = 0; $i < 7; $i++) {
            $weekDays->push($start->copy()->addDays($i));
        }

        $rdvsToday   = $rdvsByDate->get($selectedKey, collect())->sortBy('heure');
        $rdvsUrgents = $rdvsToday->filter(fn ($r) => ($r->urgence_score ?? 0) >= 4 && $r->statut === 'planifié')->sortByDesc('urgence_score');
        $rdvsNormaux = $rdvsToday->reject(fn ($r) => ($r->urgence_score ?? 0) >= 4 && $r->statut === 'planifié');

        $nextRdv = $rdvsByDate->flatten()
            ->where('statut', 'planifié')
            ->sortBy('heure')
            ->first();

        $medecinUser   = Auth::user();
        $medecinNom    = optional($medecinUser->medecin)->nom ?? $medecinUser->name;
        $medecinPrenom = optional($medecinUser->medecin)->prenom ?? '';
        $medecinSpec   = optional($medecinUser->medecin)->specialite ?? '';
        $mInit = strtoupper(substr($medecinPrenom, 0, 1) . substr($medecinNom, 0, 1));

        $joursFr = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        // Activity Rings — calcul des arcs SVG
        $rO = 36; $rM = 27; $rI = 18;
        $cO = round(2 * M_PI * $rO, 1);
        $cM = round(2 * M_PI * $rM, 1);
        $cI = round(2 * M_PI * $rI, 1);
        $dP = $statTotal > 0 ? round(($statPlanifie / $statTotal) * $cO, 1) : 0;
        $dT = $statTotal > 0 ? round(($statTermine  / $statTotal) * $cM, 1) : 0;
        $dA = $statTotal > 0 ? round(($statAnnule   / $statTotal) * $cI, 1) : 0;
    @endphp

    {{-- ═══════════════════════════════════════════════════════════════════
         CONTENEUR PRINCIPAL — Flex vertical pour accommoder la bannière
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col bg-[#F8F9FC]" style="height:calc(100vh - 60px);">

        {{-- ╔══════════════════════════════════════════════════════════════
             ║  BANNIÈRE ALERTE URGENCES — visible uniquement si cas urgents
             ╚══════════════════════════════════════════════════════════════ --}}
        @if($urgentsCount > 0)
        <div x-data="{ show: true }" x-show="show"
             x-transition:leave="transition duration-300"
             x-transition:leave-start="opacity-100 -translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="shrink-0 flex items-center gap-4 px-5 py-2.5 shadow-md shadow-red-900/20"
             style="background: linear-gradient(135deg, #DC2626 0%, #B91C1C 50%, #991B1B 100%);">

            {{-- Icône animée --}}
            <div class="relative shrink-0">
                <div class="w-7 h-7 rounded-xl bg-white/15 backdrop-blur-sm flex items-center justify-center">
                    <i class="bi bi-lightning-fill text-white text-sm"></i>
                </div>
                <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-amber-300 animate-ping"></span>
                <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-amber-400"></span>
            </div>

            {{-- Texte principal --}}
            <div class="flex items-center gap-3 flex-1 min-w-0">
                <span class="text-[11px] font-extrabold text-white uppercase tracking-widest shrink-0">
                    @if($critiquesCount > 0)
                        ⚠ {{ $critiquesCount }} cas critique{{ $critiquesCount > 1 ? 's' : '' }} · {{ $urgentsCount }} urgent{{ $urgentsCount > 1 ? 's' : '' }} aujourd'hui
                    @else
                        {{ $urgentsCount }} cas urgent{{ $urgentsCount > 1 ? 's' : '' }} aujourd'hui
                    @endif
                </span>

                {{-- Chips patients urgents --}}
                <div class="flex items-center gap-1.5 flex-wrap overflow-hidden">
                    @foreach($urgentsToday->take(4) as $urg)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 backdrop-blur-sm text-[10px] font-semibold text-white border border-white/20 shrink-0">
                            @if($urg->urgence_score >= 5)
                                <i class="bi bi-lightning-fill text-amber-300" style="font-size:8px;"></i>
                            @else
                                <i class="bi bi-exclamation-circle text-red-200" style="font-size:8px;"></i>
                            @endif
                            {{ $urg->patient->prenom ?? '' }} {{ $urg->patient->nom ?? '' }}
                            <span class="text-white/50">· {{ substr($urg->heure, 0, 5) }}</span>
                        </span>
                    @endforeach
                    @if($urgentsToday->count() > 4)
                        <span class="text-[10px] text-red-200 font-medium shrink-0">+{{ $urgentsToday->count() - 4 }} autres</span>
                    @endif
                </div>
            </div>

            {{-- Action : voir le jour --}}
            <a href="{{ route('medecin.planning', ['day' => \Carbon\Carbon::today()->format('Y-m-d')]) }}"
               class="shrink-0 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[10px] font-bold tracking-wide transition border border-white/20">
                Voir aujourd'hui
            </a>

            {{-- Fermer --}}
            <button @click="show = false"
                    class="shrink-0 w-6 h-6 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white/70 hover:text-white transition">
                <i class="bi bi-x text-sm"></i>
            </button>
        </div>
        @endif

        {{-- Flash success --}}
        @if(session('success'))
            <div class="shrink-0 mx-5 mt-3 flex items-center gap-2 bg-[#D6E7EF] border border-[#B2D4E2] text-[#0891B2] px-4 py-2 rounded-xl text-xs">
                <i class="bi bi-check-circle-fill shrink-0"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- ╔══════════════════════════════════════════════════════════════
             ║  LAYOUT TROIS COLONNES
             ╚══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-1 min-h-0 overflow-hidden">

            {{-- ══════════════════════════════════════════════
                 PANNEAU GAUCHE — Profil · Rings · Alertes · Next
            ══════════════════════════════════════════════ --}}
            <aside class="w-[248px] shrink-0 border-r border-gray-200/60 flex flex-col overflow-y-auto bg-white shadow-[1px_0_0_0_#F1F5F9]">

                {{-- ── Profil médecin ─────────────────────────────────── --}}
                <div class="px-5 pt-6 pb-4 border-b border-gray-100">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="relative shrink-0">
                            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-700 flex items-center justify-center text-xs font-bold text-white shadow-md shadow-indigo-200">
                                {{ $mInit }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-[#0891B2] border-2 border-white rounded-full shadow-sm"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-bold text-gray-900 truncate leading-tight">Dr. {{ $medecinPrenom }} {{ $medecinNom }}</p>
                            <p class="text-[10px] text-indigo-400 font-medium truncate">{{ $medecinSpec }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-gray-50 border border-gray-100">
                        <i class="bi bi-calendar3 text-gray-400 text-[10px]"></i>
                        <p class="text-[9px] font-semibold text-gray-500 uppercase tracking-widest">
                            {{ $selectedDate->translatedFormat('l d F Y') }}
                        </p>
                    </div>
                </div>

                {{-- ── Activity Rings ──────────────────────────────────── --}}
                <div class="px-5 py-5 border-b border-gray-100">
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-4">Activité · {{ $monthLabel }}</p>
                    <div class="flex items-center gap-3">
                        <div class="relative w-[88px] h-[88px] shrink-0">
                            <svg width="88" height="88" viewBox="-2 -2 84 84" class="-rotate-90">
                                <circle cx="40" cy="40" r="{{ $rO }}" fill="none" stroke="#F1F5F9" stroke-width="5.5"/>
                                <circle cx="40" cy="40" r="{{ $rM }}" fill="none" stroke="#F1F5F9" stroke-width="5.5"/>
                                <circle cx="40" cy="40" r="{{ $rI }}" fill="none" stroke="#F1F5F9" stroke-width="5.5"/>
                                @if($dP > 0)
                                    <circle cx="40" cy="40" r="{{ $rO }}" fill="none" stroke="#818CF8" stroke-width="5.5"
                                            stroke-dasharray="{{ $dP }} {{ $cO }}" stroke-linecap="round"/>
                                @endif
                                @if($dT > 0)
                                    <circle cx="40" cy="40" r="{{ $rM }}" fill="none" stroke="#34D399" stroke-width="5.5"
                                            stroke-dasharray="{{ $dT }} {{ $cM }}" stroke-linecap="round"/>
                                @endif
                                @if($dA > 0)
                                    <circle cx="40" cy="40" r="{{ $rI }}" fill="none" stroke="#F87171" stroke-width="5.5"
                                            stroke-dasharray="{{ $dA }} {{ $cI }}" stroke-linecap="round"/>
                                @endif
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                <span class="text-xl font-extrabold text-gray-900 leading-none">{{ $statTotal }}</span>
                                <span class="text-[8px] text-gray-400 mt-0.5 font-medium uppercase tracking-wide">rdv</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.5 flex-1">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 shrink-0"></span>
                                    <p class="text-[10px] text-gray-400">Planifiés</p>
                                </div>
                                <p class="text-sm font-extrabold text-gray-800">{{ $statPlanifie }}</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0891B2] shrink-0"></span>
                                    <p class="text-[10px] text-gray-400">Terminés</p>
                                </div>
                                <p class="text-sm font-extrabold text-gray-800">{{ $statTermine }}</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-400 shrink-0"></span>
                                    <p class="text-[10px] text-gray-400">Annulés</p>
                                </div>
                                <p class="text-sm font-extrabold text-gray-800">{{ $statAnnule }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Widget Alertes Urgences du mois ─────────────────── --}}
                @if($statUrgent > 0)
                <div class="px-5 py-4 border-b border-red-100 bg-gradient-to-br from-red-50 to-rose-50/50">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-4 h-4 rounded bg-red-100 flex items-center justify-center">
                            <i class="bi bi-shield-exclamation text-red-500" style="font-size:9px;"></i>
                        </div>
                        <p class="text-[9px] font-bold text-red-500 uppercase tracking-widest">Alertes urgences</p>
                    </div>
                    <div class="flex gap-2">
                        {{-- Urgents ce mois --}}
                        <div class="flex-1 bg-white rounded-xl px-3 py-2.5 border border-red-100 shadow-sm">
                            <p class="text-xl font-extrabold text-red-600 leading-none">{{ $statUrgent }}</p>
                            <p class="text-[9px] text-red-400 font-semibold mt-0.5">urgents ce mois</p>
                        </div>
                        {{-- Critiques aujourd'hui --}}
                        @if($critiquesCount > 0)
                        <div class="flex-1 bg-white rounded-xl px-3 py-2.5 border border-red-300 shadow-sm relative overflow-hidden">
                            <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-red-600"></span>
                            </span>
                            <p class="text-xl font-extrabold text-red-700 leading-none">{{ $critiquesCount }}</p>
                            <p class="text-[9px] text-red-600 font-bold mt-0.5">critiques auj.</p>
                        </div>
                        @else
                        <div class="flex-1 bg-white rounded-xl px-3 py-2.5 border border-amber-100 shadow-sm">
                            <p class="text-xl font-extrabold text-amber-500 leading-none">{{ $urgentsCount }}</p>
                            <p class="text-[9px] text-amber-400 font-semibold mt-0.5">urgents auj.</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- ── Prochain patient ────────────────────────────────── --}}
                @if($nextRdv)
                    @php
                        $pInitNext   = strtoupper(substr($nextRdv->patient->prenom ?? '?', 0, 1) . substr($nextRdv->patient->nom ?? '', 0, 1));
                        $nextIsUrg   = ($nextRdv->urgence_score ?? 0) >= 4;
                        $nextIsCrit  = ($nextRdv->urgence_score ?? 0) >= 5;
                        $nextScoreColor = match(true) {
                            $nextIsCrit  => 'bg-red-600 text-white',
                            $nextIsUrg   => 'bg-amber-500 text-white',
                            default      => 'bg-gray-100 text-gray-500',
                        };
                    @endphp
                    <div class="px-5 py-4 border-b {{ $nextIsUrg ? 'border-red-100 bg-red-50/30' : 'border-gray-100' }}">
                        <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-3">Prochain patient</p>
                        <div class="flex items-start gap-2.5">
                            <div class="relative shrink-0">
                                <div class="w-8 h-8 rounded-xl {{ $nextIsUrg ? 'bg-red-100 text-red-600' : 'bg-indigo-100 text-indigo-700' }} flex items-center justify-center text-[10px] font-bold mt-0.5">
                                    {{ $pInitNext }}
                                </div>
                                @if($nextIsCrit)
                                    <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-red-500 animate-ping opacity-75"></span>
                                    <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-red-600"></span>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                    <p class="text-[13px] font-bold text-gray-900 leading-tight truncate">
                                        {{ $nextRdv->patient->prenom ?? '' }} {{ $nextRdv->patient->nom ?? '' }}
                                    </p>
                                    @if($nextIsUrg)
                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md {{ $nextScoreColor }} text-[8px] font-extrabold tracking-widest uppercase shrink-0">
                                            <i class="bi bi-lightning-fill" style="font-size:7px;"></i>
                                            {{ $nextIsCrit ? 'CRITIQUE' : 'URGENT' }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-gray-400">{{ $nextRdv->date->format('d/m/Y') }} · {{ substr($nextRdv->heure, 0, 5) }}</p>
                                <p class="text-[10px] text-gray-400 truncate mt-0.5">{{ Str::limit($nextRdv->motif, 28) }}</p>
                            </div>
                        </div>
                        <div class="flex gap-1.5 mt-3">
                            @if($nextRdv->date->lte(\Carbon\Carbon::today()))
                                <form action="{{ route('rendezvous.valider', $nextRdv) }}" method="POST" class="flex-1">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="w-full text-[10px] font-bold text-[#0891B2] bg-[#D6E7EF] border border-[#B2D4E2] hover:bg-[#D6E7EF] py-1.5 rounded-lg transition">
                                        <i class="bi bi-check-lg"></i> Terminer
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('rendezvous.destroy', $nextRdv) }}" method="POST"
                                  class="{{ $nextRdv->date->lte(\Carbon\Carbon::today()) ? 'flex-1' : 'w-full' }}"
                                  onsubmit="return confirm('Annuler ce rendez-vous ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full text-[10px] font-medium text-gray-400 border border-gray-200 hover:bg-red-50 hover:text-red-500 hover:border-red-200 py-1.5 rounded-lg transition">
                                    <i class="bi bi-x-lg"></i> Annuler
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                {{-- ── Lien historique ─────────────────────────────────── --}}
                <div class="mt-auto px-5 py-4">
                    <a href="{{ route('rendezvous.index') }}"
                       class="flex items-center gap-2 text-[11px] text-gray-500 hover:text-indigo-600 transition group">
                        <i class="bi bi-clipboard-pulse text-gray-400 group-hover:text-indigo-500"></i>
                        Historique complet
                        <i class="bi bi-arrow-right ml-auto text-[10px] text-gray-300 group-hover:text-indigo-400"></i>
                    </a>
                </div>
            </aside>

            {{-- ══════════════════════════════════════════════
                 COLONNE CENTRALE — Calendrier mensuel
            ══════════════════════════════════════════════ --}}
            <main class="flex-1 flex flex-col overflow-hidden bg-white border-r border-gray-100">

                {{-- Navigation mois + KPIs urgences --}}
                <div class="px-6 pt-5 pb-3 border-b border-gray-100 shrink-0">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('medecin.planning', ['month' => $prevMonth]) }}"
                               class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 transition">
                                <i class="bi bi-chevron-left text-xs"></i>
                            </a>
                            <span class="text-sm font-extrabold text-gray-900 min-w-[140px] text-center">{{ $monthLabel }}</span>
                            <a href="{{ route('medecin.planning', ['month' => $nextMonth]) }}"
                               class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 transition">
                                <i class="bi bi-chevron-right text-xs"></i>
                            </a>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('medecin.planning') }}"
                               class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-100/80 transition">
                                Aujourd'hui
                            </a>
                            <a href="{{ route('medecin.planning.pdf') }}"
                               target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[11px] font-bold transition border"
                               style="color:#0891B2;background:#D6E7EF;border-color:#B2D4E2;"
                               onmouseover="this.style.background='#B2D4E2'"
                               onmouseout="this.style.background='#D6E7EF'">
                                <i class="bi bi-printer" style="font-size:11px;"></i>
                                Imprimer le planning
                            </a>
                        </div>
                    </div>

                    {{-- Barre KPI mini — stats du mois --}}
                    <div class="flex items-center gap-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 text-[10px] text-indigo-600 font-semibold">
                            <i class="bi bi-calendar-check" style="font-size:9px;"></i>
                            {{ $statPlanifie }} planifiés
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#D6E7EF] text-[10px] text-[#0891B2] font-semibold">
                            <i class="bi bi-check-circle" style="font-size:9px;"></i>
                            {{ $statTermine }} terminés
                        </span>
                        @if($statUrgent > 0)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-[10px] text-amber-600 font-semibold border border-amber-100">
                            <i class="bi bi-lightning-fill" style="font-size:9px;"></i>
                            {{ $statUrgent }} urgents
                        </span>
                        @endif
                        @if($statCritique > 0)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-red-600 text-[10px] text-white font-bold">
                            <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse"></span>
                            {{ $statCritique }} critiques
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Grille calendrier --}}
                <div class="flex-1 flex flex-col px-5 pb-4 pt-3 overflow-hidden min-h-0">

                    {{-- En-têtes jours --}}
                    <div class="grid grid-cols-7 mb-1 shrink-0">
                        @foreach(['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $d)
                            <div class="py-1.5 text-center text-[9px] font-bold text-gray-400 uppercase tracking-widest">{{ $d }}</div>
                        @endforeach
                    </div>

                    {{-- Grille cells --}}
                    <div class="flex-1 flex flex-col gap-px bg-gray-100/80 rounded-xl border border-gray-100 overflow-hidden min-h-0">
                        @foreach($weeks as $week)
                            <div class="flex flex-1 gap-px min-h-0">
                                @foreach($week as $day)
                                    @php
                                        $dateKey      = $day->format('Y-m-d');
                                        $dayRdvs      = $rdvsByDate->get($dateKey, collect())->sortBy('heure');
                                        $dayUrgCount  = $dayRdvs->filter(fn($r) => ($r->urgence_score ?? 0) >= 4 && $r->statut === 'planifié')->count();
                                        $isToday      = $day->isToday();
                                        $isCurMonth   = $day->month === $currentMonth->month;
                                        $isSelected   = $dateKey === $selectedKey;
                                        $cellBg       = $isSelected && !$isToday ? 'bg-indigo-50/60' : 'bg-white';
                                    @endphp
                                    <a href="{{ route('medecin.planning', ['month' => $currentMonth->format('Y-m'), 'day' => $dateKey]) }}"
                                       class="{{ $cellBg }} flex-1 p-1.5 flex flex-col overflow-hidden transition-colors min-w-0
                                              {{ !$isCurMonth ? 'opacity-25' : 'hover:bg-slate-50' }}">

                                        {{-- Numéro du jour + badge urgence --}}
                                        <div class="flex items-center justify-between mb-1 shrink-0">
                                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[11px] font-bold
                                                {{ $isToday    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-200'
                                                : ($isSelected ? 'bg-indigo-100 text-indigo-700'
                                                : 'text-gray-500') }}">
                                                {{ $day->day }}
                                            </span>
                                            @if($dayUrgCount > 0 && $isCurMonth)
                                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[8px] font-extrabold leading-none">
                                                    {{ $dayUrgCount }}
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Strips --}}
                                        <div class="flex flex-col gap-px overflow-hidden">
                                            @foreach($dayRdvs->take(3) as $ev)
                                                @php
                                                    $evIsUrg = ($ev->urgence_score ?? 0) >= 4 && $ev->statut === 'planifié';
                                                    $evClass = $evIsUrg
                                                        ? 'bg-[#FFF0C2] text-[#92450A]'
                                                        : match($ev->statut) {
                                                            'terminé' => 'bg-[#ECFCCB] text-[#3A6C07]',
                                                            'annulé'  => 'bg-[#FFD6F5] text-[#9D174D]',
                                                            default   => 'bg-[#DBEFFE] text-[#1565C0]',
                                                        };
                                                @endphp
                                                <div class="flex items-center gap-1 px-1.5 py-0.5 rounded text-[8px] font-semibold truncate {{ $evClass }}">
                                                    @if($evIsUrg)
                                                        <i class="bi bi-lightning-fill shrink-0" style="font-size:7px;"></i>
                                                    @else
                                                        <span class="w-1 h-1 rounded-full shrink-0
                                                            {{ $ev->statut === 'terminé' ? 'bg-[#3A6C07]' : ($ev->statut === 'annulé' ? 'bg-[#9D174D]' : 'bg-[#1565C0]') }}"></span>
                                                    @endif
                                                    {{ substr($ev->heure, 0, 5) }} {{ Str::limit(($ev->patient->prenom ?? '') . ' ' . ($ev->patient->nom ?? ''), 9) }}
                                                </div>
                                            @endforeach
                                            @if($dayRdvs->count() > 3)
                                                <p class="text-[8px] text-gray-400 px-1 font-medium">+{{ $dayRdvs->count() - 3 }}</p>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    {{-- Légende --}}
                    <div class="flex items-center gap-4 mt-2.5 shrink-0">
                        <span class="flex items-center gap-1.5 text-[10px] font-semibold" style="color:#1565C0;">
                            <span class="w-2 h-2 rounded-full" style="background:#1565C0;"></span>Planifié
                        </span>
                        <span class="flex items-center gap-1.5 text-[10px] font-semibold" style="color:#3A6C07;">
                            <span class="w-2 h-2 rounded-full" style="background:#3A6C07;"></span>Terminé
                        </span>
                        <span class="flex items-center gap-1.5 text-[10px] font-semibold" style="color:#9D174D;">
                            <span class="w-2 h-2 rounded-full" style="background:#9D174D;"></span>Annulé
                        </span>
                        <span class="flex items-center gap-1.5 text-[10px] font-semibold" style="color:#92450A;">
                            <span class="w-2 h-2 rounded-full" style="background:#92450A;"></span>Urgent
                        </span>
                        <span class="ml-auto text-[9px] text-gray-300 italic">
                            Le badge <span class="text-red-500 font-bold not-italic">●</span> = nb de cas urgents du jour
                        </span>
                    </div>
                </div>
            </main>

            {{-- ══════════════════════════════════════════════
                 PANNEAU DROIT — Agenda du jour + Priorités
            ══════════════════════════════════════════════ --}}
            <aside class="w-[360px] shrink-0 flex flex-col overflow-hidden bg-[#F8F9FC]">

                {{-- ── En-tête jour ──────────────────────────────────── --}}
                <div class="px-5 py-4 border-b border-gray-200/60 bg-white shrink-0">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[13px] font-extrabold text-gray-900 capitalize">
                                {{ $selectedDate->translatedFormat('l d F') }}
                            </p>
                            <p class="text-[11px] text-gray-400 mt-0.5 flex items-center gap-1.5">
                                {{ $rdvsToday->count() }} visite{{ $rdvsToday->count() > 1 ? 's' : '' }}
                                @if($rdvsUrgents->count() > 0)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-red-100 text-red-600 text-[9px] font-bold">
                                        <i class="bi bi-lightning-fill" style="font-size:8px;"></i>
                                        {{ $rdvsUrgents->count() }} urgent{{ $rdvsUrgents->count() > 1 ? 's' : '' }}
                                    </span>
                                @endif
                            </p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-indigo-600 text-[12px] font-extrabold text-white shadow-sm shadow-indigo-200">
                            {{ $selectedDate->format('d/m') }}
                        </span>
                    </div>
                </div>

                {{-- ── IA Insights — Predictive Attendance Guard ────────── --}}
                @if($iaInsights)
                    @php
                        $avgScore  = $iaInsights['avg'];
                        $insightColor = match(true) {
                            $avgScore >= 80 => ['text' => 'text-[#0891B2]', 'bg' => 'bg-[#D6E7EF]', 'border' => 'border-[#B2D4E2]', 'dot' => 'bg-[#D6E7EF]0'],
                            $avgScore >= 50 => ['text' => 'text-amber-600',   'bg' => 'bg-amber-50',   'border' => 'border-amber-100',   'dot' => 'bg-amber-500'],
                            default         => ['text' => 'text-red-600',     'bg' => 'bg-red-50',     'border' => 'border-red-100',     'dot' => 'bg-red-500'],
                        };
                        $riskHeure = $iaInsights['riskiestHeure'];
                        $riskScore = $iaInsights['riskiestScore'];
                    @endphp
                    <div class="mx-3 my-3 rounded-2xl border {{ $insightColor['border'] }} {{ $insightColor['bg'] }} overflow-hidden shrink-0"
                         style="box-shadow: 0 2px 12px -2px rgba(99,102,241,0.08);">

                        {{-- En-tête Insights --}}
                        <div class="flex items-center gap-2 px-3.5 pt-3 pb-2">
                            <div class="w-6 h-6 rounded-lg bg-white border {{ $insightColor['border'] }} flex items-center justify-center shadow-sm">
                                <i class="bi bi-stars {{ $insightColor['text'] }}" style="font-size:11px;"></i>
                            </div>
                            <p class="text-[10px] font-extrabold text-gray-700 uppercase tracking-widest flex-1">IA Insights · Attendance Guard</p>
                            <span class="text-[9px] text-gray-400">Aujourd'hui</span>
                        </div>

                        {{-- Contenu insights --}}
                        <div class="px-3.5 pb-3 space-y-1.5">
                            {{-- Prédiction globale --}}
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl font-extrabold {{ $insightColor['text'] }} leading-none">{{ $avgScore }}%</span>
                                <span class="text-[11px] text-gray-500 leading-tight">de taux de présence prédit<br>sur {{ $iaInsights['total'] }} consultation{{ $iaInsights['total'] > 1 ? 's' : '' }}</span>
                            </div>

                            {{-- Barre de confiance --}}
                            <div class="w-full h-1.5 rounded-full bg-white/80 border border-gray-100 overflow-hidden">
                                <div class="h-full rounded-full transition-all {{ $insightColor['dot'] }}"
                                     style="width: {{ $avgScore }}%;"></div>
                            </div>

                            {{-- Créneau le plus à risque --}}
                            @if($riskScore < $avgScore)
                            <div class="flex items-center gap-1.5 pt-0.5">
                                <i class="bi bi-exclamation-triangle-fill text-amber-500" style="font-size:9px;"></i>
                                <p class="text-[10px] text-gray-500 leading-snug">
                                    Le créneau de
                                    <span class="font-bold text-gray-700">{{ $riskHeure }}</span>
                                    est le plus à risque
                                    <span class="text-gray-400">({{ $riskScore }}%)</span>
                                </p>
                            </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ── Sélecteur semaine ──────────────────────────────── --}}
                <div class="px-3 py-2 border-b border-gray-200/60 bg-white shrink-0">
                    <div class="flex gap-1">
                        @foreach($weekDays as $wd)
                            @php
                                $wdKey      = $wd->format('Y-m-d');
                                $isActive   = $wdKey === $selectedKey;
                                $wdLabel    = $joursFr[$wd->dayOfWeek === 0 ? 6 : $wd->dayOfWeek - 1];
                                $wdCount    = $rdvsByDate->get($wdKey, collect())->count();
                                $wdUrgCount = $rdvsByDate->get($wdKey, collect())
                                    ->filter(fn($r) => ($r->urgence_score ?? 0) >= 4 && $r->statut === 'planifié')
                                    ->count();
                            @endphp
                            <a href="{{ route('medecin.planning', ['month' => $currentMonth->format('Y-m'), 'day' => $wdKey]) }}"
                               class="flex-1 flex flex-col items-center py-2 rounded-xl transition-all relative
                                      {{ $isActive ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-200' : 'text-gray-500 hover:bg-gray-50' }}">
                                <span class="text-[7px] font-bold uppercase tracking-wide">{{ $wdLabel }}</span>
                                <span class="text-xs font-extrabold mt-0.5 leading-none">{{ $wd->day }}</span>
                                @if($wdUrgCount > 0)
                                    <span class="mt-1 w-1.5 h-1.5 rounded-full bg-red-500 {{ $isActive ? 'bg-red-300' : 'bg-red-500' }}"></span>
                                @elseif($wdCount > 0)
                                    <span class="mt-1 w-1 h-1 rounded-full {{ $isActive ? 'bg-white/60' : 'bg-indigo-300' }}"></span>
                                @else
                                    <span class="mt-1 w-1 h-1 opacity-0"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- ── Contenu scrollable ─────────────────────────────── --}}
                <div class="flex-1 overflow-y-auto">

                    @if($rdvsToday->isEmpty())
                        {{-- État vide --}}
                        <div class="flex flex-col items-center justify-center h-full text-center px-6 py-16">
                            <div class="w-14 h-14 rounded-2xl bg-white border border-gray-100 flex items-center justify-center mb-4 shadow-sm">
                                <i class="bi bi-calendar2 text-gray-200 text-2xl"></i>
                            </div>
                            <p class="text-sm font-bold text-gray-300">Journée libre</p>
                            <p class="text-[11px] text-gray-200 mt-1">Aucun rendez-vous ce jour</p>
                        </div>

                    @else

                        {{-- ════ SECTION PRIORITÉS (Urgences >= 4) ════ --}}
                        @if($rdvsUrgents->count() > 0)
                        <div class="px-3 pt-4 pb-2">
                            {{-- En-tête section urgences --}}
                            <div class="flex items-center gap-2 mb-2.5 px-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-2 w-2 rounded-full bg-red-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-red-600"></span>
                                    </span>
                                    <p class="text-[10px] font-extrabold text-red-600 uppercase tracking-widest">
                                        Priorités critiques · {{ $rdvsUrgents->count() }} cas
                                    </p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                @foreach($rdvsUrgents as $rdv)
                                    @php
                                        $pInit      = strtoupper(substr($rdv->patient->prenom ?? '?', 0, 1) . substr($rdv->patient->nom ?? '', 0, 1));
                                        $scoreRdv   = $rdv->urgence_score ?? 0;
                                        $isCrit     = $scoreRdv >= 5;
                                    @endphp
                                    {{-- Carte urgente — style elevated rouge --}}
                                    <div class="bg-white rounded-2xl overflow-hidden shadow-md shadow-red-100/60
                                                border {{ $isCrit ? 'border-red-400' : 'border-red-200' }}
                                                {{ $isCrit ? 'ring-2 ring-red-100' : '' }}">

                                        {{-- Bande supérieure rouge --}}
                                        <div class="px-4 py-2 flex items-center gap-2 {{ $isCrit ? 'bg-red-600' : 'bg-red-500' }}">
                                            <i class="bi bi-lightning-fill text-white" style="font-size:10px;"></i>
                                            <span class="text-[9px] font-extrabold text-white uppercase tracking-widest flex-1">
                                                {{ $isCrit ? 'Urgence vitale — Score 5/5' : 'Urgence haute — Score 4/5' }}
                                            </span>
                                            <span class="text-[9px] text-red-200 font-medium">{{ $rdv->categorie_ia ?? '' }}</span>
                                        </div>

                                        <div class="flex items-stretch">
                                            {{-- Bloc heure --}}
                                            <div class="w-[64px] shrink-0 flex flex-col items-center justify-center py-3.5 border-r border-red-100 bg-red-50/50">
                                                <span class="text-xl font-extrabold text-red-700 leading-none">{{ $rdv->date->format('d') }}</span>
                                                <span class="text-[8px] font-bold text-red-400 uppercase tracking-widest mt-0.5">{{ strtoupper($rdv->date->translatedFormat('D')) }}</span>
                                                <span class="mt-2 text-[10px] font-extrabold text-red-600">{{ substr($rdv->heure, 0, 5) }}</span>
                                            </div>

                                            {{-- Infos patient --}}
                                            <div class="flex-1 px-3.5 py-3 min-w-0">
                                                @php
                                                        $presUrgScore = $rdv->presence_probability ?? 0;
                                                        $presUrgGlowColor = match(true) {
                                                            $presUrgScore >= 80 => ['cls' => 'text-[#0891B2] bg-[#D6E7EF] border-[#B2D4E2]', 'glow' => 'rgba(16,185,129,0.35)'],
                                                            $presUrgScore >= 50 => ['cls' => 'text-amber-600 bg-amber-50 border-amber-200',     'glow' => 'rgba(245,158,11,0.35)'],
                                                            default             => ['cls' => 'text-red-600 bg-red-100 border-red-200',           'glow' => 'rgba(239,68,68,0.35)'],
                                                        };
                                                    @endphp
                                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        <div class="w-7 h-7 rounded-lg bg-red-100 text-red-700 flex items-center justify-center text-[10px] font-extrabold shrink-0">
                                                            {{ $pInit }}
                                                        </div>
                                                        <p class="text-[13px] font-extrabold text-gray-900 truncate">
                                                            {{ $rdv->patient->prenom ?? '' }} {{ $rdv->patient->nom ?? '' }}
                                                        </p>
                                                    </div>
                                                    @if($presUrgScore > 0)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[9px] font-bold shrink-0 {{ $presUrgGlowColor['cls'] }}"
                                                              style="box-shadow: 0 0 8px 1px {{ $presUrgGlowColor['glow'] }};">
                                                            <i class="bi bi-radar" style="font-size:9px;"></i>
                                                            {{ $presUrgScore }}%
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($rdv->motif)
                                                    <div class="flex items-start gap-1.5 text-[11px] text-gray-500 mb-2">
                                                        <i class="bi bi-chat-left-text text-gray-300 text-[10px] mt-0.5 shrink-0"></i>
                                                        <span class="line-clamp-2 leading-snug">{{ Str::limit($rdv->motif, 55) }}</span>
                                                    </div>
                                                @endif
                                                @if($rdv->date->lte(\Carbon\Carbon::today()))
                                                    <form action="{{ route('rendezvous.valider', $rdv) }}" method="POST">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="w-full text-[10px] font-bold text-white bg-[#0891B2] hover:bg-[#0E7490] py-1.5 rounded-lg transition">
                                                            <i class="bi bi-check-lg"></i> Marquer terminé
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Séparateur section --}}
                            @if($rdvsNormaux->count() > 0)
                            <div class="flex items-center gap-2 mt-4 mb-1 px-1">
                                <div class="flex-1 h-px bg-gray-100"></div>
                                <p class="text-[9px] font-bold text-gray-300 uppercase tracking-widest">Autres consultations</p>
                                <div class="flex-1 h-px bg-gray-100"></div>
                            </div>
                            @endif
                        </div>
                        @endif

                        {{-- ════ SECTION CONSULTATIONS NORMALES ════ --}}
                        @if($rdvsNormaux->count() > 0)
                        <div class="px-3 {{ $rdvsUrgents->count() === 0 ? 'pt-4' : 'pt-1' }} pb-4 space-y-2">
                            @foreach($rdvsNormaux as $rdv)
                                @php
                                    $pInit2     = strtoupper(substr($rdv->patient->prenom ?? '?', 0, 1) . substr($rdv->patient->nom ?? '', 0, 1));
                                    $scoreRdv   = $rdv->urgence_score ?? 0;
                                    $pill = match($rdv->statut) {
                                        'terminé' => 'bg-[#ECFCCB] text-[#3A6C07]',
                                        'annulé'  => 'bg-[#FFD6F5] text-[#9D174D]',
                                        default   => 'bg-[#DBEFFE] text-[#1565C0]',
                                    };
                                    $cardOpacity = $rdv->statut === 'annulé' ? 'opacity-55' : '';
                                    $scoreBadge  = match(true) {
                                        $scoreRdv >= 3 => 'bg-amber-100 text-amber-600',
                                        $scoreRdv >= 2 => 'bg-blue-50 text-blue-500',
                                        $scoreRdv >= 1 => 'bg-gray-100 text-gray-400',
                                        default        => 'bg-gray-50 text-gray-300',
                                    };
                                    $presScore = $rdv->presence_probability ?? 0;
                                    $presGlow  = match(true) {
                                        $presScore >= 80 => ['cls' => 'text-[#0891B2] bg-[#D6E7EF] border-[#B2D4E2]', 'glow' => 'rgba(16,185,129,0.30)'],
                                        $presScore >= 50 => ['cls' => 'text-amber-600 bg-amber-50 border-amber-200',     'glow' => 'rgba(245,158,11,0.30)'],
                                        $presScore > 0   => ['cls' => 'text-red-600 bg-red-50 border-red-200',           'glow' => 'rgba(239,68,68,0.30)'],
                                        default          => null,
                                    };
                                @endphp

                                {{-- Carte consultation standard --}}
                                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow overflow-hidden {{ $cardOpacity }}">
                                    <div class="flex items-stretch">

                                        {{-- Bloc date --}}
                                        <div class="w-[64px] shrink-0 flex flex-col items-center justify-center py-4 border-r border-gray-100 bg-gray-50/50">
                                            <span class="text-xl font-extrabold text-gray-800 leading-none">{{ $rdv->date->format('d') }}</span>
                                            <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">{{ strtoupper($rdv->date->translatedFormat('D')) }}</span>
                                            <span class="mt-2 text-[10px] font-bold text-gray-500">{{ substr($rdv->heure, 0, 5) }}</span>
                                        </div>

                                        {{-- Infos --}}
                                        <div class="flex-1 px-3.5 py-3 min-w-0">
                                            {{-- Ligne 1 : Nom + statut --}}
                                            <div class="flex items-center gap-2 mb-1.5">
                                                <p class="text-[13px] font-bold text-gray-800 truncate flex-1 leading-tight">
                                                    {{ $rdv->patient->prenom ?? '' }} {{ $rdv->patient->nom ?? '' }}
                                                </p>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-bold shrink-0 {{ $pill }}">
                                                    {{ ucfirst($rdv->statut) }}
                                                </span>
                                            </div>

                                            {{-- Score triage IA + date + badge présence --}}
                                            <div class="flex items-center gap-2 mb-1">
                                                <div class="flex items-center gap-1 text-[11px] text-gray-400 min-w-0">
                                                    <i class="bi bi-calendar3 text-gray-300" style="font-size:10px;"></i>
                                                    <span class="truncate">{{ $rdv->date->format('d/m/Y') }} · {{ substr($rdv->heure, 0, 5) }}</span>
                                                </div>
                                                <div class="flex items-center gap-1 ml-auto shrink-0">
                                                    @if($scoreRdv > 0)
                                                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[8px] font-bold {{ $scoreBadge }}">
                                                        <i class="bi bi-cpu" style="font-size:7px;"></i> {{ $scoreRdv }}/5
                                                    </span>
                                                    @endif
                                                    @if($presGlow)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[9px] font-bold {{ $presGlow['cls'] }}"
                                                          style="box-shadow: 0 0 7px 1px {{ $presGlow['glow'] }};">
                                                        <i class="bi bi-radar" style="font-size:9px;"></i>
                                                        {{ $presScore }}%
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- Motif --}}
                                            @if($rdv->motif)
                                                <div class="flex items-center gap-1.5 text-[10px] text-gray-400 mb-2">
                                                    <i class="bi bi-chat-left-text text-gray-300" style="font-size:9px;"></i>
                                                    <span class="truncate">{{ Str::limit($rdv->motif, 34) }}</span>
                                                </div>
                                            @endif

                                            {{-- Actions --}}
                                            @if($rdv->statut === 'planifié')
                                                <div class="flex gap-1.5 pt-2 border-t border-gray-50">
                                                    @if($rdv->date->lte(\Carbon\Carbon::today()))
                                                        <form action="{{ route('rendezvous.valider', $rdv) }}" method="POST" class="flex-1">
                                                            @csrf @method('PATCH')
                                                            <button type="submit" class="w-full text-[10px] font-semibold text-[#0891B2] bg-[#D6E7EF] hover:bg-[#D6E7EF] py-1.5 rounded-lg transition">
                                                                <i class="bi bi-check-lg"></i> Terminer
                                                            </button>
                                                        </form>
                                                    @endif
                                                    <form action="{{ route('rendezvous.destroy', $rdv) }}" method="POST"
                                                          class="{{ $rdv->date->lte(\Carbon\Carbon::today()) ? 'flex-1' : 'w-full' }}"
                                                          onsubmit="return confirm('Annuler ce rendez-vous ?')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="w-full text-[10px] font-medium text-gray-400 bg-gray-50 hover:bg-red-50 hover:text-red-500 py-1.5 rounded-lg transition">
                                                            <i class="bi bi-x-lg"></i> Annuler
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif

                    @endif
                </div>{{-- fin scrollable --}}
            </aside>

        </div>{{-- fin flex 3 colonnes --}}
    </div>{{-- fin conteneur principal --}}

</x-app-layout>
