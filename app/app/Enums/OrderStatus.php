<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function validTransitions(): array
    {
        return [
            self::New->value => [self::Confirmed->value, self::Cancelled->value],
            self::Confirmed->value => [self::Processing->value, self::Cancelled->value],
            self::Processing->value => [self::Shipped->value],
            self::Shipped->value => [self::Completed->value],
            self::Completed->value => [],
            self::Cancelled->value => [],
        ];
    }

    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::validTransitions()[$this->value] ?? [], true);
    }

    public static function isValid(string $status): bool
    {
        return in_array($status, array_column(self::cases(), 'value'), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }
}
