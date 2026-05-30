<x-guest-layout>

    {{-- Title --}}
    <div style="text-align:center;margin-bottom:24px;">
        <h1 style="font-size:20px;font-weight:800;color:#0F172A;letter-spacing:-.5px;margin:0 0 6px;">Créer un compte</h1>
        <p style="font-size:12.5px;color:#94A3B8;margin:0;">Inscription gratuite · Accès immédiat</p>
    </div>

    <form method="POST" action="{{ route('register') }}" style="display:flex;flex-direction:column;gap:13px;">
        @csrf

        {{-- Nom complet --}}
        <div>
            <label for="name" style="display:block;font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">Nom complet</label>
            <div class="input-icon-wrap">
                <input id="name" type="text" name="name" value="{{ old('name') }}"
                       required autofocus autocomplete="name"
                       placeholder="Prénom Nom"
                       class="{{ $errors->has('name') ? 'error-field' : '' }}">
                <i class="bi bi-person icon"></i>
            </div>
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-red-500" />
        </div>

        {{-- Email --}}
        <div>
            <label for="email" style="display:block;font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">Adresse e-mail</label>
            <div class="input-icon-wrap">
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       required autocomplete="username"
                       placeholder="votre@email.com"
                       class="{{ $errors->has('email') ? 'error-field' : '' }}">
                <i class="bi bi-envelope icon"></i>
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-red-500" />
        </div>

        {{-- Passwords --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:11px;">
            <div>
                <label for="password" style="display:block;font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">Mot de passe</label>
                <div class="input-icon-wrap">
                    <input id="password" type="password" name="password"
                           required autocomplete="new-password"
                           placeholder="Min. 8 car."
                           class="{{ $errors->has('password') ? 'error-field' : '' }}">
                    <i class="bi bi-lock icon"></i>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-red-500" />
            </div>
            <div>
                <label for="password_confirmation" style="display:block;font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">Confirmer</label>
                <div class="input-icon-wrap">
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           required autocomplete="new-password"
                           placeholder="••••••••">
                    <i class="bi bi-lock-fill icon"></i>
                </div>
            </div>
        </div>

        {{-- Info strip --}}
        <div style="display:flex;align-items:center;gap:8px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:9px;padding:9px 12px;">
            <i class="bi bi-check-circle-fill" style="font-size:12px;color:#22C55E;flex-shrink:0;"></i>
            <p style="font-size:11px;color:#15803D;margin:0;line-height:1.5;">
                Prenez des rendez-vous en ligne avec nos médecins partenaires après inscription.
            </p>
        </div>

        {{-- Submit --}}
        <button type="submit" class="btn-submit" style="margin-top:4px;">
            <i class="bi bi-person-check" style="font-size:14px;"></i>
            Créer mon compte
        </button>

        {{-- Login link --}}
        <p style="text-align:center;font-size:12px;color:#94A3B8;margin:0;">
            Déjà inscrit ?
            <a href="{{ route('login') }}"
               style="font-weight:700;color:#0891B2;text-decoration:none;"
               onmouseover="this.style.color='#0369A1'" onmouseout="this.style.color='#0891B2'">
                Se connecter
            </a>
        </p>

    </form>

</x-guest-layout>
