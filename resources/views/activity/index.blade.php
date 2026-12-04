@extends('layouts.app')

@section('title', 'Bitácora de actividad — '.config('chatbot.business.name', 'Orderno'))
@section('body-class', 'activity-page')

@section('content')
    <section class="page-wide">
        <div class="page-heading">
            <p class="eyebrow">Auditoría</p>
            <h1>Bitácora de actividad</h1>
            <p>
                Registro automático de las altas, cambios y eliminaciones de pedidos,
                productos y categorías del menú. Cada movimiento incluye fecha, acción,
                descripción y usuario responsable.
            </p>
        </div>

        <div class="stats-grid" aria-label="Resumen de actividad de hoy">
            <article class="stat-card stat-card--total">
                <span class="stat-card__label">Acciones hoy</span>
                <strong class="stat-card__value">{{ number_format($stats['total'], 0, ',', '.') }}</strong>
                <span class="stat-card__hint">Movimientos registrados</span>
            </article>

            <article class="stat-card stat-card--created">
                <span class="stat-card__label">Creaciones</span>
                <strong class="stat-card__value">{{ number_format($stats['created'], 0, ',', '.') }}</strong>
                <span class="stat-card__hint">Nuevos registros</span>
            </article>

            <article class="stat-card stat-card--updated">
                <span class="stat-card__label">Ediciones</span>
                <strong class="stat-card__value">{{ number_format($stats['updated'], 0, ',', '.') }}</strong>
                <span class="stat-card__hint">Cambios aplicados</span>
            </article>

            <article class="stat-card stat-card--deleted">
                <span class="stat-card__label">Eliminaciones</span>
                <strong class="stat-card__value">{{ number_format($stats['deleted'], 0, ',', '.') }}</strong>
                <span class="stat-card__hint">Registros retirados</span>
            </article>
        </div>

        <div class="card activity-card">
            <div class="activity-toolbar">
                <div>
                    <h2>Historial de actividad</h2>
                    <p class="activity-toolbar__meta">
                        {{ number_format($logs->total(), 0, ',', '.') }}
                        {{ $logs->total() === 1 ? 'registro' : 'registros' }} en total
                    </p>
                </div>

                <form method="GET" action="{{ route('activity.index') }}" class="filter-form">
                    <div class="field">
                        <label for="action">Tipo de acción</label>
                        <select id="action" name="action">
                            <option value="">Todas las acciones</option>
                            @foreach (\App\Enums\ActivityAction::cases() as $option)
                                <option value="{{ $option->value }}" @selected($action === $option->value)>
                                    {{ $option->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="button button--ghost">Filtrar</button>
                    @if ($action !== null)
                        <a class="button button--ghost" href="{{ route('activity.index') }}">Limpiar</a>
                    @endif
                </form>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Acción</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td data-label="Fecha">
                                    <time datetime="{{ $log->created_at?->toIso8601String() }}">
                                        {{ $log->created_at?->format('d/m/Y H:i') }}
                                    </time>
                                </td>
                                <td data-label="Acción">
                                    <span class="badge {{ $log->action->cssClass() }}">
                                        {{ $log->action->label() }}
                                    </span>
                                </td>
                                <td data-label="Descripción">{{ $log->description }}</td>
                                <td data-label="Usuario">{{ $log->user?->name ?? 'Sistema' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">
                                    Todavía no hay actividad registrada.
                                    Los cambios en pedidos y en el menú aparecerán aquí automáticamente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links('activity.pagination') }}
        </div>
    </section>
@endsection
