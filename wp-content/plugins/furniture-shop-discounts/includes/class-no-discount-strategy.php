<?php

if (!defined('ABSPATH')) {
    exit;
}

class NoDiscountStrategy implements DiscountStrategy
{
    public function calculate(array $orderItem): float
    {
        return 0.00;
    }
}