<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('rendezvous.index') }}"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <i class="bi bi-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-base font-bold text-gray-900">Modifier le Rendez-vous</h1>
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ $rendezVous->date->format('d/m/Y') }} à {{ substr($rendezVous->heure, 0, 5) }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="p-6 flex justify-center">
        <div class="max-w-xl w-full">

            @error('creneau')
                <div class="mb-4 flex items-center gap-2.5 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm">
                    <i class="bi bi-exclamation-circle-fill shrink-0"></i>
                    {{ $message }}
                </div>
            @enderror

            <div class="bg-white rounded-xl border border-gray-200/70 p-7">
                <form action="{{ route('rendezvous.update', $rendezVous->id) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                            Médecin <span class="text-red-400">*</span>
                        </label>
                        <select id="medecin_id" name="medecin_id"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none
                                {{ $errors->get('medecin_id') ? 'border-red-300 bg-red-50' : '' }}">
                            @foreach($medecins as $medecin)
                                <option value="{{ $medecin->id }}"
                                    {{ old('medecin_id', $rendezVous->medecin_id) == $medecin->id ? 'selected' : '' }}>
                                    Dr. {{ $medecin->prenom }} {{ $medecin->nom }} — {{ $medecin->specialite }}
                                </option>
                            @endforeach
                        </select>
                        @error('medecin_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                                Date <span class="text-red-400">*</span>
                            </label>
                            <input id="rdv_date" type="date" name="date"
                                   value="{{ old('date', $rendezVous->date->format('Y-m-d')) }}"
                                   min="{{ date('Y-m-d') }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none
                                   {{ $errors->get('date') ? 'border-red-300 bg-red-50' : '' }}">
                            @error('date') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                                Heure <span class="text-red-400">*</span>
                            </label>
                            <select id="heure" name="heure"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none
                                    {{ $errors->get('heure') ? 'border-red-300 bg-red-50' : '' }}">
                                {{-- Rempli dynamiquement par JS --}}
                                <option value="">Chargement…</option>
                            </select>
                            @error('heure') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                            Motif de consultation <span class="text-red-400">*</span>
                        </label>
                        <textarea name="motif" rows="3"
                                  class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none resize-none
                                  {{ $errors->get('motif') ? 'border-red-300 bg-red-50' : '' }}">{{ old('motif', $rendezVous->motif) }}</textarea>
                        @error('motif') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-3 pt-2 border-t border-gray-100">
                        <button type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-2 bg-[#0891B2] hover:bg-[#0E7490] active:scale-95 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm shadow-[#D6E7EF] transition-all">
                            <i class="bi bi-check-lg"></i>
                            Sauvegarder les modifications
                        </button>
                        <a href="{{ route('rendezvous.index') }}"
                           class="px-5 py-2.5 rounded-xl text-sm font-medium text-gray-500 hover:bg-gray-100 transition">
                            Retour
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const ALL_SLOTS   = ['08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30',
                             '14:00','14:30','15:00','15:30','16:00','16:30','17:00'];
        const AJAX_URL    = '{{ route('rendezvous.creneauxOccupes') }}';
        const EXCLUDE_ID  = '{{ $rendezVous->id }}'; // exclure le propre créneau du RDV
        const OLD_HEURE   = '{{ old('heure', substr($rendezVous->heure, 0, 5)) }}';

        const selMedecin  = document.getElementById('medecin_id');
        const inputDate   = document.getElementById('rdv_date');
        const selHeure    = document.getElementById('heure');

        function buildPlaceholder(msg) {
            selHeure.innerHTML = `<option value="">${msg}</option>`;
            selHeure.disabled  = true;
        }

        function refreshSlots() {
            const medecinId = selMedecin.value;
            const date      = inputDate.value;

            if (!medecinId || !date) {
                buildPlaceholder('— Sélectionnez un médecin et une date —');
                return;
            }

            buildPlaceholder('Chargement des créneaux…');

            // exclude_id : le backend ignorera ce RDV dans le calcul des occupés
            // → le créneau actuel du RDV reste disponible dans la liste
            fetch(
                `${AJAX_URL}?medecin_id=${encodeURIComponent(medecinId)}&date=${encodeURIComponent(date)}&exclude_id=${encodeURIComponent(EXCLUDE_ID)}`,
                { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
            )
            .then(r => {
                if (!r.ok) throw new Error();
                return r.json();
            })
            .then(data => {
                const occupes = data.occupes ?? [];
                const libres  = ALL_SLOTS.filter(s => !occupes.includes(s));

                if (libres.length === 0) {
                    buildPlaceholder('Aucun créneau disponible pour ce médecin ce jour-là');
                    return;
                }

                selHeure.disabled = false;
                selHeure.innerHTML =
                    '<option value="">— Choisir un horaire —</option>' +
                    libres.map(s =>
                        `<option value="${s}" ${s === OLD_HEURE ? 'selected' : ''}>${s}</option>`
                    ).join('');
            })
            .catch(() => buildPlaceholder('Erreur lors du chargement des créneaux'));
        }

        selMedecin.addEventListener('change', refreshSlots);
        inputDate .addEventListener('change', refreshSlots);

        // Chargement initial : le médecin et la date sont déjà définis (formulaire edit)
        refreshSlots();
    })();
    </script>

</x-app-layout>
