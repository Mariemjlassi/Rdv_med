<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-base font-bold text-gray-900">Patients</h1>
                <p class="text-xs text-gray-400 mt-0.5">{{ $patients->total() }} inscrit{{ $patients->total() > 1 ? 's' : '' }}</p>
            </div>
        </div>
    </x-slot>

    <div class="p-6 space-y-5">

        @if(session('success'))
            <div class="flex items-center gap-2.5 bg-[#D6E7EF] border border-[#B2D4E2] text-[#0891B2] px-4 py-3 rounded-xl text-sm">
                <i class="bi bi-check-circle-fill shrink-0"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Barre de recherche ── --}}
        <form method="GET" action="{{ route('admin.patients.index') }}"
              id="search-form"
              style="display:flex;gap:8px;align-items:center;">
            <div style="position:relative;flex:1;max-width:340px;">
                <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:12px;"></i>
                <input type="text" name="q" id="search-input" value="{{ $search }}"
                       placeholder="Rechercher par nom ou email…"
                       autocomplete="off"
                       style="width:100%;padding:8px 12px 8px 32px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;font-size:13px;color:#374151;outline:none;"
                       onfocus="this.style.borderColor='#0891B2'" onblur="this.style.borderColor='#e5e7eb'">
            </div>
            @if($search)
                <a href="{{ route('admin.patients.index') }}"
                   style="display:flex;align-items:center;gap:5px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:10px;font-size:11px;font-weight:600;color:#9ca3af;text-decoration:none;background:#fff;"
                   class="hover:text-gray-600 transition">
                    <i class="bi bi-x"></i> Effacer
                </a>
            @endif
        </form>

        {{-- ── Liste ── --}}
        @if($patients->isEmpty())
            <div style="background:#fff;border:1px solid #f0f0f0;border-radius:16px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:80px 20px;text-align:center;">
                <div style="width:52px;height:52px;border-radius:14px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
                    <i class="bi bi-people" style="font-size:22px;color:#d1d5db;"></i>
                </div>
                <p style="font-size:14px;font-weight:600;color:#6b7280;">Aucun patient trouvé</p>
                @if($search)
                    <p style="font-size:12px;color:#9ca3af;margin-top:4px;">pour "{{ $search }}"</p>
                @endif
            </div>

        @else
            @php
                $palettes = [
                    ['bg'=>'#E8EDF6','text'=>'#3D5A80'],
                    ['bg'=>'#E6F0E8','text'=>'#3A6647'],
                    ['bg'=>'#EDE8F5','text'=>'#5E4A85'],
                    ['bg'=>'#E5F0EF','text'=>'#2E6E6A'],
                    ['bg'=>'#F5EAE8','text'=>'#7A3D35'],
                    ['bg'=>'#FDF2F9','text'=>'#D33394'],
                ];
            @endphp

            <div style="background:#fff;border:1px solid #f0f0f0;border-radius:16px;overflow:hidden;">

                {{-- Header --}}
                <div style="display:grid;grid-template-columns:1fr 180px 140px 100px 80px;padding:10px 20px;background:#fafafa;border-bottom:1px solid #f0f0f0;">
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;">Patient</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;">Contact</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;">Naissance</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;">RDV</span>
                    <span></span>
                </div>

                {{-- Rows --}}
                <div>
                    @foreach($patients as $patient)
                        @php
                            $init = strtoupper(substr($patient->prenom, 0, 1) . substr($patient->nom, 0, 1));
                            $p = $palettes[abs(crc32($init)) % count($palettes)];
                            $rdvCount = $patient->rendezVous()->count();
                            $rdvPlanifies = $patient->rendezVous()->where('statut','planifié')->count();
                        @endphp
                        <div style="display:grid;grid-template-columns:1fr 180px 140px 100px 80px;align-items:center;padding:12px 20px;border-bottom:1px solid #f9f9f9;transition:background .1s;"
                             class="hover:bg-gray-50/50 group">

                            {{-- Identité --}}
                            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                <div style="width:36px;height:36px;border-radius:10px;background:{{ $p['bg'] }};color:{{ $p['text'] }};display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;">
                                    {{ $init }}
                                </div>
                                <div style="min-width:0;">
                                    <p style="font-size:13px;font-weight:600;color:#111827;line-height:1.3;margin:0;">{{ $patient->prenom }} {{ $patient->nom }}</p>
                                    @if($patient->user)
                                        <p style="font-size:11px;color:#9ca3af;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">{{ $patient->user->email }}</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Téléphone --}}
                            <div>
                                @if($patient->telephone)
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <i class="bi bi-telephone" style="font-size:10px;color:#9ca3af;"></i>
                                        <span style="font-size:12px;color:#6b7280;">{{ $patient->telephone }}</span>
                                    </div>
                                @else
                                    <span style="font-size:11px;color:#d1d5db;">—</span>
                                @endif
                                @if($patient->adresse)
                                    <p style="font-size:10px;color:#9ca3af;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px;">{{ $patient->adresse }}</p>
                                @endif
                            </div>

                            {{-- Date naissance --}}
                            <div>
                                @if($patient->date_naissance)
                                    <p style="font-size:12px;color:#374151;font-weight:500;">{{ \Carbon\Carbon::parse($patient->date_naissance)->format('d/m/Y') }}</p>
                                    <p style="font-size:10px;color:#9ca3af;">{{ \Carbon\Carbon::parse($patient->date_naissance)->age }} ans</p>
                                @else
                                    <span style="font-size:11px;color:#d1d5db;">—</span>
                                @endif
                            </div>

                            {{-- RDV count --}}
                            <div style="display:flex;flex-direction:column;gap:2px;">
                                <span style="font-size:13px;font-weight:700;color:#111827;">{{ $rdvCount }}</span>
                                @if($rdvPlanifies > 0)
                                    <span style="display:inline-flex;align-items:center;padding:1px 7px;border-radius:5px;background:#D6E7EF;color:#0891B2;font-size:10px;font-weight:600;width:fit-content;">
                                        {{ $rdvPlanifies }} à venir
                                    </span>
                                @endif
                            </div>

                            {{-- Actions --}}
                            <div style="display:flex;align-items:center;justify-content:flex-end;gap:4px;opacity:0;transition:opacity .1s;" class="group-hover:opacity-100">
                                <a href="{{ route('admin.patients.edit', $patient) }}"
                                   style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;text-decoration:none;transition:all .1s;"
                                   class="hover:bg-[#D6E7EF] hover:border-[#B2D4E2] hover:text-[#0891B2]" title="Modifier">
                                    <i class="bi bi-pencil" style="font-size:11px;"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.patients.destroy', $patient) }}"
                                      onsubmit="return confirm('Supprimer {{ $patient->prenom }} {{ $patient->nom }} et toutes ses données ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;cursor:pointer;transition:all .1s;"
                                            class="hover:bg-red-50 hover:border-red-100 hover:text-red-500" title="Supprimer">
                                        <i class="bi bi-trash" style="font-size:11px;"></i>
                                    </button>
                                </form>
                            </div>

                        </div>
                    @endforeach
                </div>

            </div>

            {{-- Pagination --}}
            @if($patients->hasPages())
                <div style="background:#fff;border:1px solid #f0f0f0;border-radius:14px;padding:12px 20px;">
                    {{ $patients->appends(request()->query())->links() }}
                </div>
            @endif

        @endif

    </div>

    <script>
        (function () {
            var input   = document.getElementById('search-input');
            var form    = document.getElementById('search-form');
            var timer   = null;
            var baseUrl = '{{ route('admin.patients.index') }}';

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    var q = input.value.trim();
                    window.location.href = q
                        ? baseUrl + '?q=' + encodeURIComponent(q)
                        : baseUrl;
                }, 350);
            });

            // Désactiver la soumission manuelle du formulaire (Enter soumet quand même)
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(timer);
                var q = input.value.trim();
                window.location.href = q
                    ? baseUrl + '?q=' + encodeURIComponent(q)
                    : baseUrl;
            });
        })();
    </script>
</x-app-layout>
