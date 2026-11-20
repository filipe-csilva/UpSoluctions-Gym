<x-guest-layout>
    <div style="margin-bottom: 2rem;">
        <div style="color: #ef4444; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;">Acesso seguro</div>
        <h1 style="margin: 0.5rem 0; color: #0f172a; font-size: 2rem; font-weight: 800; letter-spacing: -0.03em;">Recuperar senha</h1>
        <p style="margin: 0; color: #64748b; font-size: 0.95rem; line-height: 1.6;">Informe seu e-mail e enviaremos um link para você criar uma nova senha.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div>
            <label for="email" style="display: block; margin-bottom: 0.5rem; color: #0f172a; font-size: 0.875rem; font-weight: 600;">E-mail</label>
            <input id="email" style="display: block; width: 100%; box-sizing: border-box; padding: 0.875rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #f8fafc; color: #0f172a; font-size: 0.95rem; outline: none;" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" onfocus="this.style.borderColor='#ef4444'; this.style.boxShadow='0 0 0 4px rgba(239, 68, 68, 0.1)'" onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none'">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button type="submit" style="width: 100%; margin-top: 1.5rem; padding: 0.875rem 1rem; border: 0; border-radius: 0.5rem; background: linear-gradient(135deg, #ef4444, #dc2626); color: #ffffff; font-size: 0.875rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; cursor: pointer; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);" onmouseover="this.style.background='linear-gradient(135deg, #dc2626, #b91c1c)'" onmouseout="this.style.background='linear-gradient(135deg, #ef4444, #dc2626)'">Enviar link de recuperação</button>

        <div style="margin-top: 1.5rem; text-align: center;"><a href="{{ route('login') }}" style="color: #ef4444; font-size: 0.875rem; font-weight: 600; text-decoration: none;">← Voltar para o login</a></div>
    </form>
</x-guest-layout>
