<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('rendezvous.index') }}"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <i class="bi bi-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-base font-bold text-gray-900">Nouveau Rendez-vous</h1>
                <p class="text-xs text-gray-400 mt-0.5">Remplissez le formulaire ci-dessous</p>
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
                <form action="{{ route('rendezvous.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                            Médecin <span class="text-red-400">*</span>
                        </label>
                        <select id="medecin_id" name="medecin_id"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none
                                {{ $errors->get('medecin_id') ? 'border-red-300 bg-red-50' : '' }}">
                            <option value="">— Choisir un médecin —</option>
                            @foreach($medecins as $medecin)
                                <option value="{{ $medecin->id }}"
                                    {{ old('medecin_id') == $medecin->id ? 'selected' : '' }}>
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
                                   value="{{ old('date') }}"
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
                                <option value="">— Sélectionnez d'abord un médecin et une date —</option>
                            </select>
                            @error('heure') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">
                            Motif de consultation <span class="text-red-400">*</span>
                        </label>
                        <textarea name="motif" rows="3"
                                  placeholder="Décrivez brièvement le motif de votre consultation…"
                                  class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder-gray-300 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none resize-none
                                  {{ $errors->get('motif') ? 'border-red-300 bg-red-50' : '' }}">{{ old('motif') }}</textarea>
                        @error('motif') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Alerte IA urgence (affichée dynamiquement par JS) --}}
                    <div id="ia-urgence-banner" class="hidden items-center gap-3 p-3.5 rounded-xl border border-red-200 bg-red-50">
                        <div class="w-9 h-9 rounded-xl bg-red-600 flex items-center justify-center shrink-0 shadow-sm shadow-red-200">
                            <i class="bi bi-lightning-fill text-white text-base"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[12px] font-bold text-red-700 leading-tight">Symptômes d'urgence détectés</p>
                            <p class="text-[11px] text-red-500 mt-0.5 leading-snug">
                                Votre motif indique une possible urgence médicale. Si vous êtes en danger immédiat,
                                <strong>appelez le 15 (SAMU) ou rendez-vous aux urgences</strong> plutôt que de prendre un RDV.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2 border-t border-gray-100">
                        <button id="submit-btn" type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-2 bg-[#0891B2] hover:bg-[#0E7490] active:scale-95 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm shadow-[#D6E7EF] transition-all">
                            <i class="bi bi-calendar-check"></i>
                            Confirmer le rendez-vous
                        </button>
                        <a href="{{ route('rendezvous.index') }}"
                           class="px-5 py-2.5 rounded-xl text-sm font-medium text-gray-500 hover:bg-gray-100 transition">
                            Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- SweetAlert2 (CDN) — utilisé uniquement pour l'alerte urgence 5/5 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
    (function () {
        // ── Créneaux disponibles ───────────────────────────────────────────────
        const ALL_SLOTS  = ['08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30',
                            '14:00','14:30','15:00','15:30','16:00','16:30','17:00'];
        const AJAX_URL   = '{{ route('rendezvous.creneauxOccupes') }}';
        const OLD_HEURE  = '{{ old('heure') }}';

        const selMedecin = document.getElementById('medecin_id');
        const inputDate  = document.getElementById('rdv_date');
        const selHeure   = document.getElementById('heure');

        function buildPlaceholder(msg) {
            selHeure.innerHTML = `<option value="">${msg}</option>`;
            selHeure.disabled  = true;
        }

        function refreshSlots() {
            const medecinId = selMedecin.value;
            const date      = inputDate.value;
            if (!medecinId || !date) {
                buildPlaceholder('— Sélectionnez d\'abord un médecin et une date —');
                return;
            }
            buildPlaceholder('Chargement des créneaux…');
            fetch(`${AJAX_URL}?medecin_id=${encodeURIComponent(medecinId)}&date=${encodeURIComponent(date)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => { if (!r.ok) throw new Error('Erreur réseau'); return r.json(); })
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
                    libres.map(s => `<option value="${s}" ${s === OLD_HEURE ? 'selected' : ''}>${s}</option>`).join('');
            })
            .catch(() => buildPlaceholder('Erreur lors du chargement des créneaux'));
        }

        selMedecin.addEventListener('change', refreshSlots);
        inputDate .addEventListener('change', refreshSlots);
        if (selMedecin.value && inputDate.value) { refreshSlots(); } else { selHeure.disabled = true; }

        // ── Triage IA côté client (mock JS, miroir du MedicalAIService PHP) ──
        // Détecte les urgences 5/5 en temps réel dans le motif pour avertir
        // le patient AVANT soumission du formulaire.
        const KEYWORDS_5 = [
            'douleur poitrine', 'douleur thoracique', 'oppression thoracique',
            'infarctus', 'crise cardiaque', 'arrêt cardiaque',
            'avc', 'accident vasculaire', 'paralysie soudaine', 'hémiplégie',
            'sang abondant', 'hémorragie', 'saignement abondant',
            'étouffement', 'asphyxie', 'ne peut pas respirer', 'ne respire plus',
            'perte de connaissance', 'inconscient', 'sans connaissance',
            'convulsion', 'convulsions', 'crise d\'épilepsie',
            'overdose', 'surdose', 'intoxication grave',
            'tentative de suicide', 'ingestion de produit',
        ];

        const KEYWORDS_4 = [
            'forte fièvre', 'fièvre 40', 'fièvre très haute', 'fièvre élevée',
            'difficulté à respirer', 'difficultés respiratoires', 'essoufflement sévère',
            'douleur intense', 'douleur aiguë', 'douleur insupportable',
            'vomissements de sang', 'sang dans les selles', 'sang dans les urines',
            'fracture ouverte', 'os cassé', 'brûlure grave', 'brûlure étendue',
            'douleur abdominale violente', 'abdomen rigide', 'appendicite',
            'allergie grave', 'choc allergique', 'anaphylaxie',
        ];

        const motifTextarea = document.querySelector('textarea[name="motif"]');
        const urgenceBanner = document.getElementById('ia-urgence-banner');
        const submitBtn     = document.getElementById('submit-btn');
        const rdvForm       = submitBtn.closest('form');

        let urgenceScore = 0;

        function detectUrgence(text) {
            const lower = text.toLowerCase();
            if (KEYWORDS_5.some(kw => lower.includes(kw))) return 5;
            if (KEYWORDS_4.some(kw => lower.includes(kw))) return 4;
            return 0;
        }

        function updateBanner() {
            const score = detectUrgence(motifTextarea.value);
            urgenceScore = score;

            if (score >= 4) {
                urgenceBanner.classList.remove('hidden');
                urgenceBanner.classList.add('flex');
            } else {
                urgenceBanner.classList.add('hidden');
                urgenceBanner.classList.remove('flex');
            }
        }

        motifTextarea.addEventListener('input', updateBanner);
        // Initialiser si old('motif') est déjà présent (retour après erreur)
        if (motifTextarea.value.trim()) updateBanner();

        // ── Interception du submit pour alerte SweetAlert urgence 5/5 ─────────
        rdvForm.addEventListener('submit', function (e) {
            if (urgenceScore < 5) return; // laisser passer normalement

            e.preventDefault(); // bloquer la soumission le temps de l'alerte

            Swal.fire({
                icon: 'warning',
                title: '⚡ Urgence vitale détectée',
                html: `
                    <div style="text-align:left; font-size:14px; color:#374151; line-height:1.6;">
                        <p style="margin-bottom:10px;">Votre description contient des <strong style="color:#DC2626;">symptômes d'urgence vitale</strong>.</p>
                        <p style="margin-bottom:10px;">Un rendez-vous classique peut ne pas être adapté à votre situation.</p>
                        <div style="background:#FEF2F2; border:1px solid #FCA5A5; border-radius:10px; padding:12px; margin-bottom:10px;">
                            <p style="font-weight:700; color:#DC2626; margin-bottom:4px;">Contactez immédiatement :</p>
                            <p style="margin:0;">🚑 <strong>SAMU : 15</strong></p>
                            <p style="margin:0;">🚒 Pompiers : <strong>18</strong></p>
                            <p style="margin:0;">📞 Urgences : <strong>112</strong></p>
                        </div>
                        <p style="color:#6B7280; font-size:12px;">Si ce n'est pas une urgence immédiate, vous pouvez quand même confirmer votre rendez-vous.</p>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Continuer quand même',
                cancelButtonText: 'Annuler et appeler le 15',
                confirmButtonColor: '#4F46E5',
                cancelButtonColor: '#DC2626',
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-lg text-sm font-semibold',
                    cancelButton: 'rounded-lg text-sm font-semibold',
                },
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    // Le patient a compris et confirme quand même → soumettre
                    rdvForm.submit();
                }
                // Si annulé : ne rien faire, le patient reste sur le formulaire
            });
        });

    })();
    </script>

</x-app-layout>
