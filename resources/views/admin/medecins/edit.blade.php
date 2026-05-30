<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.medecins.index') }}"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <i class="bi bi-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-base font-bold text-gray-900">Modifier — Dr. {{ $medecin->prenom }} {{ $medecin->nom }}</h1>
                <p class="text-xs text-gray-400 mt-0.5">{{ $medecin->specialite }}</p>
            </div>
        </div>
    </x-slot>

    <div class="p-6 flex justify-center">
        <div class="max-w-xl w-full">
            <div class="bg-white rounded-xl border border-gray-200/70 p-7">

                <form method="POST" action="{{ route('admin.medecins.update', $medecin) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                            <i class="bi bi-person-vcard text-[#0891B2]"></i> Identité
                        </p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Prénom <span class="text-red-400">*</span></label>
                                <input type="text" name="prenom" value="{{ old('prenom', $medecin->prenom) }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('prenom') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('prenom') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Nom <span class="text-red-400">*</span></label>
                                <input type="text" name="nom" value="{{ old('nom', $medecin->nom) }}"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('nom') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('nom') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5">Spécialité <span class="text-red-400">*</span></label>
                        <input type="text" name="specialite" value="{{ old('specialite', $medecin->specialite) }}"
                               class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('specialite') ? 'border-red-300 bg-red-50' : '' }}">
                        @error('specialite') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Téléphone <span class="text-red-400">*</span></label>
                            <input type="text" name="telephone" value="{{ old('telephone', $medecin->telephone) }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('telephone') ? 'border-red-300 bg-red-50' : '' }}">
                            @error('telephone') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5">Email <span class="text-red-400">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $medecin->email) }}"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('email') ? 'border-red-300 bg-red-50' : '' }}">
                            @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-100">
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest mb-1 flex items-center gap-2">
                            <i class="bi bi-shield-lock text-[#0891B2]"></i> Changer le mot de passe
                        </p>
                        <p class="text-xs text-gray-400 mb-3">Laissez vide pour conserver l'actuel.</p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Nouveau mot de passe</label>
                                <input type="password" name="password"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none {{ $errors->get('password') ? 'border-red-300 bg-red-50' : '' }}">
                                @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1.5">Confirmer</label>
                                <input type="password" name="password_confirmation"
                                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:ring-2 focus:ring-[#D6E7EF] focus:border-[#0891B2] focus:border-transparent transition outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2 border-t border-gray-100">
                        <button type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-2 bg-[#0891B2] hover:bg-[#0E7490] active:scale-95 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm shadow-[#D6E7EF] transition-all">
                            <i class="bi bi-check-lg"></i>
                            Enregistrer les modifications
                        </button>
                        <a href="{{ route('admin.medecins.index') }}"
                           class="px-5 py-2.5 rounded-xl text-sm font-medium text-gray-500 hover:bg-gray-100 transition">
                            Annuler
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
