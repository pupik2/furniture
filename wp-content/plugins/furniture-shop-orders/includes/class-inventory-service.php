<?php

if (!defined('ABSPATH')) {
    exit;
}

class InventoryService
{
    private wpdb $wpdb;

    private string $productsTable;
    private string $transactionsTable;

    public function __construct(?wpdb $wpdbInstance = null)
    {
        global $wpdb;

        $this->wpdb = $wpdbInstance ?: $wpdb;

        $this->productsTable = $this->wpdb->prefix . 'fs_products';
        $this->transactionsTable = $this->wpdb->prefix . 'fs_inventory_transactions';
    }

    public function processStock(
        int $productId,
        int $quantity,
        string $type,
        ?int $orderId = null
    ): void {
        if ($productId <= 0) {
            throw new InvalidArgumentException('Invalid product ID.');
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        if (!in_array($type, ['income', 'expense'], true)) {
            throw new InvalidArgumentException('Invalid inventory transaction type.');
        }

        $product = $this->getProduct($productId);

        if (!$product) {
            throw new RuntimeException('Product not found.');
        }

        $currentStock = (int) $product['stock_quantity'];

        if ($type === 'expense') {
            if ($currentStock < $quantity) {
                throw new RuntimeException(
                    sprintf(
                        'Not enough stock for product ID %d. Available: %d, requested: %d.',
                        $productId,
                        $currentStock,
                        $quantity
                    )
                );
            }

            $newStock = $currentStock - $quantity;
        } else {
            $newStock = $currentStock + $quantity;
        }

        $this->updateProductStock($productId, $newStock);

        $this->createInventoryTransaction(
            productId: $productId,
            quantity: $quantity,
            type: $type,
            orderId: $orderId
        );
    }

    private function getProduct(int $productId): ?array
    {
        $product = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT id, stock_quantity
                 FROM {$this->productsTable}
                 WHERE id = %d",
                $productId
            ),
            ARRAY_A
        );

        return $product ?: null;
    }

    private function updateProductStock(int $productId, int $newStock): void
    {
        $updated = $this->wpdb->update(
            $this->productsTable,
            [
                'stock_quantity' => $newStock,
            ],
            [
                'id' => $productId,
            ],
            [
                '%d',
            ],
            [
                '%d',
            ]
        );

        if ($updated === false) {
            throw new RuntimeException('Failed to update product stock.');
        }
    }

    private function createInventoryTransaction(
        int $productId,
        int $quantity,
        string $type,
        ?int $orderId = null
    ): void {
        $data = [
            'product_id' => $productId,
            'order_id'   => $orderId,
            'quantity'   => $quantity,
            'type'       => $type,
            'created_at' => current_time('mysql'),
        ];

        $format = [
            '%d',
            '%d',
            '%d',
            '%s',
            '%s',
        ];

        if ($orderId === null) {
            $data['order_id'] = null;
            $format[1] = null;
        }

        $inserted = $this->wpdb->insert(
            $this->transactionsTable,
            $data,
            $format
        );

        if ($inserted === false) {
            throw new RuntimeException('Failed to create inventory transaction.');
        }
    }
}