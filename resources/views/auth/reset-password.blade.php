<x-guest-layout>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <label for="email" style="display: block; margin-bottom: 0.5rem; color: #0f172a; font-size: 0.875rem; font-weight: 600;">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" style="display: block; width: 100%; box-sizing: border-box; padding: 0.875rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-size: 0.95rem; outline: none;">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <label for="password" style="display: block; margin-bottom: 0.5rem; color: #0f172a; font-size: 0.875rem; font-weight: 600;">Nova senha</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" style="display: block; width: 100%; box-sizing: border-box; padding: 0.875rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-size: 0.95rem; outline: none;">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <label for="password_confirmation" style="display: block; margin-bottom: 0.5rem; color: #0f172a; font-size: 0.875rem; font-weight: 600;">Confirmar nova senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" style="display: block; width: 100%; box-sizing: border-box; padding: 0.875rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-size: 0.95rem; outline: none;">

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" style="width: 100%; margin-top: 1.5rem; padding: 0.875rem 1rem; border: 0; border-radius: 0.5rem; background: linear-gradient(135deg, #ef4444, #dc2626); color: #ffffff; font-size: 0.875rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; cursor: pointer; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);" onmouseover="this.style.background='linear-gradient(135deg, #dc2626, #b91c1c)'" onmouseout="this.style.background='linear-gradient(135deg, #ef4444, #dc2626)'">Redefinir senha</button>
        <div style="margin-top: 1.5rem; text-align: center;"><a href="{{ route('login') }}" style="color: #ef4444; font-size: 0.875rem; font-weight: 600; text-decoration: none;">← Voltar para o login</a></div>
    </form>
</x-guest-layout>
