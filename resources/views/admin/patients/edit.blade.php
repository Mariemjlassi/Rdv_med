<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.patients.index') }}"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <i class="bi bi-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-base font-bold text-gray-900">Modifier — {{ $patient->prenom }} {{ $patient->nom }}</h1>
                <p class="text-xs text-gray-400 mt-0.5">Informations du compte patient</p>
            </div>
        </div>
    </x-slot>

    <div class="p-6 flex justify-center">
        <div class="max-w-xl w-full space-y-4">

            <div class="bg-white rounded-xl border border-gray-200/70 p-7">
                <form method="POST" action="{{ route('admin.patients.update', $patient) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Identité --}}
                    <div>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                            <i class="bi bi-person-vcard" style="color:#0891B2;"></i> Identité
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Prénom <span class="text-red-400">*</span></label>
                                <input type="text" name="prenom" value="{{ old('prenom', $patient->prenom) }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('prenom') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('prenom') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Nom <span class="text-red-400">*</span></label>
                                <input type="text" name="nom" value="{{ old('nom', $patient->nom) }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('nom') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('nom') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Email --}}
                    <div>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                            <i class="bi bi-envelope" style="color:#0891B2;"></i> Compte
                        </p>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Email <span class="text-red-400">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $patient->user->email ?? '') }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('email') ? 'border-red-300 bg-red-50' : '' }}">
                            @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Coordonnées --}}
                    <div>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                            <i class="bi bi-telephone" style="color:#0891B2;"></i> Coordonnées
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Téléphone</label>
                                <input type="text" name="telephone" value="{{ old('telephone', $patient->telephone) }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('telephone') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('telephone') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Date de naissance</label>
                                <input type="date" name="date_naissance"
                                       value="{{ old('date_naissance', $patient->date_naissance ? \Carbon\Carbon::parse($patient->date_naissance)->format('Y-m-d') : '') }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('date_naissance') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('date_naissance') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Adresse</label>
                            <input type="text" name="adresse" value="{{ old('adresse', $patient->adresse) }}"
                                   placeholder="Rue, ville…"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('adresse') ? 'border-red-300 bg-red-50' : '' }}">
                            @error('adresse') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-3 pt-2 border-t border-gray-100">
                        <button type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-2 bg-[#0891B2] hover:bg-[#0E7490] active:scale-95 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm shadow-[#D6E7EF] transition-all">
                            <i class="bi bi-check-lg"></i>
                            Enregistrer les modifications
                        </button>
                        <a href="{{ route('admin.patients.index') }}"
                           class="px-5 py-2.5 rounded-xl text-sm font-medium text-gray-500 hover:bg-gray-100 transition">
                            Annuler
                        </a>
                    </div>

                </form>
            </div>

            {{-- Historique RDV --}}
            @php $rdvs = $patient->rendezVous()->with('medecin')->orderBy('date','desc')->limit(5)->get(); @endphp
            @if($rdvs->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200/70 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-50">
                        <p class="text-xs font-bold text-gray-700">Derniers rendez-vous</p>
                    </div>
                    <div class="divide-y divide-gray-50">
                        @foreach($rdvs as $rdv)
                            @php
                                $badge = match($rdv->statut) {
                                    'terminé' => 'background:#F0FDF4;color:#16A34A;',
                                    'annulé'  => 'background:#FEF2F2;color:#EF4444;',
                                    default   => 'background:#EEF2FF;color:#4F46E5;',
                                };
                            @endphp
                            <div style="display:flex;align-items:center;gap:12px;padding:10px 20px;">
                                <div style="min-width:72px;">
                                    <p style="font-size:12px;font-weight:700;color:#374151;">{{ $rdv->date->format('d/m/Y') }}</p>
                                    <p style="font-size:10px;color:#9ca3af;">{{ substr($rdv->heure,0,5) }}</p>
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <p style="font-size:12px;font-weight:600;color:#374151;">Dr. {{ $rdv->medecin->prenom ?? '' }} {{ $rdv->medecin->nom ?? '—' }}</p>
                                    <p style="font-size:11px;color:#9ca3af;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ Str::limit($rdv->motif, 40) }}</p>
                                </div>
                                <span style="padding:3px 9px;border-radius:6px;font-size:10px;font-weight:600;{{ $badge }}">
                                    {{ ucfirst($rdv->statut) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
