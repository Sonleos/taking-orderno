@extends('layouts.app')

@section('title', 'Pide por chat · '.config('chatbot.business.name', 'Orderno'))
@section('body-class', 'chat-page')

@section('content')
    <section class="chat-shell" aria-label="Chat de pedidos">
        <aside class="chat-aside">
            <div class="chat-aside__intro">
                <p class="eyebrow">Pedidos con IA</p>
                <h1>Tu comida, sin filas.</h1>
                <p>
                    Cuéntanos qué se te antoja. Revisamos el menú, el stock y la cola de cocina
                    en tiempo real antes de confirmar.
                </p>
            </div>

            <dl class="info-list">
                <div>
                    <dt>Horario</dt>
                    <dd>{{ config('chatbot.business.hours') }}</dd>
                </div>
                <div>
                    <dt>Retiro</dt>
                    <dd>{{ config('chatbot.business.address') }}</dd>
                </div>
                <div>
                    <dt>Delivery</dt>
                    <dd>Consulta zonas y costos en el chat.</dd>
                </div>
            </dl>

            <div class="payment-badges" aria-label="Métodos de pago">
                <span>Pago Móvil</span>
                <span>Efectivo</span>
                <span>Transferencia</span>
                <span>Punto de venta</span>
            </div>

            <p class="chat-aside__note">
                Los pagos con comprobante se confirman cuando el equipo los valida.
                Nunca compartas claves bancarias ni datos de tarjeta por el chat.
            </p>
        </aside>

        <div class="chat-panel">
            <header class="chat-header">
                <div class="chat-header__identity">
                    <span class="avatar" aria-hidden="true">AI</span>
                    <div>
                        <h2>Asistente Orderno</h2>
                        <p><span class="status-dot" aria-hidden="true"></span> En línea · responde al instante</p>
                    </div>
                </div>

                <button
                    type="button"
                    class="button button--ghost"
                    id="chat-reset"
                    data-endpoint="{{ route('chat.reset') }}"
                >
                    Nueva conversación
                </button>
            </header>

            <div
                class="chat-messages"
                id="chat-messages"
                role="log"
                aria-live="polite"
                aria-relevant="additions"
                aria-label="Conversación"
            >
                @if ($messages->isEmpty())
                    <div class="message message--assistant">
                        <div class="message__bubble">
                            ¡Hola! 👋 Soy Orderno, tu asistente para pedir comida.
                            Puedo mostrarte el menú, revisar disponibilidad, calcular el tiempo
                            de entrega y explicarte cómo pagar.

                            ¿Qué se te antoja hoy?
                        </div>
                    </div>
                @endif

                @foreach ($messages as $message)
                    @if ($message->role === \App\Enums\ChatRole::User || $message->role === \App\Enums\ChatRole::Assistant)
                        @php($orderMeta = $message->metadata['order'] ?? null)

                        <div class="message message--{{ $message->role->value }}">
                            <div class="message__bubble">{{ $message->content }}</div>

                            @if (is_array($orderMeta) && isset($orderMeta['order_number']))
                                <div class="order-card">
                                    <span class="order-card__label">Pedido registrado</span>
                                    <strong class="order-card__number">{{ $orderMeta['order_number'] }}</strong>
                                    <span class="order-card__meta">
                                        {{ $orderMeta['status_label'] ?? 'Registrado' }}
                                        @if (isset($orderMeta['total']))
                                            · {{ $orderMeta['currency'] ?? 'USD' }} {{ number_format((float) $orderMeta['total'], 2, ',', '.') }}
                                        @endif
                                        @if (! empty($orderMeta['estimated_ready_human']))
                                            · listo aprox. {{ $orderMeta['estimated_ready_human'] }}
                                        @endif
                                    </span>
                                    <a href="{{ route('orders.track') }}">Consultar estado</a>
                                </div>
                            @endif

                            <time class="message__time" datetime="{{ $message->created_at?->toIso8601String() }}">
                                {{ $message->created_at?->format('H:i') }}
                            </time>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="typing" id="typing-indicator" hidden>
                <span class="typing__dot"></span>
                <span class="typing__dot"></span>
                <span class="typing__dot"></span>
                <span class="sr-only">El asistente está escribiendo</span>
            </div>

            <div class="quick-replies" aria-label="Respuestas rápidas">
                @foreach ($quickReplies as $reply)
                    <button type="button" class="chip" data-quick-reply="{{ $reply }}">{{ $reply }}</button>
                @endforeach
            </div>

            <form
                class="chat-composer"
                id="chat-form"
                data-endpoint="{{ route('chat.message') }}"
                data-tracking-url="{{ route('orders.track') }}"
                novalidate
            >
                <label class="sr-only" for="chat-input">Escribe tu mensaje</label>
                <textarea
                    id="chat-input"
                    name="message"
                    rows="1"
                    maxlength="{{ (int) config('chatbot.chat.max_message_length', 1500) }}"
                    placeholder="Ej.: Quiero 2 hamburguesas para delivery…"
                    autocomplete="off"
                    required
                ></textarea>
                <button type="submit" class="button button--primary" id="chat-send">
                    Enviar
                </button>
            </form>

            <p class="chat-disclaimer">
                Al enviar aceptas que un asistente de IA procese tu pedido. No envíes datos
                sensibles. ¿Prefieres hablar con una persona?
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('chatbot.business.whatsapp')) }}" target="_blank" rel="noopener noreferrer">
                    Escríbenos por WhatsApp
                </a>.
            </p>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/chat.js') }}" defer></script>
@endpush
