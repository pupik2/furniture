<?php
/**
 * Plugin Name: Furniture Shop GraphQL API
 * Description: WPGraphQL API для кастомных таблиц магазина мебели.
 * Version: 1.0.5
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FS_GRAPHQL_PLUGIN_PATH', plugin_dir_path(__FILE__));

require_once FS_GRAPHQL_PLUGIN_PATH . 'includes/class-furniture-shop-graphql-schema.php';

$checkout_mutation_file = FS_GRAPHQL_PLUGIN_PATH . 'includes/class-create-furniture-checkout-order-mutation.php';

if (file_exists($checkout_mutation_file)) {
    require_once $checkout_mutation_file;
}

add_action('graphql_register_types', function () {
    if (!function_exists('register_graphql_object_type')) {
        return;
    }

    if (!function_exists('register_graphql_field')) {
        return;
    }

    if (class_exists('FS_GraphQL_Schema')) {
        FS_GraphQL_Schema::register_types();
    }

    if (
        class_exists('FS_Create_Furniture_Checkout_Order_Mutation') &&
        class_exists('OrderService') &&
        class_exists('InventoryService')
    ) {
        FS_Create_Furniture_Checkout_Order_Mutation::register();
    }
});