<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ActivityLogObserver
{
    /**
     * Etiquetas legibles para los modelos auditados.
     *
     * @var array<class-string<Model>, string>
     */
    private const MODEL_LABELS = [
        MenuCategory::class => 'Categoría',
        MenuItem::class => 'Producto',
        Order::class => 'Pedido',
    ];

    /**
     * Traducción de atributos técnicos a nombres comprensibles.
     *
     * @var array<string, string>
     */
    private const ATTRIBUTE_LABELS = [
        'name' => 'nombre',
        'slug' => 'identificador',
        'description' => 'descripción',
        'price' => 'precio',
        'stock' => 'stock',
        'is_available' => 'disponibilidad',
        'is_active' => 'estado',
        'menu_category_id' => 'categoría',
        'allergens' => 'alérgenos',
        'prep_minutes' => 'tiempo de preparación',
        'sort_order' => 'orden',
        'status' => 'estado',
        'customer_name' => 'cliente',
        'customer_phone' => 'teléfono',
        'fulfillment_type' => 'modalidad',
        'delivery_zone_id' => 'zona de delivery',
        'delivery_address' => 'dirección',
        'notes' => 'notas',
        'total' => 'total',
        'estimated_ready_at' => 'hora estimada',
        'confirmed_at' => 'confirmación',
    ];

    public function created(Model $model): void
    {
        $this->record($model, ActivityAction::Created);
    }

    public function updated(Model $model): void
    {
        $changedAttributes = array_diff(
            array_keys($model->getChanges()),
            ['updated_at'],
        );

        if ($changedAttributes === []) {
            return;
        }

        $this->record($model, ActivityAction::Updated, array_values($changedAttributes));
    }

    public function deleted(Model $model): void
    {
        $this->record($model, ActivityAction::Deleted);
    }

    /**
     * @param  list<string>  $changedAttributes
     */
    private function record(Model $model, ActivityAction $action, array $changedAttributes = []): void
    {
        try {
            ActivityLog::query()->create([
                'user_id' => Auth::id(),
                'action' => $action->value,
                'model_type' => $model::class,
                'model_id' => $model->getKey(),
                'description' => $this->description($model, $action, $changedAttributes),
            ]);
        } catch (Throwable $exception) {
            // La auditoría nunca debe interrumpir una operación de negocio.
            Log::warning('No se pudo registrar la actividad.', [
                'model' => $model::class,
                'model_id' => $model->getKey(),
                'action' => $action->value,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  list<string>  $changedAttributes
     */
    private function description(Model $model, ActivityAction $action, array $changedAttributes): string
    {
        $modelLabel = self::MODEL_LABELS[$model::class] ?? class_basename($model);
        $reference = $this->reference($model);

        $verb = match ($action) {
            ActivityAction::Created => 'creado',
            ActivityAction::Updated => 'actualizado',
            ActivityAction::Deleted => 'eliminado',
        };

        $description = sprintf('%s «%s» %s', $modelLabel, $reference, $verb);

        if ($action === ActivityAction::Updated) {
            $detail = $this->changeDetail($model, $changedAttributes);

            if ($detail !== '') {
                $description .= ' ('.$detail.')';
            }
        }

        if ($action === ActivityAction::Created && $model instanceof Order) {
            $description .= sprintf(
                ' por $ %s',
                number_format((float) $model->total, 2, ',', '.'),
            );
        }

        return Str::limit($description.'.', 500, '');
    }

    private function reference(Model $model): string
    {
        $reference = match (true) {
            $model instanceof Order => $model->order_number,
            $model instanceof MenuItem, $model instanceof MenuCategory => $model->name,
            default => class_basename($model).' #'.$model->getKey(),
        };

        return Str::limit(trim((string) $reference), 120, '…');
    }

    /**
     * @param  list<string>  $changedAttributes
     */
    private function changeDetail(Model $model, array $changedAttributes): string
    {
        if ($model instanceof Order && in_array('status', $changedAttributes, true)) {
            return sprintf(
                'estado: %s → %s',
                $this->statusLabel($model->getOriginal('status')),
                $this->statusLabel($model->status),
            );
        }

        $labels = array_map(
            static fn (string $attribute): string => self::ATTRIBUTE_LABELS[$attribute] ?? $attribute,
            $changedAttributes,
        );

        return implode(', ', array_slice(array_values(array_unique($labels)), 0, 4));
    }

    private function statusLabel(mixed $status): string
    {
        if ($status instanceof OrderStatus) {
            return $status->label();
        }

        if (is_string($status)) {
            return OrderStatus::tryFrom($status)?->label() ?? $status;
        }

        return 'sin estado';
    }
}
