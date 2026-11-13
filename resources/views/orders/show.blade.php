@extends('layouts.app')

@section('title', 'Pedido '.$order->order_number.' · '.config('chatbot.business.name', 'Orderno'))
@section('body-class', 'tracking-page')

@php
    $flow = $order->fulfillment_type === \App\Enums\FulfillmentType::Delivery
        ? [
            \App\Enums\OrderStatus::PendingPayment,
            \App\Enums\OrderStatus::Confirmed,
            \App\Enums\OrderStatus::Preparing,
            \App\Enums\OrderStatus::Ready,
            \App\Enums\OrderStatus::OutForDelivery,
            \App\Enums\OrderStatus::Completed,
        ]
        : [
            \App\Enums\OrderStatus::PendingPayment,
            \App\Enums\OrderStatus::Confirmed,
            \App\Enums\OrderStatus::Preparing,
            \App\Enums\OrderStatus::Ready,
            \App\Enums\OrderStatus::Completed,
        ];

    $currentIndex = array_search($order->status, $flow, true);
@endphp

@section('content')
    <section class="page-narrow">
        <div class="order-heading">
            <div>
                <p class="eyebrow">Pedido</p>
                <h1>{{ $order->order_number }}</h1>
                <p>{{ $order->created_at?->locale('es')->translatedFormat('l j \d\e F, g:i a') }}</p>
            </div>
            <span class="badge badge--status-{{ $order->status->value }}">{{ $order->status->label() }}</span>
        </div>

        @if ($order->status === \App\Enums\OrderStatus::Cancelled)
            <div class="alert alert--error" role="alert">
                Este pedido fue cancelado. Si tienes dudas, contáctanos por WhatsApp.
            </div>
        @else
            <ol class="timeline" aria-label="Progreso del pedido">
                @foreach ($flow as $index => $step)
                    <li @class([
                        'timeline__item',
                        'is-done' => $currentIndex !== false && $index < $currentIndex,
                        'is-current' => $currentIndex !== false && $index === $currentIndex,
                    ])>
                        <span class="timeline__marker" aria-hidden="true"></span>
                        <span>{{ $step->label() }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="order-grid">
            <div class="card">
                <h2>Resumen</h2>

                <div class="summary-row">
                    <span>Modalidad</span>
                    <strong>{{ $order->fulfillment_type->label() }}</strong>
                </div>

                @if ($order->fulfillment_type === \App\Enums\FulfillmentType::Delivery)
                    <div class="summary-row">
                        <span>Zona</span>
                        <strong>{{ $order->deliveryZone?->name ?? 'No disponible' }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Dirección</span>
                        <strong>{{ $order->delivery_address }}</strong>
                    </div>
                @else
                    <div class="summary-row">
                        <span>Retiro en</span>
                        <strong>{{ config('chatbot.business.address') }}</strong>
                    </div>
                @endif

                @if ($order->estimated_ready_at)
                    <div class="summary-row">
                        <span>Tiempo estimado</span>
                        <strong>{{ $order->estimated_ready_at->locale('es')->translatedFormat('g:i a') }}</strong>
                    </div>
                @endif

                <div class="order-items">
                    @foreach ($order->items as $item)
                        <div class="order-item">
                            <span>{{ $item->quantity }} × {{ $item->item_name }}</span>
                            <strong>$ {{ number_format((float) $item->line_total, 2, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong>$ {{ number_format((float) $order->subtotal, 2, ',', '.') }}</strong>
                </div>

                @if ((float) $order->delivery_fee > 0)
                    <div class="summary-row">
                        <span>Delivery</span>
                        <strong>$ {{ number_format((float) $order->delivery_fee, 2, ',', '.') }}</strong>
                    </div>
                @endif

                <div class="summary-row summary-row--total">
                    <span>Total</span>
                    <strong>$ {{ number_format((float) $order->total, 2, ',', '.') }}</strong>
                </div>
            </div>

            <div class="card">
                <h2>Pago</h2>

                @if ($payment)
                    <div class="summary-row">
                        <span>Método</span>
                        <strong>{{ $payment->method->label() }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Estado</span>
                        <strong>{{ $payment->status->label() }}</strong>
                    </div>
                    <div class="summary-row">
                        <span>Monto</span>
                        <strong>$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</strong>
                    </div>

                    @if ($payment->reference)
                        <div class="summary-row">
                            <span>Referencia</span>
                            <strong>{{ $payment->reference }}</strong>
                        </div>
                    @endif

                    <pre class="instructions">{{ $payment->instructions }}</pre>

                    @if ($payment->method->requiresManualConfirmation())
                        <p class="form-help">
                            Envía tu comprobante por WhatsApp al
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('chatbot.business.whatsapp')) }}" target="_blank" rel="noopener noreferrer">
                                {{ config('chatbot.business.phone') }}
                            </a>
                            indicando la orden {{ $order->order_number }}.
                        </p>
                    @endif
                @else
                    <p class="form-help">No hay un pago asociado a este pedido. Contáctanos por WhatsApp.</p>
                @endif
            </div>
        </div>

        <div class="page-actions">
            <a class="button button--primary" href="{{ route('chat.index') }}">Volver al chat</a>
            <a class="button button--ghost" href="{{ route('orders.track') }}">Consultar otro pedido</a>
        </div>
    </section>
@endsection
