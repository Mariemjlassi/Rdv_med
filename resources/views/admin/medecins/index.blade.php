<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-base font-bold text-gray-900">Médecins</h1>
                <p class="text-xs text-gray-400 mt-0.5">{{ $medecins->total() }} enregistré{{ $medecins->total() > 1 ? 's' : '' }}</p>
            </div>
            <a href="{{ route('admin.medecins.create') }}"
               style="display:inline-flex;align-items:center;gap:6px;background:#0891B2;color:#fff;padding:8px 16px;border-radius:9px;font-size:13px;font-weight:600;text-decoration:none;letter-spacing:-.1px;">
                <i class="bi bi-plus-lg" style="font-size:12px;"></i>
                Nouveau médecin
            </a>
        </div>
    </x-slot>

    <div class="p-6 space-y-4">

        @if(session('success'))
            <div style="display:flex;align-items:center;gap:8px;background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:11px 14px;border-radius:10px;font-size:13px;">
                <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            </div>
        @endif

        {{-- ── Toolbar ── --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">

            {{-- Recherche AJAX live --}}
            <div style="position:relative;flex:1;max-width:320px;">
                <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:11px;pointer-events:none;"></i>
                <input type="text" id="search-input" value="{{ $search }}"
                       placeholder="Nom, spécialité… "
                       style="width:100%;padding:8px 36px 8px 32px;background:#fff;border:1px solid #e5e7eb;border-radius:9px;font-size:13px;color:#111827;outline:none;transition:border-color .15s;"
                       onfocus="this.style.borderColor='#0891B2'" onblur="this.style.borderColor='#e5e7eb'">
                <button id="search-clear" onclick="clearSearch()"
                        style="position:absolute;right:9px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;font-size:11px;padding:2px;display:{{ $search ? 'flex' : 'none' }};align-items:center;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <span id="search-count" style="font-size:12px;color:#9ca3af;font-weight:500;">{{ $medecins->total() }} médecin{{ $medecins->total() > 1 ? 's' : '' }}</span>
        </div>

        <script>
        (function() {
            var timer;
            var baseUrl = '{{ route('admin.medecins.index') }}';
            var input   = document.getElementById('search-input');
            var counter = document.getElementById('search-count');
            var clearBtn = document.getElementById('search-clear');

            function doSearch(q) {
                var url = baseUrl + (q ? '?q=' + encodeURIComponent(q) : '');
                // Met à jour l'URL sans reload
                window.history.replaceState(null, '', url);
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function(r) { return r.text(); })
                    .then(function(html) {
                        var parser = new DOMParser();
                        var doc    = parser.parseFromString(html, 'text/html');
                        var newList = doc.getElementById('medecins-list');
                        var newCount = doc.getElementById('search-count');
                        if (newList) document.getElementById('medecins-list').innerHTML = newList.innerHTML;
                        if (newCount && counter) counter.textContent = newCount.textContent;
                        clearBtn.style.display = q ? 'flex' : 'none';
                    });
            }

            input.addEventListener('input', function() {
                clearTimeout(timer);
                timer = setTimeout(function() { doSearch(input.value.trim()); }, 350);
            });

            window.clearSearch = function() {
                input.value = '';
                input.focus();
                doSearch('');
            };
        })();
        </script>

        {{-- ── Liste ── --}}
        <div id="medecins-list">
        @if($medecins->isEmpty())
            <div style="background:#fff;border:1px solid #f0f0f0;border-radius:14px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:80px 20px;text-align:center;">
                <i class="bi bi-people" style="font-size:28px;color:#e5e7eb;margin-bottom:12px;"></i>
                <p style="font-size:14px;font-weight:600;color:#6b7280;">Aucun médecin trouvé</p>
                @if($search)
                    <p style="font-size:12px;color:#9ca3af;margin-top:4px;">pour "{{ $search }}"</p>
                @endif
            </div>

        @else
            <div style="background:#fff;border:1px solid #f0f0f0;border-radius:14px;overflow:hidden;">

                {{-- Header colonnes --}}
                <div style="display:grid;grid-template-columns:1fr 160px 100px 80px 80px;padding:10px 20px;border-bottom:1px solid #f5f5f5;">
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.07em;">Médecin</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.07em;">Spécialité</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.07em;">Téléphone</span>
                    <span style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.07em;">RDV</span>
                    <span></span>
                </div>

                @php
                    $specColors = [
                        'Cardiologie'    => ['#EFF6FF','#1D4ED8'],
                        'Neurologie'     => ['#F5F3FF','#6D28D9'],
                        'Pédiatrie'      => ['#FFF7ED','#C2410C'],
                        'Dermatologie'   => ['#FDF4FF','#7E22CE'],
                        'Gynécologie'    => ['#FFF1F2','#BE123C'],
                        'Orthopédie'     => ['#F0FDF4','#15803D'],
                        'Psychiatrie'    => ['#EDE8F5','#5E4A85'],
                        'Pneumologie'    => ['#E0F5F2','#2E6E6A'],
                        'Rhumatologie'   => ['#FEF3C7','#92400E'],
                        'Gastroentérologie' => ['#E8EDF6','#3D5A80'],
                    ];
                    $defaultSpec = ['#F3F4F6','#374151'];
                @endphp

                @foreach($medecins as $medecin)
                    @php
                        $init = strtoupper(substr($medecin->prenom, 0, 1) . substr($medecin->nom, 0, 1));
                        $rdvCount = $medecin->rendezVous()->count();
                        $specKey = $medecin->specialite ?? '';
                        [$specBg, $specText] = $specColors[$specKey] ?? $defaultSpec;

                        // Avatar couleur neutre déterministe (gris teinté)
                        $avatarShades = [
                            ['#F1F5F9','#475569'],
                            ['#F5F3FF','#5B21B6'],
                            ['#FFF7ED','#9A3412'],
                            ['#ECFDF5','#065F46'],
                            ['#FFF1F2','#9F1239'],
                            ['#EFF6FF','#1E40AF'],
                        ];
                        $av = $avatarShades[abs(crc32($init)) % count($avatarShades)];
                    @endphp

                    <div style="display:grid;grid-template-columns:1fr 160px 100px 80px 80px;align-items:center;padding:13px 20px;border-bottom:1px solid #fafafa;transition:background .1s;"
                         class="hover:bg-gray-50/60 group">

                        {{-- Médecin --}}
                        <div style="display:flex;align-items:center;gap:11px;min-width:0;">
                            <div style="width:34px;height:34px;border-radius:9px;background:{{ $av[0] }};color:{{ $av[1] }};display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;letter-spacing:-.2px;">
                                {{ $init }}
                            </div>
                            <div style="min-width:0;">
                                <p style="font-size:13px;font-weight:600;color:#111827;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Dr. {{ $medecin->prenom }} {{ $medecin->nom }}</p>
                                @if($medecin->user)
                                    <p style="font-size:11px;color:#9ca3af;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">{{ $medecin->user->email }}</p>
                                @endif
                            </div>
                        </div>

                        {{-- Spécialité --}}
                        <div>
                            <span style="display:inline-flex;align-items:center;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:600;background:{{ $specBg }};color:{{ $specText }};white-space:nowrap;">
                                {{ $medecin->specialite }}
                            </span>
                        </div>

                        {{-- Téléphone --}}
                        <p style="font-size:12px;color:#6b7280;">{{ $medecin->telephone ?? '—' }}</p>

                        {{-- RDV --}}
                        <div style="display:flex;align-items:center;gap:5px;">
                            <span style="font-size:14px;font-weight:700;color:#111827;">{{ $rdvCount }}</span>
                            @if($rdvCount > 0)
                                <span style="font-size:9px;color:#9ca3af;font-weight:500;">rdv</span>
                            @endif
                        </div>

                        {{-- Actions toujours visibles --}}
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:5px;">
                            <a href="{{ route('admin.medecins.edit', $medecin) }}"
                               style="display:inline-flex;align-items:center;gap:4px;padding:5px 11px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;color:#374151;font-size:11px;font-weight:600;text-decoration:none;white-space:nowrap;transition:all .1s;"
                               class="hover:bg-blue-50 hover:border-blue-200 hover:text-blue-600">
                                <i class="bi bi-pencil" style="font-size:10px;"></i> Modifier
                            </a>
                            <form method="POST" action="{{ route('admin.medecins.destroy', $medecin) }}"
                                  onsubmit="return confirm('Supprimer Dr. {{ $medecin->prenom }} {{ $medecin->nom }} ?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;cursor:pointer;transition:all .1s;"
                                        class="hover:bg-red-50 hover:border-red-100 hover:text-red-500">
                                    <i class="bi bi-trash" style="font-size:10px;"></i>
                                </button>
                            </form>
                        </div>

                    </div>
                @endforeach

            </div>

            {{-- Pagination --}}
            @if($medecins->hasPages())
                <div style="background:#fff;border:1px solid #f0f0f0;border-radius:12px;padding:10px 18px;">
                    {{ $medecins->appends(request()->query())->links() }}
                </div>
            @endif

        @endif
        </div>{{-- fin #medecins-list --}}

    </div>
</x-app-layout>
