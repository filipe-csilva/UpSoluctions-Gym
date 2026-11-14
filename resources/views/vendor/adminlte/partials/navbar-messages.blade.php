<li class="nav-item dropdown" data-api-navbar-messages>
    <a class="nav-link" data-bs-toggle="dropdown" href="#" aria-label="Mensagens">
        <i class="bi bi-chat-text" aria-hidden="true"></i>
        <span class="navbar-badge badge text-bg-danger d-none" data-api-navbar-messages-badge></span>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
        <span class="dropdown-item dropdown-header" data-api-navbar-messages-header>{{ $unreadMessages ?? 0 }} mensagem(ns) não lida(s)</span>
        <div class="dropdown-divider"></div>
        <div data-api-navbar-messages-list>
            <span class="dropdown-item text-secondary">Carregando mensagens...</span>
        </div>
        <a href="{{ route('messages.index') }}" class="dropdown-item dropdown-footer">Ver mensagens</a>
    </div>
</li>
