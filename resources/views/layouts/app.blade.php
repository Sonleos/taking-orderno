<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Pide tu comida por chat con Orderno: menú, delivery, pagos y seguimiento en un solo lugar.">
    <title>@yield('title', config('app.name', 'Orderno'))</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1.1.0">
    @stack('head')
</head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>

    <header class="site-header">
        <a class="brand" href="{{ route('chat.index') }}" aria-label="Orderno, ir al chat">
            <span class="brand__mark" aria-hidden="true">O</span>
            <span class="brand__text">
                <strong>{{ config('chatbot.business.name', 'Orderno') }}</strong>
                <small>Pedidos por chat</small>
            </span>
        </a>

        <nav class="site-nav" aria-label="Navegación principal">
            <a href="{{ route('chat.index') }}" @class(['is-active' => request()->routeIs('chat.*')])>Pedir</a>
            <a href="{{ route('orders.track') }}" @class(['is-active' => request()->routeIs('orders.*')])>Mi pedido</a>
            <a href="{{ route('activity.index') }}" @class(['is-active' => request()->routeIs('activity.*')])>Actividad</a>
            @auth
                <span class="site-nav__user">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="site-nav__form">
                    @csrf
                    <button type="submit" class="site-nav__logout">Salir</button>
                </form>
            @endauth
            @if (config('chatbot.business.whatsapp'))
                <a class="site-nav__cta" href="https://wa.me/{{ preg_replace('/\D+/', '', config('chatbot.business.whatsapp')) }}" target="_blank" rel="noopener noreferrer">
                    WhatsApp
                </a>
            @endif
        </nav>
    </header>

    <main id="contenido">
        @yield('content')
    </main>

    <footer class="site-footer">
        <p>
            {{ config('chatbot.business.name', 'Orderno') }} ·
            {{ config('chatbot.business.hours') }} ·
            {{ config('chatbot.business.phone') }}
        </p>
        <p class="site-footer__legal">
            Asistente con IA. Los pedidos y pagos son validados por el local.
            <a href="{{ route('orders.track') }}">Consultar estado</a>
        </p>
    </footer>

    @stack('scripts')
</body>
</html>
