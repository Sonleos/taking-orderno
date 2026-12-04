<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityAction: string
{
    case Created = 'creado';
    case Updated = 'actualizado';
    case Deleted = 'eliminado';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Creación',
            self::Updated => 'Edición',
            self::Deleted => 'Eliminación',
        };
    }

    public function cssClass(): string
    {
        return 'badge--action-'.$this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $action): string => $action->value,
            self::cases(),
        );
    }
}
