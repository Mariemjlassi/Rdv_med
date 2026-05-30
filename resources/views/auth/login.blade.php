<x-guest-layout>

    {{-- Title --}}
    <div style="text-align:center;margin-bottom:26px;">
        <h1 style="font-size:20px;font-weight:800;color:#0F172A;letter-spacing:-.5px;margin:0 0 6px;">Connexion</h1>
        <p style="font-size:12.5px;color:#94A3B8;margin:0;">Accédez à votre espace personnel</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" style="display:block;font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">
                Adresse e-mail
            </label>
            <div class="input-icon-wrap">
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       required autofocus autocomplete="username"
                       placeholder="votre@email.com"
                       class="{{ $errors->has('email') ? 'error-field' : '' }}">
                <i class="bi bi-envelope icon"></i>
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-red-500" />
        </div>

        {{-- Password --}}
        <div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                <label for="password" style="font-size:11.5px;font-weight:600;color:#475569;">Mot de passe</label>
                @if(Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       style="font-size:11px;font-weight:600;color:#0891B2;text-decoration:none;"
                       onmouseover="this.style.color='#0369A1'" onmouseout="this.style.color='#0891B2'">
                        Mot de passe oublié ?
                    </a>
                @endif
            </div>
            <div class="input-icon-wrap">
                <input id="password" type="password" name="password"
                       required autocomplete="current-password"
                       placeholder="••••••••"
                       class="{{ $errors->has('password') ? 'error-field' : '' }}">
                <i class="bi bi-lock icon"></i>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-red-500" />
        </div>

        {{-- Remember me --}}
        <div style="display:flex;align-items:center;gap:8px;">
            <input id="remember_me" type="checkbox" name="remember"
                   style="width:15px;height:15px;border-radius:4px;cursor:pointer;accent-color:#0891B2;flex-shrink:0;">
            <label for="remember_me" style="font-size:12px;color:#64748B;cursor:pointer;user-select:none;">
                Se souvenir de moi
            </label>
        </div>

        {{-- Submit --}}
        <button type="submit" class="btn-submit" style="margin-top:4px;">
            <i class="bi bi-box-arrow-in-right" style="font-size:14px;"></i>
            Se connecter
        </button>

        {{-- Separator --}}
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="flex:1;height:1px;background:#F1F5F9;"></div>
            <span style="font-size:11px;color:#CBD5E1;font-weight:500;">pas encore de compte ?</span>
            <div style="flex:1;height:1px;background:#F1F5F9;"></div>
        </div>

        {{-- Register link --}}
        <a href="{{ route('register') }}"
           style="width:100%;display:flex;align-items:center;justify-content:center;gap:7px;border:1.5px solid #E2E8F0;border-radius:10px;padding:11px;font-size:13px;font-weight:600;color:#475569;text-decoration:none;background:#F7FAFC;transition:all .15s;"
           onmouseover="this.style.borderColor='#0891B2';this.style.color='#0891B2';this.style.background='#EFF9FC';"
           onmouseout="this.style.borderColor='#E2E8F0';this.style.color='#475569';this.style.background='#F7FAFC';">
            <i class="bi bi-person-plus" style="font-size:13px;"></i>
            Créer un compte patient
        </a>

    </form>

</x-guest-layout>
