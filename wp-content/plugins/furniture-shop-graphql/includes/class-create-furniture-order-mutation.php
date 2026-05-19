<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Create_Furniture_Order_Mutation
{
    public static function register(): void
    {
        self::register_input_type();
        self::register_mutation();
    }

    private static function register_input_type(): void
    {
        register_graphql_input_type('FurnitureOrderItemInput', [
            'description' => __('Furniture order item input.', 'furniture-shop'),
            'fields' => [
                'productId' => [
                    'type' => ['non_null' => 'Int'],
                    'description' => __('Product ID.', 'furniture-shop'),
                ],
                'quantity' => [
                    'type' => ['non_null' => 'Int'],
                    'description' => __('Product quantity.', 'furniture-shop'),
                ],
                'setId' => [
                    'type' => 'Int',
                    'description' => __('Optional furniture set ID. Used to activate SetDiscountStrategy.', 'furniture-shop'),
                ],
            ],
        ]);
    }

    private static function register_mutation(): void
    {
        register_graphql_mutation('createFurnitureOrder', [
            'description' => __('Create furniture order from custom furniture shop tables.', 'furniture-shop'),

            'inputFields' => [
                'clientId' => [
                    'type' => ['non_null' => 'Int'],
                    'description' => __('Client ID from fs_clients table.', 'furniture-shop'),
                ],
                'items' => [
                    'type' => ['non_null' => ['list_of' => ['non_null' => 'FurnitureOrderItemInput']]],
                    'description' => __('Order items.', 'furniture-shop'),
                ],
            ],

            'outputFields' => [
                'orderId' => [
                    'type' => 'Int',
                    'description' => __('Created order ID.', 'furniture-shop'),
                    'resolve' => function (array $payload) {
                        return $payload['orderId'] ?? null;
                    },
                ],
                'status' => [
                    'type' => 'String',
                    'description' => __('Operation status: SUCCESS or ERROR.', 'furniture-shop'),
                    'resolve' => function (array $payload) {
                        return $payload['status'] ?? 'ERROR';
                    },
                ],
                'message' => [
                    'type' => 'String',
                    'description' => __('Operation message.', 'furniture-shop'),
                    'resolve' => function (array $payload) {
                        return $payload['message'] ?? '';
                    },
                ],
            ],

            'mutateAndGetPayload' => function (array $input) {
                try {
                    $clientId = isset($input['clientId'])
                        ? (int) $input['clientId']
                        : 0;

                    if ($clientId <= 0) {
                        throw new InvalidArgumentException('Invalid clientId.');
                    }

                    if (empty($input['items']) || !is_array($input['items'])) {
                        throw new InvalidArgumentException('Order items are required.');
                    }

                    $cartItems = self::map_graphql_items_to_cart_items($input['items']);

                    /*
                     * Важно:
                     * OrderService ожидает формат:
                     *
                     * [
                     *   [
                     *     'product_id' => 1,
                     *     'quantity'   => 2,
                     *     'set_id'     => null|3
                     *   ]
                     * ]
                     *
                     * Именно set_id дальше попадет в OrderService,
                     * а OrderService выберет SetDiscountStrategy,
                     * если set_id !== null.
                     */
                    $inventoryService = new InventoryService();
                    $orderService = new OrderService($inventoryService);

                    $orderId = $orderService->createOrder($clientId, $cartItems);

                    return [
                        'orderId' => $orderId,
                        'status'  => 'SUCCESS',
                        'message' => 'Order created successfully.',
                    ];
                } catch (Throwable $exception) {
                    error_log('[createFurnitureOrder] ' . $exception->getMessage());

                    return [
                        'orderId' => null,
                        'status'  => 'ERROR',
                        'message' => $exception->getMessage(),
                    ];
                }
            },
        ]);
    }

    private static function map_graphql_items_to_cart_items(array $items): array
    {
        $cartItems = [];

        foreach ($items as $item) {
            $productId = isset($item['productId'])
                ? (int) $item['productId']
                : 0;

            $quantity = isset($item['quantity'])
                ? (int) $item['quantity']
                : 0;

            $setId = array_key_exists('setId', $item) && $item['setId'] !== null
                ? (int) $item['setId']
                : null;

            if ($productId <= 0) {
                throw new InvalidArgumentException('Invalid productId in order item.');
            }

            if ($quantity <= 0) {
                throw new InvalidArgumentException('Invalid quantity in order item.');
            }

            if ($setId !== null && $setId <= 0) {
                throw new InvalidArgumentException('Invalid setId in order item.');
            }

            $cartItems[] = [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'set_id'     => $setId,
            ];
        }

        return $cartItems;
    }
}