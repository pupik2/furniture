<?php
/**
 * Plugin Name: Furniture Shop Admin
 * Description: Админ-панель для управления товарами, комплектами, заказами и складом магазина мебели.
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FS_ADMIN_PLUGIN_PATH', plugin_dir_path(__FILE__));

require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-admin-page.php';
require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-admin-menu.php';
require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-products-admin-page.php';
require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-sets-admin-page.php';
require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-orders-admin-page.php';
require_once FS_ADMIN_PLUGIN_PATH . 'includes/class-fs-inventory-admin-page.php';

add_action('plugins_loaded', function () {
    new FS_Admin_Menu();
});