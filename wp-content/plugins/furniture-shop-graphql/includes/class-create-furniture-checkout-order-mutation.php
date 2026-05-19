<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Create_Furniture_Checkout_Order_Mutation
{
    public static function register(): void
    {
        self::register_input_types();
        self::register_mutation();
    }

    private static function register_input_types(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type('FurnitureCheckoutItemInput', [
            'description' => 'Furniture checkout item input.',
            'fields' => [
                'productId' => [
                    'type' => ['non_null' => 'Int'],
                ],
                'quantity' => [
                    'type' => ['non_null' => 'Int'],
                ],
                'setId' => [
                    'type' => 'Int',
                ],
            ],
        ]);
    }

    private static function register_mutation(): void
    {
        register_graphql_mutation('createFurnitureCheckoutOrder', [
            'description' => 'Create furniture order with customer data.',

            'inputFields' => [
                'name' => [
                    'type' => ['non_null' => 'String'],
                ],
                'email' => [
                    'type' => ['non_null' => 'String'],
                ],
                'phone' => [
                    'type' => ['non_null' => 'String'],
                ],
                'address' => [
                    'type' => ['non_null' => 'String'],
                ],
                'comment' => [
                    'type' => 'String',
                ],
                'items' => [
                    'type' => ['non_null' => ['list_of' => ['non_null' => 'FurnitureCheckoutItemInput']]],
                ],
            ],

            'outputFields' => [
                'orderId' => [
                    'type' => 'Int',
                    'resolve' => function (array $payload) {
                        return $payload['orderId'] ?? null;
                    },
                ],
                'status' => [
                    'type' => 'String',
                    'resolve' => function (array $payload) {
                        return $payload['status'] ?? 'ERROR';
                    },
                ],
                'message' => [
                    'type' => 'String',
                    'resolve' => function (array $payload) {
                        return $payload['message'] ?? '';
                    },
                ],
            ],

            'mutateAndGetPayload' => function (array $input) {
                try {
                    if (!class_exists('InventoryService') || !class_exists('OrderService')) {
                        throw new RuntimeException('Order service is not available.');
                    }

                    $name = sanitize_text_field($input['name'] ?? '');
                    $email = sanitize_email($input['email'] ?? '');
                    $phone = sanitize_text_field($input['phone'] ?? '');
                    $address = sanitize_textarea_field($input['address'] ?? '');
                    $comment = sanitize_textarea_field($input['comment'] ?? '');

                    if ($name === '') {
                        throw new InvalidArgumentException('Name is required.');
                    }

                    if (!is_email($email)) {
                        throw new InvalidArgumentException('Valid email is required.');
                    }

                    if ($phone === '') {
                        throw new InvalidArgumentException('Phone is required.');
                    }

                    if ($address === '') {
                        throw new InvalidArgumentException('Address is required.');
                    }

                    if (empty($input['items']) || !is_array($input['items'])) {
                        throw new InvalidArgumentException('Cart is empty.');
                    }

                    $clientId = self::create_or_get_client($name, $email, $phone, $address);
                    $cartItems = self::map_items($input['items']);

                    $inventoryService = new InventoryService();
                    $orderService = new OrderService($inventoryService);

                    $orderId = $orderService->createOrder($clientId, $cartItems);

                    if ($comment !== '') {
                        self::save_order_comment($orderId, $comment);
                    }

                    return [
                        'orderId' => $orderId,
                        'status'  => 'SUCCESS',
                        'message' => 'Order created successfully.',
                    ];
                } catch (Throwable $exception) {
                    error_log('[createFurnitureCheckoutOrder] ' . $exception->getMessage());

                    return [
                        'orderId' => null,
                        'status'  => 'ERROR',
                        'message' => $exception->getMessage(),
                    ];
                }
            },
        ]);
    }

    private static function create_or_get_client(
        string $name,
        string $email,
        string $phone,
        string $address
    ): int {
        global $wpdb;

        $usersTable = $wpdb->users;
        $clientsTable = $wpdb->prefix . 'fs_clients';

        $user = get_user_by('email', $email);

        if ($user) {
            $userId = (int) $user->ID;
        } else {
            $usernameBase = sanitize_user(current(explode('@', $email)), true);
            $username = $usernameBase;
            $counter = 1;

            while (username_exists($username)) {
                $username = $usernameBase . $counter;
                $counter++;
            }

            $password = wp_generate_password(20, true);

            $userId = wp_create_user($username, $password, $email);

            if (is_wp_error($userId)) {
                throw new RuntimeException($userId->get_error_message());
            }

            wp_update_user([
                'ID'           => $userId,
                'display_name' => $name,
                'first_name'   => $name,
            ]);
        }

        $clientId = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$clientsTable} WHERE user_id = %d LIMIT 1",
                $userId
            )
        );

        if ($clientId) {
            $wpdb->update(
                $clientsTable,
                [
                    'phone'   => $phone,
                    'address' => $address,
                ],
                [
                    'id' => (int) $clientId,
                ],
                [
                    '%s',
                    '%s',
                ],
                [
                    '%d',
                ]
            );

            return (int) $clientId;
        }

        $inserted = $wpdb->insert(
            $clientsTable,
            [
                'user_id' => $userId,
                'phone'   => $phone,
                'address' => $address,
            ],
            [
                '%d',
                '%s',
                '%s',
            ]
        );

        if ($inserted === false) {
            throw new RuntimeException('Failed to create client.');
        }

        return (int) $wpdb->insert_id;
    }

    private static function map_items(array $items): array
    {
        $cartItems = [];

        foreach ($items as $item) {
            $productId = isset($item['productId']) ? (int) $item['productId'] : 0;
            $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 0;

            $setId = array_key_exists('setId', $item) && $item['setId'] !== null
                ? (int) $item['setId']
                : null;

            if ($productId <= 0) {
                throw new InvalidArgumentException('Invalid productId.');
            }

            if ($quantity <= 0) {
                throw new InvalidArgumentException('Invalid quantity.');
            }

            if ($setId !== null && $setId <= 0) {
                throw new InvalidArgumentException('Invalid setId.');
            }

            $cartItems[] = [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'set_id'     => $setId,
            ];
        }

        return $cartItems;
    }

    private static function save_order_comment(int $orderId, string $comment): void
    {
        /*
         * Сейчас в fs_orders нет поля comment.
         * Поэтому пока сохраняем комментарий в error_log.
         * Если хочешь хранить комментарий в БД, добавим поле customer_comment в fs_orders.
         */
        error_log('[Furniture Order Comment #' . $orderId . '] ' . $comment);
    }
}