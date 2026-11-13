@extends('layouts.app')

@section('title', 'Consultar pedido · '.config('chatbot.business.name', 'Orderno'))
@section('body-class', 'tracking-page')

@section('content')
    <section class="page-narrow">
        <div class="page-heading">
            <p class="eyebrow">Seguimiento</p>
            <h1>Consulta tu pedido</h1>
            <p>Ingresa el número de orden y el teléfono con el que lo registraste. Ambos datos son necesarios para proteger tu privacidad.</p>
        </div>

        <div class="card">
            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('orders.search') }}" class="form-stack">
                @csrf

                <div class="field">
                    <label for="order_number">Número de orden</label>
                    <input
                        type="text"
                        id="order_number"
                        name="order_number"
                        value="{{ old('order_number') }}"
                        placeholder="ORD-261113-ABC123"
                        maxlength="24"
                        autocomplete="off"
                        required
                    >
                    @error('order_number')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="phone">Teléfono del pedido</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="0412-0000000"
                        maxlength="20"
                        inputmode="tel"
                        autocomplete="tel"
                        required
                    >
                    @error('phone')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="button button--primary button--block">Buscar pedido</button>
            </form>

            <p class="form-help">
                ¿No tienes tu número de orden? <a href="{{ route('chat.index') }}">Pídelo por el chat</a>.
            </p>
        </div>
    </section>
@endsection
