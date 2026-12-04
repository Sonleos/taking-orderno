@extends('layouts.app')

@section('title', 'Acceso del personal — '.config('chatbot.business.name', 'Orderno'))
@section('body-class', 'auth-page')

@section('content')
    <section class="page-narrow auth-page__panel">
        <div class="page-heading">
            <p class="eyebrow">Equipo</p>
            <h1>Acceso del personal</h1>
            <p>
                Esta área está reservada para el equipo de Orderno. Desde aquí puedes
                consultar la bitácora de actividad del sistema.
            </p>
        </div>

        <div class="card">
            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="form-stack">
                @csrf

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        maxlength="255"
                        autocomplete="username"
                        autofocus
                        required
                    >
                    @error('email')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="check-row" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                    <span>Mantener la sesión iniciada</span>
                </label>

                <button type="submit" class="button button--primary button--block">Entrar</button>
            </form>

            <p class="form-help">
                Si no tienes credenciales, solicita acceso al administrador del local.
                <a href="{{ route('chat.index') }}">Volver al chat</a>.
            </p>
        </div>
    </section>
@endsection
