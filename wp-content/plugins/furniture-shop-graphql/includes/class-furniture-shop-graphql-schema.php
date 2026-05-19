<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_GraphQL_Schema
{
    public static function register_types(): void
    {
        self::register_product_type();
        self::register_furniture_set_item_type();
        self::register_furniture_set_type();
        self::register_root_queries();
    }

    private static function register_product_type(): void
    {
        register_graphql_object_type('FurnitureProduct', [
            'description' => 'Furniture product.',
            'fields' => [
                'id' => [
                    'type' => 'Int',
                    'resolve' => function ($product) {
                        return isset($product['id']) ? (int) $product['id'] : null;
                    },
                ],
                'name' => [
                    'type' => 'String',
                    'resolve' => function ($product) {
                        return isset($product['name']) ? (string) $product['name'] : '';
                    },
                ],
                'description' => [
                    'type' => 'String',
                    'resolve' => function ($product) {
                        return isset($product['description']) ? (string) $product['description'] : '';
                    },
                ],
                'price' => [
                    'type' => 'Float',
                    'resolve' => function ($product) {
                        return isset($product['price']) ? (float) $product['price'] : 0.00;
                    },
                ],
                'style' => [
                    'type' => 'String',
                    'resolve' => function ($product) {
                        return isset($product['style']) ? (string) $product['style'] : '';
                    },
                ],
                'category' => [
                    'type' => 'String',
                    'resolve' => function ($product) {
                        return isset($product['category']) ? (string) $product['category'] : '';
                    },
                ],
                'stockQuantity' => [
                    'type' => 'Int',
                    'resolve' => function ($product) {
                        return isset($product['stock_quantity']) ? (int) $product['stock_quantity'] : 0;
                    },
                ],
                'isInStock' => [
                    'type' => 'Boolean',
                    'resolve' => function ($product) {
                        return isset($product['stock_quantity']) && (int) $product['stock_quantity'] > 0;
                    },
                ],
            ],
        ]);
    }

    private static function register_furniture_set_item_type(): void
    {
        register_graphql_object_type('FurnitureSetItem', [
            'description' => 'Furniture set item.',
            'fields' => [
                'setId' => [
                    'type' => 'Int',
                    'resolve' => function ($item) {
                        return isset($item['set_id']) ? (int) $item['set_id'] : null;
                    },
                ],
                'productId' => [
                    'type' => 'Int',
                    'resolve' => function ($item) {
                        return isset($item['product_id']) ? (int) $item['product_id'] : null;
                    },
                ],
                'quantity' => [
                    'type' => 'Int',
                    'resolve' => function ($item) {
                        return isset($item['quantity']) ? (int) $item['quantity'] : 1;
                    },
                ],
                'product' => [
                    'type' => 'FurnitureProduct',
                    'resolve' => function ($item) {
                        global $wpdb;

                        if (empty($item['product_id'])) {
                            return null;
                        }

                        $productsTable = $wpdb->prefix . 'fs_products';

                        if (!self::table_exists($productsTable)) {
                            return null;
                        }

                        $product = $wpdb->get_row(
                            $wpdb->prepare(
                                "SELECT id, name, description, price, style, category, stock_quantity
                                 FROM {$productsTable}
                                 WHERE id = %d",
                                (int) $item['product_id']
                            ),
                            ARRAY_A
                        );

                        return $product ?: null;
                    },
                ],
            ],
        ]);
    }

    private static function register_furniture_set_type(): void
    {
        register_graphql_object_type('FurnitureSet', [
            'description' => 'Furniture set.',
            'fields' => [
                'id' => [
                    'type' => 'Int',
                    'resolve' => function ($set) {
                        return isset($set['id']) ? (int) $set['id'] : null;
                    },
                ],
                'name' => [
                    'type' => 'String',
                    'resolve' => function ($set) {
                        return isset($set['name']) ? (string) $set['name'] : '';
                    },
                ],
                'description' => [
                    'type' => 'String',
                    'resolve' => function ($set) {
                        return isset($set['description']) ? (string) $set['description'] : '';
                    },
                ],
                'discountPercent' => [
                    'type' => 'Float',
                    'resolve' => function ($set) {
                        return isset($set['discount_percent']) ? (float) $set['discount_percent'] : 0.00;
                    },
                ],
                'items' => [
                    'type' => ['list_of' => 'FurnitureSetItem'],
                    'resolve' => function ($set) {
                        global $wpdb;

                        if (empty($set['id'])) {
                            return [];
                        }

                        $setItemsTable = $wpdb->prefix . 'fs_set_items';

                        if (!self::table_exists($setItemsTable)) {
                            return [];
                        }

                        $items = $wpdb->get_results(
                            $wpdb->prepare(
                                "SELECT set_id, product_id, quantity
                                 FROM {$setItemsTable}
                                 WHERE set_id = %d
                                 ORDER BY id ASC",
                                (int) $set['id']
                            ),
                            ARRAY_A
                        );

                        return $items ?: [];
                    },
                ],
                'totalOriginalPrice' => [
                    'type' => 'Float',
                    'resolve' => function ($set) {
                        return self::calculate_set_original_price((int) ($set['id'] ?? 0));
                    },
                ],
                'totalDiscountAmount' => [
                    'type' => 'Float',
                    'resolve' => function ($set) {
                        $original = self::calculate_set_original_price((int) ($set['id'] ?? 0));
                        $discountPercent = isset($set['discount_percent']) ? (float) $set['discount_percent'] : 0.00;

                        return round($original * ($discountPercent / 100), 2);
                    },
                ],
                'totalFinalPrice' => [
                    'type' => 'Float',
                    'resolve' => function ($set) {
                        $original = self::calculate_set_original_price((int) ($set['id'] ?? 0));
                        $discountPercent = isset($set['discount_percent']) ? (float) $set['discount_percent'] : 0.00;
                        $discount = $original * ($discountPercent / 100);

                        return round($original - $discount, 2);
                    },
                ],
                'isAvailable' => [
                    'type' => 'Boolean',
                    'resolve' => function ($set) {
                        return self::is_set_available((int) ($set['id'] ?? 0));
                    },
                ],
            ],
        ]);
    }

    private static function register_root_queries(): void
    {
        register_graphql_field('RootQuery', 'furnitureProducts', [
            'type' => ['list_of' => 'FurnitureProduct'],
            'description' => 'Furniture products.',
            'args' => [
                'limit' => [
                    'type' => 'Int',
                ],
                'category' => [
                    'type' => 'String',
                ],
                'style' => [
                    'type' => 'String',
                ],
                'onlyInStock' => [
                    'type' => 'Boolean',
                ],
            ],
            'resolve' => function ($root, array $args) {
                return self::get_products($args);
            },
        ]);

        register_graphql_field('RootQuery', 'furnitureSets', [
            'type' => ['list_of' => 'FurnitureSet'],
            'description' => 'Furniture sets.',
            'args' => [
                'limit' => [
                    'type' => 'Int',
                ],
                'onlyAvailable' => [
                    'type' => 'Boolean',
                ],
            ],
            'resolve' => function ($root, array $args) {
                return self::get_furniture_sets($args);
            },
        ]);

        register_graphql_field('RootQuery', 'productStock', [
            'type' => 'Int',
            'description' => 'Product stock.',
            'args' => [
                'productId' => [
                    'type' => ['non_null' => 'Int'],
                ],
            ],
            'resolve' => function ($root, array $args) {
                $product = self::get_product_by_id((int) $args['productId']);
                return $product ? (int) $product['stock_quantity'] : null;
            },
        ]);
    }

    private static function get_products(array $args = []): array
    {
        global $wpdb;

        $productsTable = $wpdb->prefix . 'fs_products';

        if (!self::table_exists($productsTable)) {
            error_log('[Furniture Shop GraphQL] Table not found: ' . $productsTable);
            return [];
        }

        $where = ['1=1'];
        $params = [];

        if (!empty($args['category'])) {
            $where[] = 'category = %s';
            $params[] = sanitize_text_field($args['category']);
        }

        if (!empty($args['style'])) {
            $where[] = 'style = %s';
            $params[] = sanitize_text_field($args['style']);
        }

        if (!empty($args['onlyInStock'])) {
            $where[] = 'stock_quantity > 0';
        }

        $limit = isset($args['limit']) ? max(1, min((int) $args['limit'], 100)) : 24;

        $sql = "
            SELECT id, name, description, price, style, category, stock_quantity
            FROM {$productsTable}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY id DESC
            LIMIT %d
        ";

        $params[] = $limit;

        $preparedSql = $wpdb->prepare($sql, $params);
        $products = $wpdb->get_results($preparedSql, ARRAY_A);

        if ($wpdb->last_error) {
            error_log('[Furniture Shop GraphQL] Products SQL error: ' . $wpdb->last_error);
            return [];
        }

        return $products ?: [];
    }

    private static function get_furniture_sets(array $args = []): array
    {
        global $wpdb;

        $setsTable = $wpdb->prefix . 'fs_furniture_sets';

        if (!self::table_exists($setsTable)) {
            error_log('[Furniture Shop GraphQL] Table not found: ' . $setsTable);
            return [];
        }

        $limit = isset($args['limit']) ? max(1, min((int) $args['limit'], 100)) : 12;

        $sets = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, name, description, discount_percent
                 FROM {$setsTable}
                 ORDER BY id DESC
                 LIMIT %d",
                $limit
            ),
            ARRAY_A
        );

        if ($wpdb->last_error) {
            error_log('[Furniture Shop GraphQL] Sets SQL error: ' . $wpdb->last_error);
            return [];
        }

        if (!$sets) {
            return [];
        }

        if (!empty($args['onlyAvailable'])) {
            $sets = array_values(array_filter($sets, function ($set) {
                return self::is_set_available((int) $set['id']);
            }));
        }

        return $sets;
    }

    private static function get_product_by_id(int $productId): ?array
    {
        global $wpdb;

        $productsTable = $wpdb->prefix . 'fs_products';

        if (!self::table_exists($productsTable)) {
            return null;
        }

        $product = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, name, description, price, style, category, stock_quantity
                 FROM {$productsTable}
                 WHERE id = %d",
                $productId
            ),
            ARRAY_A
        );

        return $product ?: null;
    }

    private static function calculate_set_original_price(int $setId): float
    {
        global $wpdb;

        if ($setId <= 0) {
            return 0.00;
        }

        $productsTable = $wpdb->prefix . 'fs_products';
        $setItemsTable = $wpdb->prefix . 'fs_set_items';

        if (!self::table_exists($productsTable) || !self::table_exists($setItemsTable)) {
            return 0.00;
        }

        $total = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT SUM(p.price * si.quantity)
                 FROM {$setItemsTable} si
                 INNER JOIN {$productsTable} p ON p.id = si.product_id
                 WHERE si.set_id = %d",
                $setId
            )
        );

        return round((float) $total, 2);
    }

    private static function is_set_available(int $setId): bool
    {
        global $wpdb;

        if ($setId <= 0) {
            return false;
        }

        $productsTable = $wpdb->prefix . 'fs_products';
        $setItemsTable = $wpdb->prefix . 'fs_set_items';

        if (!self::table_exists($productsTable) || !self::table_exists($setItemsTable)) {
            return false;
        }

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*)
                 FROM {$setItemsTable} si
                 INNER JOIN {$productsTable} p ON p.id = si.product_id
                 WHERE si.set_id = %d
                   AND p.stock_quantity < si.quantity",
                $setId
            )
        );

        return (int) $count === 0;
    }

    private static function table_exists(string $tableName): bool
    {
        global $wpdb;

        $found = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $tableName
            )
        );

        return $found === $tableName;
    }
}