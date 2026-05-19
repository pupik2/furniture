<?php
/**
 * Plugin Name: Furniture Shop Orders
 * Description: Сервисный слой заказов и складского учета для магазина мебели.
 * Version: 1.0.1
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FS_ORDERS_PLUGIN_PATH', plugin_dir_path(__FILE__));

add_action('plugins_loaded', function () {
    if (
        !class_exists('DiscountCalculator') ||
        !class_exists('NoDiscountStrategy') ||
        !class_exists('SetDiscountStrategy')
    ) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__(
                'Furniture Shop Orders requires Furniture Shop Discounts plugin to be activated first.',
                'furniture-shop'
            );
            echo '</p></div>';
        });

        return;
    }

    require_once FS_ORDERS_PLUGIN_PATH . 'includes/class-inventory-service.php';
    require_once FS_ORDERS_PLUGIN_PATH . 'includes/class-order-service.php';
});