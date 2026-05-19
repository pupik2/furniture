<?php

if (!defined('ABSPATH')) {
    exit;
}

interface DiscountStrategy
{
    /**
     * Рассчитывает сумму скидки для позиции заказа.
     *
     * Ожидаемый формат $orderItem:
     *
     * [
     *     'product_id' => int,
     *     'set_id'    => int|null,
     *     'quantity'  => int,
     *     'price'     => float
     * ]
     */
    public function calculate(array $orderItem): float;
}