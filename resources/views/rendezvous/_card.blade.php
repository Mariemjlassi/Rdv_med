@php
    $badge = match($rdv->statut) {
        'terminé' => 'background:#F0FDF4;color:#16A34A;',
        'annulé'  => 'background:#FEF2F2;color:#EF4444;',
        default   => 'background:#EEF2FF;color:#4F46E5;',
    };
    $leftBorder = match($rdv->statut) {
        'terminé' => '#34D399',
        'annulé'  => '#F87171',
        default   => '#818CF8',
    };
    $isHistory = in_array($rdv->statut, ['terminé', 'annulé']);
@endphp

<div style="background:#fff;border:1px solid #f0f0f0;border-left:3px solid {{ $leftBorder }};border-radius:12px;display:flex;align-items:center;gap:0;overflow:hidden;transition:box-shadow .12s;{{ $isHistory ? 'opacity:.85;' : '' }}"
     class="hover:shadow-sm group">

    {{-- Bloc date --}}
    <div style="padding:14px 16px;text-align:center;min-width:68px;border-right:1px solid #f5f5f5;flex-shrink:0;">
        <p style="font-size:18px;font-weight:900;color:{{ $isHistory ? '#9ca3af' : '#111827' }};line-height:1;">{{ $rdv->date->format('d') }}</p>
        <p style="font-size:9px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.05em;margin-top:2px;">{{ $rdv->date->translatedFormat('M') }}</p>
        <p style="font-size:11px;font-weight:700;color:{{ $isHistory ? '#9ca3af' : '#374151' }};margin-top:4px;">{{ substr($rdv->heure, 0, 5) }}</p>
    </div>

    {{-- Info médecin --}}
    <div style="display:flex;align-items:center;gap:10px;padding:12px 16px;flex:1;min-width:0;">
        <div style="width:34px;height:34px;border-radius:9px;background:{{ $mp['bg'] }};color:{{ $mp['text'] }};display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;">
            {{ $mI }}
        </div>
        <div style="min-width:0;">
            <p style="font-size:13px;font-weight:600;color:{{ $isHistory ? '#6b7280' : '#111827' }};line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                Dr. {{ $rdv->medecin->prenom ?? '—' }} {{ $rdv->medecin->nom ?? '' }}
            </p>
            <p style="font-size:11px;color:#9ca3af;">{{ $rdv->medecin->specialite ?? '' }}</p>
        </div>
    </div>

    {{-- Patient (si pas patient) --}}
    @if(!Auth::user()->isPatient())
        <div style="padding:12px 16px;min-width:140px;border-left:1px solid #f5f5f5;flex-shrink:0;">
            <p style="font-size:12px;font-weight:600;color:#374151;">{{ $rdv->patient->prenom ?? '—' }} {{ $rdv->patient->nom ?? '' }}</p>
            <p style="font-size:10px;color:#9ca3af;">Patient</p>
        </div>
    @endif

    {{-- Motif --}}
    <div style="padding:12px 16px;flex:1;min-width:0;border-left:1px solid #f5f5f5;">
        <p style="font-size:11px;color:#9ca3af;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">
            <i class="bi bi-chat-left-text" style="margin-right:4px;font-size:9px;"></i>{{ $rdv->motif }}
        </p>
    </div>

    {{-- Statut --}}
    <div style="padding:12px 16px;flex-shrink:0;">
        <span style="display:inline-flex;align-items:center;padding:4px 10px;border-radius:6px;font-size:10px;font-weight:700;letter-spacing:.02em;{{ $badge }}">
            {{ ucfirst($rdv->statut) }}
        </span>
    </div>

    {{-- Actions --}}
    <div style="padding:12px 14px;flex-shrink:0;display:flex;gap:4px;opacity:0;transition:opacity .1s;" class="group-hover:opacity-100">
        @if($rdv->statut === 'planifié')

            @if(!Auth::user()->isMedecin())
                <a href="{{ route('rendezvous.edit', $rdv->id) }}"
                   style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;text-decoration:none;transition:all .1s;"
                   class="hover:bg-[#D6E7EF] hover:border-[#B2D4E2] hover:text-[#0891B2]" title="Modifier">
                    <i class="bi bi-pencil" style="font-size:11px;"></i>
                </a>
            @endif

            @if(Auth::user()->isMedecin())
                <form action="{{ route('rendezvous.valider', $rdv->id) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit"
                            style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;cursor:pointer;transition:all .1s;"
                            class="hover:bg-[#D6E7EF] hover:border-[#B2D4E2] hover:text-[#0891B2]" title="Terminer">
                        <i class="bi bi-check-lg" style="font-size:11px;"></i>
                    </button>
                </form>
            @endif

            <form action="{{ route('rendezvous.destroy', $rdv->id) }}" method="POST"
                  onsubmit="return confirm('Annuler ce rendez-vous ?')">
                @csrf @method('DELETE')
                <button type="submit"
                        style="width:28px;height:28px;border-radius:7px;background:#f9fafb;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;cursor:pointer;transition:all .1s;"
                        class="hover:bg-red-50 hover:border-red-100 hover:text-red-500" title="Annuler">
                    <i class="bi bi-x-lg" style="font-size:11px;"></i>
                </button>
            </form>

        @endif
    </div>

</div>
