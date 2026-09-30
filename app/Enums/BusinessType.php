<?php

declare(strict_types=1);

namespace App\Enums;

enum BusinessType: string
{
    case Fashion = 'fashion';
    case FoodAndDrinks = 'food_and_drinks';
    case Electronics = 'electronics';
    case Beauty = 'beauty';
    case Groceries = 'groceries';
    case HomeAndLiving = 'home_and_living';
    case Other = 'other';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Fashion => 'Fashion',
            self::FoodAndDrinks => 'Food & Drinks',
            self::Electronics => 'Electronics',
            self::Beauty => 'Beauty',
            self::Groceries => 'Groceries',
            self::HomeAndLiving => 'Home & Living',
            self::Other => 'Other',
        };
    }
}
