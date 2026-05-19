<?php

if (!defined('ABSPATH')) {
    exit;
}

class OrderService
{
    private wpdb $wpdb;

    private InventoryService $inventoryService;

    private string $ordersTable;
    private string $orderItemsTable;
    private string $productsTable;
    private string $setsTable;

    public function __construct(
        InventoryService $inventoryService,
        ?wpdb $wpdbInstance = null
    ) {
        global $wpdb;

        $this->wpdb = $wpdbInstance ?: $wpdb;
        $this->inventoryService = $inventoryService;

        $this->ordersTable = $this->wpdb->prefix . 'fs_orders';
        $this->orderItemsTable = $this->wpdb->prefix . 'fs_order_items';
        $this->productsTable = $this->wpdb->prefix . 'fs_products';
        $this->setsTable = $this->wpdb->prefix . 'fs_furniture_sets';
    }

    public function createOrder(int $clientId, array $cartItems): int
    {
        if ($clientId <= 0) {
            throw new InvalidArgumentException('Invalid client ID.');
        }

        if (empty($cartItems)) {
            throw new InvalidArgumentException('Cart is empty.');
        }

        try {
            $this->beginTransaction();

            $orderId = $this->createEmptyOrder($clientId);

            $totalAmount = 0.00;

            foreach ($cartItems as $cartItem) {
                $preparedItem = $this->prepareOrderItem($cartItem);

                $discountCalculator = $this->makeDiscountCalculator(
                    $preparedItem['set_id']
                );

                $discountAmount = $discountCalculator->calculateDiscount($preparedItem);
                $finalPrice = $discountCalculator->calculateFinalPrice($preparedItem);

                $this->createOrderItem(
                    orderId: $orderId,
                    productId: $preparedItem['product_id'],
                    setId: $preparedItem['set_id'],
                    quantity: $preparedItem['quantity'],
                    price: $finalPrice,
                    discountAmount: $discountAmount
                );

                $this->inventoryService->processStock(
                    productId: $preparedItem['product_id'],
                    quantity: $preparedItem['quantity'],
                    type: 'expense',
                    orderId: $orderId
                );

                $totalAmount += $finalPrice;
            }

            $this->updateOrderTotal($orderId, $totalAmount);

            $this->commit();

            return $orderId;
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    private function createEmptyOrder(int $clientId): int
    {
        $inserted = $this->wpdb->insert(
            $this->ordersTable,
            [
                'client_id'    => $clientId,
                'order_date'   => current_time('mysql'),
                'status'       => 'new',
                'total_amount' => 0.00,
            ],
            [
                '%d',
                '%s',
                '%s',
                '%f',
            ]
        );

        if ($inserted === false) {
            throw new RuntimeException('Failed to create order.');
        }

        return (int) $this->wpdb->insert_id;
    }

    private function prepareOrderItem(array $cartItem): array
    {
        $productId = isset($cartItem['product_id'])
            ? (int) $cartItem['product_id']
            : 0;

        $quantity = isset($cartItem['quantity'])
            ? (int) $cartItem['quantity']
            : 1;

        $setId = isset($cartItem['set_id']) && $cartItem['set_id'] !== null
            ? (int) $cartItem['set_id']
            : null;

        if ($productId <= 0) {
            throw new InvalidArgumentException('Invalid product ID in cart item.');
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Invalid quantity in cart item.');
        }

        if ($setId !== null && $setId <= 0) {
            throw new InvalidArgumentException('Invalid set ID in cart item.');
        }

        $product = $this->getProductById($productId);

        if (!$product) {
            throw new RuntimeException("Product ID {$productId} not found.");
        }

        return [
            'product_id' => $productId,
            'set_id'     => $setId,
            'quantity'   => $quantity,
            'price'      => (float) $product['price'],
        ];
    }

    private function getProductById(int $productId): ?array
    {
        $product = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT id, price, stock_quantity
                 FROM {$this->productsTable}
                 WHERE id = %d",
                $productId
            ),
            ARRAY_A
        );

        return $product ?: null;
    }

    private function makeDiscountCalculator(?int $setId): DiscountCalculator
    {
        if ($setId === null) {
            return new DiscountCalculator(new NoDiscountStrategy());
        }

        $discountPercent = $this->getSetDiscountPercent($setId);

        return new DiscountCalculator(
            new SetDiscountStrategy($discountPercent)
        );
    }

    private function getSetDiscountPercent(int $setId): float
    {
        $discountPercent = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT discount_percent
                 FROM {$this->setsTable}
                 WHERE id = %d",
                $setId
            )
        );

        if ($discountPercent === null) {
            throw new RuntimeException("Furniture set ID {$setId} not found.");
        }

        return (float) $discountPercent;
    }

    private function createOrderItem(
        int $orderId,
        int $productId,
        ?int $setId,
        int $quantity,
        float $price,
        float $discountAmount
    ): void {
        $data = [
            'order_id'        => $orderId,
            'product_id'      => $productId,
            'set_id'          => $setId,
            'quantity'        => $quantity,
            'price'           => $price,
            'discount_amount' => $discountAmount,
        ];

        $format = [
            '%d',
            '%d',
            '%d',
            '%d',
            '%f',
            '%f',
        ];

        if ($setId === null) {
            $data['set_id'] = null;
            $format[2] = null;
        }

        $inserted = $this->wpdb->insert(
            $this->orderItemsTable,
            $data,
            $format
        );

        if ($inserted === false) {
            throw new RuntimeException('Failed to create order item.');
        }
    }

    private function updateOrderTotal(int $orderId, float $totalAmount): void
    {
        $updated = $this->wpdb->update(
            $this->ordersTable,
            [
                'total_amount' => round($totalAmount, 2),
            ],
            [
                'id' => $orderId,
            ],
            [
                '%f',
            ],
            [
                '%d',
            ]
        );

        if ($updated === false) {
            throw new RuntimeException('Failed to update order total.');
        }
    }

    private function beginTransaction(): void
    {
        $this->wpdb->query('START TRANSACTION');
    }

    private function commit(): void
    {
        $this->wpdb->query('COMMIT');
    }

    private function rollback(): void
    {
        $this->wpdb->query('ROLLBACK');
    }
}