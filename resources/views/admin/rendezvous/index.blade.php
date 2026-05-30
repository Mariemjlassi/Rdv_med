<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-base font-bold text-gray-900">Rendez-vous</h1>
                <p class="text-xs text-gray-400 mt-0.5">
                    @if($rdvs->total() > 0)
                        {{ $rdvs->total() }} résultat{{ $rdvs->total() > 1 ? 's' : '' }}
                    @else
                        Aucun résultat
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div class="p-6 space-y-4">

        @if(session('success'))
            <div class="flex items-center gap-2.5 bg-[#D6E7EF] border border-[#B2D4E2] text-[#0891B2] px-4 py-3 rounded-xl text-sm">
                <i class="bi bi-check-circle-fill shrink-0"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Filter Toolbar ── --}}
        @php
            $qBase = array_filter(request()->only(['medecin_id','date_from','date_to']));
        @endphp
        <div class="bg-white border border-gray-100 rounded-2xl px-4 py-3 flex flex-wrap items-center gap-3">

            {{-- Statut chips (liens) --}}
            <div class="flex items-center gap-1.5">
                @foreach(['' => 'Tous', 'planifié' => 'Planifiés', 'terminé' => 'Terminés', 'annulé' => 'Annulés'] as $val => $label)
                    @php
                        $active = request('statut', '') === $val;
                        $base = $active ? '' : 'background:#fff;color:#6b7280;';
                        $activeStyle = match($val) {
                            'planifié' => 'background:#D6E7EF;color:#0891B2;border-color:#c7d2fe;',
                            'terminé'  => 'background:#F0FDF4;color:#16A34A;border-color:#bbf7d0;',
                            'annulé'   => 'background:#FEF2F2;color:#EF4444;border-color:#fecaca;',
                            default    => 'background:#f3f4f6;color:#111827;border-color:#d1d5db;',
                        };
                        $params = $val !== '' ? array_merge($qBase, ['statut' => $val]) : $qBase;
                        $url = route('admin.rendezvous.index', $params);
                    @endphp
                    <a href="{{ $url }}"
                       style="padding:5px 12px;border-radius:8px;font-size:11px;font-weight:600;border:1px solid #e5e7eb;text-decoration:none;transition:all .12s;{{ $active ? $activeStyle : $base }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div style="width:1px;height:20px;background:#f0f0f0;flex-shrink:0;"></div>

            {{-- Médecin + Dates --}}
            <form method="GET" action="{{ route('admin.rendezvous.index') }}" class="flex items-center gap-2 flex-wrap">
                @if(request('statut'))<input type="hidden" name="statut" value="{{ request('statut') }}">@endif

                <select name="medecin_id" onchange="this.form.submit()"
                        style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:9px;padding:6px 12px;font-size:12px;color:#374151;outline:none;cursor:pointer;min-width:160px;">
                    <option value="">Tous les médecins</option>
                    @foreach($medecins as $m)
                        <option value="{{ $m->id }}" {{ request('medecin_id') == $m->id ? 'selected' : '' }}>
                            Dr. {{ $m->prenom }} {{ $m->nom }}
                        </option>
                    @endforeach
                </select>

                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:9px;padding:6px 10px;font-size:12px;color:#374151;outline:none;">
                <span style="font-size:11px;color:#9ca3af;">→</span>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                       style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:9px;padding:6px 10px;font-size:12px;color:#374151;outline:none;">
                <button type="submit"
                        style="padding:6px 14px;border-radius:9px;background:#0891B2;color:#fff;font-size:11px;font-weight:600;border:none;cursor:pointer;">
                    OK
                </button>
            </form>

            @if(request()->anyFilled(['statut','medecin_id','date_from','date_to']))
                <a href="{{ route('admin.rendezvous.index') }}"
                   style="margin-left:auto;font-size:11px;font-weight:600;color:#9ca3af;text-decoration:none;display:flex;align-items:center;gap:4px;"
                   class="hover:text-gray-600 transition">
                    <i class="bi bi-x-circle"></i> Réinitialiser
                </a>
            @endif

        </div>

        {{-- ── Content ── --}}
        @if($rdvs->isEmpty())
            <div class="bg-white border border-gray-100 rounded-2xl flex flex-col items-center justify-center py-20 text-center">
                <div style="width:52px;height:52px;border-radius:14px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
                    <i class="bi bi-calendar-x" style="font-size:22px;color:#d1d5db;"></i>
                </div>
                <p class="text-sm font-semibold text-gray-500">Aucun rendez-vous trouvé</p>
                <p class="text-xs text-gray-400 mt-1">Essayez d'ajuster vos filtres</p>
            </div>

        @else
            @php
                $grouped = $rdvs->getCollection()->groupBy(fn($r) => $r->date->format('Y-m-d'));
                $today = \Carbon\Carbon::today()->format('Y-m-d');
                $tomorrow = \Carbon\Carbon::tomorrow()->format('Y-m-d');
            @endphp

            <div class="space-y-5">
                @foreach($grouped as $dateKey => $dayRdvs)
                    @php
                        $dateObj = \Carbon\Carbon::parse($dateKey);
                        $dayLabel = match($dateKey) {
                            $today    => 'Aujourd\'hui',
                            $tomorrow => 'Demain',
                            default   => $dateObj->translatedFormat('l d F Y'),
                        };
                        $isToday = $dateKey === $today;
                    @endphp

                    <div>
                        {{-- Date header --}}
                        <div class="flex items-center gap-3 mb-2.5">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="width:32px;height:32px;border-radius:9px;
                                            background:{{ $isToday ? '#0891B2' : '#F1F5F9' }};
                                            color:{{ $isToday ? '#fff' : '#64748B' }};
                                            display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;">
                                    <span style="font-size:11px;font-weight:800;line-height:1;">{{ $dateObj->format('d') }}</span>
                                    <span style="font-size:8px;font-weight:600;line-height:1;text-transform:uppercase;opacity:.75;">{{ $dateObj->translatedFormat('M') }}</span>
                                </div>
                                <div>
                                    <p style="font-size:12px;font-weight:700;color:{{ $isToday ? '#0891B2' : '#374151' }};">{{ $dayLabel }}</p>
                                    <p style="font-size:10px;color:#9ca3af;font-weight:500;">{{ $dayRdvs->count() }} rendez-vous</p>
                                </div>
                            </div>
                            <div style="flex:1;height:1px;background:#f0f0f0;margin-left:4px;"></div>
                        </div>

                        {{-- Cards --}}
                        <div class="space-y-1.5 pl-10">
                            @foreach($dayRdvs as $rdv)
                                @php
                                    $pi = strtoupper(substr($rdv->patient->prenom ?? '?', 0, 1) . substr($rdv->patient->nom ?? '', 0, 1));
                                    $borderColor = match($rdv->statut) {
                                        'terminé' => '#34D399',
                                        'annulé'  => '#F87171',
                                        default   => '#818CF8',
                                    };
                                    $badge = match($rdv->statut) {
                                        'terminé' => 'bg-[#F0FDF4] text-[#16A34A]',
                                        'annulé'  => 'bg-[#FEF2F2] text-[#EF4444]',
                                        default   => 'bg-[#D6E7EF] text-[#0891B2]',
                                    };
                                    $hues = ['#F1F5F9','#FEF3C7','#FCE7F3','#D6E7EF','#F3E8FF','#ECFDF5'];
                                    $texts = ['#475569','#92400E','#9D174D','#0891B2','#6B21A8','#065F46'];
                                    $idx = abs(crc32($pi)) % count($hues);
                                @endphp

                                <div class="bg-white border border-gray-100 rounded-xl flex items-center gap-0 overflow-hidden hover:shadow-sm transition-shadow group"
                                     style="border-left:3px solid {{ $borderColor }};">

                                    {{-- Heure --}}
                                    <div style="padding:0 16px;min-width:72px;text-align:center;border-right:1px solid #f3f4f6;">
                                        <p style="font-size:14px;font-weight:800;color:#1f2937;line-height:1.2;">{{ substr($rdv->heure, 0, 5) }}</p>
                                    </div>

                                    {{-- Avatar + Patient --}}
                                    <div class="flex items-center gap-2.5 px-4 py-3" style="min-width:200px;">
                                        <div style="width:30px;height:30px;border-radius:50%;background:{{ $hues[$idx] }};color:{{ $texts[$idx] }};display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;">
                                            {{ $pi }}
                                        </div>
                                        <div class="min-w-0">
                                            <p style="font-size:13px;font-weight:600;color:#111827;line-height:1.3;">{{ $rdv->patient->prenom ?? '—' }} {{ $rdv->patient->nom ?? '' }}</p>
                                            <p style="font-size:11px;color:#9ca3af;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px;">{{ Str::limit($rdv->motif, 30) }}</p>
                                        </div>
                                    </div>

                                    {{-- Séparateur --}}
                                    <div style="width:1px;height:36px;background:#f3f4f6;flex-shrink:0;"></div>

                                    {{-- Médecin --}}
                                    <div class="px-4 py-3 flex-1 min-w-0">
                                        <p style="font-size:12px;font-weight:600;color:#374151;">Dr. {{ $rdv->medecin->prenom ?? '' }} {{ $rdv->medecin->nom ?? '—' }}</p>
                                        <p style="font-size:10px;color:#9ca3af;">{{ $rdv->medecin->specialite ?? '' }}</p>
                                    </div>

                                    {{-- Badge statut --}}
                                    <div class="px-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide {{ $badge }}">
                                            {{ ucfirst($rdv->statut) }}
                                        </span>
                                    </div>

                                    {{-- Action --}}
                                    <div class="px-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <a href="{{ route('rendezvous.edit', $rdv) }}"
                                           style="width:28px;height:28px;border-radius:8px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;text-decoration:none;transition:all .1s;"
                                           class="hover:bg-[#D6E7EF] hover:border-[#B2D4E2] hover:text-[#0891B2]" title="Modifier">
                                            <i class="bi bi-pencil" style="font-size:11px;"></i>
                                        </a>
                                    </div>

                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            @if($rdvs->hasPages())
                <div class="bg-white border border-gray-100 rounded-2xl px-5 py-3">
                    {{ $rdvs->appends(request()->query())->links() }}
                </div>
            @endif

        @endif

    </div>
</x-app-layout>
