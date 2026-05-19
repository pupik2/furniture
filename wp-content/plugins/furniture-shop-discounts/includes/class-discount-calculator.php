<?php

if (!defined('ABSPATH')) {
    exit;
}

class DiscountCalculator
{
    private DiscountStrategy $strategy;

    public function __construct(DiscountStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    public function setStrategy(DiscountStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    public function calculateDiscount(array $orderItem): float
    {
        return $this->strategy->calculate($orderItem);
    }

    public function calculateFinalPrice(array $orderItem): float
    {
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
        $discount = $this->calculateDiscount($orderItem);

        return round($subtotal - $discount, 2);
    }
}