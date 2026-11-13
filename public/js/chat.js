(() => {
    'use strict';

    const form = document.getElementById('chat-form');
    const input = document.getElementById('chat-input');
    const sendButton = document.getElementById('chat-send');
    const messages = document.getElementById('chat-messages');
    const typing = document.getElementById('typing-indicator');
    const resetButton = document.getElementById('chat-reset');

    if (!form || !input || !sendButton || !messages || !typing) {
        return;
    }

    let sending = false;

    const csrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    };

    const scrollToBottom = () => {
        messages.scrollTop = messages.scrollHeight;
    };

    const formatTime = (value) => {
        const date = value ? new Date(value) : new Date();

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        return date.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' });
    };

    const addMessage = (content, role, createdAt = null) => {
        const wrapper = document.createElement('div');
        wrapper.className = `message message--${role === 'user' ? 'user' : 'assistant'}`;

        const bubble = document.createElement('div');
        bubble.className = 'message__bubble';
        bubble.textContent = content;

        const time = document.createElement('time');
        time.className = 'message__time';
        const iso = createdAt || new Date().toISOString();
        time.setAttribute('datetime', iso);
        time.textContent = formatTime(iso);

        wrapper.append(bubble, time);
        messages.append(wrapper);
        scrollToBottom();

        return wrapper;
    };

    const addOrderCard = (order, parent) => {
        if (!order || !order.order_number || !parent) {
            return;
        }

        const card = document.createElement('div');
        card.className = 'order-card';

        const label = document.createElement('span');
        label.className = 'order-card__label';
        label.textContent = 'Pedido registrado';

        const number = document.createElement('strong');
        number.className = 'order-card__number';
        number.textContent = order.order_number;

        const meta = document.createElement('span');
        meta.className = 'order-card__meta';

        const parts = [];

        if (order.status_label) {
            parts.push(order.status_label);
        }

        if (order.total !== null && order.total !== undefined) {
            const amount = new Intl.NumberFormat('es-VE', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(Number(order.total));
            parts.push(`${order.currency || 'USD'} ${amount}`);
        }

        if (order.estimated_ready_human) {
            parts.push(`listo aprox. ${order.estimated_ready_human}`);
        }

        meta.textContent = parts.join(' · ');

        const link = document.createElement('a');
        link.href = form.dataset.trackingUrl || '/pedido';
        link.textContent = 'Consultar estado';

        card.append(label, number, meta, link);
        parent.append(card);
        scrollToBottom();
    };

    const setTyping = (visible) => {
        typing.hidden = !visible;
        messages.setAttribute('aria-busy', visible ? 'true' : 'false');
        scrollToBottom();
    };

    const setSending = (value) => {
        sending = value;
        sendButton.disabled = value;
        input.disabled = value;
        sendButton.textContent = value ? 'Enviando…' : 'Enviar';
    };

    const autoResize = () => {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 128)}px`;
    };

    const responseMessage = (response, data) => {
        if (response.status === 419) {
            return 'Tu sesión expiró. Recarga la página para continuar.';
        }

        if (response.status === 429) {
            const retryAfter = response.headers.get('Retry-After');
            const seconds = retryAfter ? ` Intenta en ${retryAfter} segundos.` : '';

            return `Estás enviando mensajes muy rápido.${seconds}`;
        }

        if (data && data.errors && data.errors.message && data.errors.message[0]) {
            return data.errors.message[0];
        }

        if (data && typeof data.message === 'string' && data.message !== '') {
            return data.message;
        }

        return 'No pudimos procesar tu mensaje. Intenta de nuevo en unos segundos.';
    };

    const send = async (rawText) => {
        const text = String(rawText || '').trim();

        if (sending || text === '') {
            return;
        }

        addMessage(text, 'user');
        input.value = '';
        autoResize();
        setSending(true);
        setTyping(true);

        try {
            const response = await fetch(form.dataset.endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ message: text }),
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(responseMessage(response, data));
            }

            if (typeof data.reply !== 'string' || data.reply.trim() === '') {
                throw new Error('El asistente no devolvió una respuesta. Intenta nuevamente.');
            }

            const reply = addMessage(data.reply, 'assistant', data.created_at);
            addOrderCard(data.order, reply);
        } catch (error) {
            addMessage(
                error instanceof Error ? error.message : 'Ocurrió un error inesperado.',
                'assistant',
            );
        } finally {
            setTyping(false);
            setSending(false);
            input.focus();
            autoResize();
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send(input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            send(input.value);
        }
    });

    input.addEventListener('input', autoResize);

    document.querySelectorAll('[data-quick-reply]').forEach((button) => {
        button.addEventListener('click', () => {
            const message = button.getAttribute('data-quick-reply');
            if (message) {
                send(message);
            }
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', async () => {
            if (sending) {
                return;
            }

            const confirmed = window.confirm(
                '¿Iniciar una conversación nueva? Se borrará el historial de este chat.',
            );

            if (!confirmed) {
                return;
            }

            resetButton.disabled = true;

            try {
                const response = await fetch(resetButton.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(responseMessage(response, data));
                }

                if (data.csrf_token) {
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.csrf_token);
                }

                window.location.reload();
            } catch (error) {
                resetButton.disabled = false;
                addMessage(
                    error instanceof Error ? error.message : 'No pudimos reiniciar el chat.',
                    'assistant',
                );
            }
        });
    }

    autoResize();
    scrollToBottom();
})();
