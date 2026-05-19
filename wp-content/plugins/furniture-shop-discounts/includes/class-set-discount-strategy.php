<?php

if (!defined('ABSPATH')) {
    exit;
}

class SetDiscountStrategy implements DiscountStrategy
{
    private float $discountPercent;

    public function __construct(float $discountPercent)
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException(
                'Discount percent must be between 0 and 100.'
            );
        }

        $this->discountPercent = $discountPercent;
    }

    public function calculate(array $orderItem): float
    {
        $setId = $orderItem['set_id'] ?? null;

        if ($setId === null) {
            return 0.00;
        }

        $price = isset($orderItem['price'])
            ? (float) $orderItem['price']
            : 0.00;

        $quantity = isset($orderItem['quantity'])
            ? (int) $orderItem['quantity']
            : 1;

        if ($price <= 0 || $quantity <= 0) {
            return 0.00;
        }

        $subtotal = $price * $quantity;
        $discount = $subtotal * ($this->discountPercent / 100);

        return round($discount, 2);
    }
}