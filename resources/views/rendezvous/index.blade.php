<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-base font-bold text-gray-900">
                    @if(Auth::user()->isMedecin()) Mes Rendez-vous
                    @elseif(Auth::user()->isAdmin()) Tous les Rendez-vous
                    @else Mes Rendez-vous
                    @endif
                </h1>
                <p class="text-xs text-gray-400 mt-0.5">{{ $rendezVous->count() }} au total</p>
            </div>
            @if(Auth::user()->isPatient())
                <a href="{{ route('rendezvous.create') }}"
                   style="display:inline-flex;align-items:center;gap:7px;background:#0891B2;color:#fff;padding:8px 16px;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;box-shadow:0 1px 4px rgba(8,145,178,.25);">
                    <i class="bi bi-plus-lg"></i> Nouveau RDV
                </a>
            @endif
        </div>
    </x-slot>

    <div class="p-6">

        @if(session('success'))
            <div style="display:flex;align-items:center;gap:10px;background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:12px 16px;border-radius:12px;font-size:13px;margin-bottom:20px;">
                <i class="bi bi-check-circle-fill" style="flex-shrink:0;"></i>
                {{ session('success') }}
            </div>
        @endif

        @php
            $filterStatut = request('statut', 'all');
            $filtered = match($filterStatut) {
                'planifié' => $rendezVous->where('statut', 'planifié'),
                'terminé'  => $rendezVous->where('statut', 'terminé'),
                'annulé'   => $rendezVous->where('statut', 'annulé'),
                default    => $rendezVous,
            };
            $filtered = $filtered->sortByDesc('date')->sortByDesc('heure');

            $counts = $rendezVous->groupBy('statut');
        @endphp

        {{-- ── Toolbar ── --}}
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;gap:12px;">

            {{-- Filter tabs --}}
            <div style="display:flex;gap:4px;background:#f3f4f6;border-radius:10px;padding:3px;">
                @foreach([
                    'all'      => ['label' => 'Tous',      'count' => $rendezVous->count()],
                    'planifié' => ['label' => 'À venir',   'count' => $counts->get('planifié', collect())->count()],
                    'terminé'  => ['label' => 'Terminés',  'count' => $counts->get('terminé',  collect())->count()],
                    'annulé'   => ['label' => 'Annulés',   'count' => $counts->get('annulé',   collect())->count()],
                ] as $val => $meta)
                    @php $isTab = $filterStatut === $val; @endphp
                    <a href="{{ route('rendezvous.index', $val !== 'all' ? ['statut' => $val] : []) }}"
                       style="display:inline-flex;align-items:center;gap:6px;padding:5px 13px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all .12s;
                              background:{{ $isTab ? '#fff' : 'transparent' }};
                              color:{{ $isTab ? '#111827' : '#9ca3af' }};
                              box-shadow:{{ $isTab ? '0 1px 3px rgba(0,0,0,.08)' : 'none' }};">
                        {{ $meta['label'] }}
                        <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:5px;
                               background:{{ $isTab ? '#f3f4f6' : 'transparent' }};
                               color:{{ $isTab ? '#6b7280' : '#c4c4c4' }};">{{ $meta['count'] }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Médecin/Patient info pill --}}
            @if(Auth::user()->isMedecin() || Auth::user()->isAdmin())
                <span style="font-size:11px;color:#9ca3af;font-weight:500;">
                    <i class="bi bi-funnel" style="margin-right:3px;"></i>
                    {{ $filtered->count() }} résultat{{ $filtered->count() > 1 ? 's' : '' }}
                </span>
            @endif
        </div>

        {{-- ── Liste ── --}}
        @if($filtered->isEmpty())
            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:80px 20px;text-align:center;background:#fff;border-radius:16px;border:1px solid #f0f0f0;">
                <div style="width:52px;height:52px;border-radius:14px;background:#f9fafb;border:1px solid #f0f0f0;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                    <i class="bi bi-calendar-x" style="font-size:22px;color:#d1d5db;"></i>
                </div>
                <p style="font-size:14px;font-weight:700;color:#6b7280;">Aucun rendez-vous</p>
                @if(Auth::user()->isPatient())
                    <a href="{{ route('rendezvous.create') }}"
                       style="margin-top:14px;display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:#0891B2;color:#fff;border-radius:10px;font-size:12px;font-weight:600;text-decoration:none;">
                        <i class="bi bi-plus-lg"></i> Prendre un RDV
                    </a>
                @endif
            </div>

        @else
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach($filtered as $rdv)
                    @php
                        $isPatientView = Auth::user()->isPatient();
                        $isMedecinView = Auth::user()->isMedecin();

                        // Badge statut
                        $badgeBg = match($rdv->statut) {
                            'terminé' => '#E6F9F1', 'annulé' => '#FEE2E2', default => '#EEF2FF',
                        };
                        $badgeColor = match($rdv->statut) {
                            'terminé' => '#059669', 'annulé' => '#DC2626', default => '#4F46E5',
                        };
                        $badgeLabel = match($rdv->statut) {
                            'terminé' => 'Terminé', 'annulé' => 'Annulé', default => 'À venir',
                        };

                        // Bordure gauche
                        $borderColor = match($rdv->statut) {
                            'terminé' => '#34D399', 'annulé' => '#F87171', default => '#818CF8',
                        };

                        // Titre principal : médecin pour patient, patient pour médecin/admin
                        if ($isPatientView) {
                            $title    = 'Dr. ' . ($rdv->medecin->prenom ?? '') . ' ' . ($rdv->medecin->nom ?? '—');
                            $subtitle = $rdv->medecin->specialite ?? '';
                        } else {
                            $title    = ($rdv->patient->prenom ?? '—') . ' ' . ($rdv->patient->nom ?? '');
                            $subtitle = 'Patient';
                        }

                        // Avatar initiales
                        $init = $isPatientView
                            ? strtoupper(substr($rdv->medecin->prenom ?? '?', 0, 1) . substr($rdv->medecin->nom ?? '', 0, 1))
                            : strtoupper(substr($rdv->patient->prenom ?? '?', 0, 1) . substr($rdv->patient->nom ?? '', 0, 1));

                        $pPalettes = [
                            ['bg'=>'#E8EDF6','text'=>'#3D5A80'],
                            ['bg'=>'#E6F0E8','text'=>'#3A6647'],
                            ['bg'=>'#EDE8F5','text'=>'#5E4A85'],
                            ['bg'=>'#E5F0EF','text'=>'#2E6E6A'],
                            ['bg'=>'#F5EAE8','text'=>'#7A3D35'],
                            ['bg'=>'#FDF2F9','text'=>'#D33394'],
                        ];
                        $pp = $pPalettes[abs(crc32($init)) % count($pPalettes)];

                        $monthsMap = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
                        $monthAbbr = $monthsMap[$rdv->date->month - 1];
                        $dayNames  = ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam'];
                        $dayAbbr   = $dayNames[$rdv->date->dayOfWeek];
                    @endphp

                    <div style="background:#fff;border-radius:14px;border:1px solid #f0f0f0;border-left:3px solid {{ $borderColor }};display:flex;align-items:center;padding:16px 18px;gap:18px;transition:box-shadow .12s;{{ $rdv->statut === 'annulé' ? 'opacity:.75;' : '' }}"
                         class="hover:shadow-sm group">

                        {{-- Bloc date --}}
                        <div style="display:flex;flex-direction:column;align-items:center;min-width:44px;flex-shrink:0;">
                            <span style="font-size:9px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;line-height:1;">{{ $dayAbbr }}</span>
                            <span style="font-size:26px;font-weight:900;color:#111827;line-height:1.1;letter-spacing:-.5px;">{{ $rdv->date->format('d') }}</span>
                            <span style="font-size:9px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;line-height:1;">{{ $monthAbbr }}</span>
                        </div>

                        {{-- Séparateur --}}
                        <div style="width:1px;height:48px;background:#f0f0f0;flex-shrink:0;"></div>

                        {{-- Avatar --}}
                        <div style="width:40px;height:40px;border-radius:11px;background:{{ $pp['bg'] }};color:{{ $pp['text'] }};display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;flex-shrink:0;">
                            {{ $init }}
                        </div>

                        {{-- Infos principales --}}
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap;">
                                {{-- Badge statut --}}
                                <span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:700;background:{{ $badgeBg }};color:{{ $badgeColor }};">
                                    {{ $badgeLabel }}
                                </span>
                                {{-- Titre --}}
                                <p style="font-size:14px;font-weight:700;color:#111827;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;min-width:0;">{{ $title }}</p>
                            </div>
                            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#9ca3af;">
                                    <i class="bi bi-calendar3" style="font-size:10px;"></i>
                                    {{ $rdv->date->translatedFormat('d M Y') }} à {{ substr($rdv->heure,0,5) }}
                                </span>
                                @if($rdv->motif)
                                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#9ca3af;">
                                        <i class="bi bi-chat-left-text" style="font-size:10px;"></i>
                                        {{ Str::limit($rdv->motif, 40) }}
                                    </span>
                                @endif
                                @if(!$isPatientView && $subtitle)
                                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#9ca3af;">
                                        <i class="bi bi-person" style="font-size:10px;"></i>
                                        {{ $subtitle }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Actions --}}
                        @if($rdv->statut === 'planifié')
                            <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">

                                @if(!$isMedecinView)
                                    <a href="{{ route('rendezvous.edit', $rdv->id) }}"
                                       style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;background:#f9fafb;border:1px solid #e5e7eb;color:#6b7280;font-size:11px;font-weight:600;text-decoration:none;transition:all .1s;"
                                       class="hover:bg-[#D6E7EF] hover:border-[#B2D4E2] hover:text-[#0891B2]">
                                        <i class="bi bi-pencil" style="font-size:10px;"></i> Modifier
                                    </a>
                                @endif

                                @if($isMedecinView)
                                    <form action="{{ route('rendezvous.valider', $rdv->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;background:#E6F9F1;border:1px solid #bbf7d0;color:#059669;font-size:11px;font-weight:600;cursor:pointer;transition:all .1s;">
                                            <i class="bi bi-check-lg" style="font-size:10px;"></i> Terminer
                                        </button>
                                    </form>
                                @endif

                                <form action="{{ route('rendezvous.destroy', $rdv->id) }}" method="POST"
                                      onsubmit="return confirm('Annuler ce rendez-vous ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;background:#fff;border:1px solid #e5e7eb;color:#9ca3af;cursor:pointer;transition:all .1s;"
                                            class="hover:bg-red-50 hover:border-red-200 hover:text-red-500">
                                        <i class="bi bi-x-lg" style="font-size:10px;"></i>
                                    </button>
                                </form>
                            </div>
                        @endif

                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>
