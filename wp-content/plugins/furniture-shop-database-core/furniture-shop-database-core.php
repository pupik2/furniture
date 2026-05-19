<?php
/**
 * Plugin Name: Furniture Shop Database Core
 * Description: Создание кастомных таблиц БД для интернет-магазина мебели.
 * Version: 1.1.1
 */

if (!defined('ABSPATH')) {
    exit;
}

function fs_database_install()
{
    global $wpdb;

    if (!isset($wpdb)) {
        return;
    }

    $charset_collate = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $prefix = $wpdb->prefix . 'fs_';

    $sql_products = "CREATE TABLE {$prefix}products (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(120) NOT NULL,
        description text NULL,
        price decimal(10,2) NOT NULL DEFAULT 0.00,
        style varchar(50) NULL,
        category varchar(50) NULL,
        stock_quantity int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY category (category),
        KEY style (style),
        KEY stock_quantity (stock_quantity)
    ) $charset_collate;";

    $sql_furniture_sets = "CREATE TABLE {$prefix}furniture_sets (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(120) NOT NULL,
        description text NULL,
        discount_percent decimal(5,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $sql_set_items = "CREATE TABLE {$prefix}set_items (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        set_id bigint(20) unsigned NOT NULL,
        product_id bigint(20) unsigned NOT NULL,
        quantity int(11) NOT NULL DEFAULT 1,
        PRIMARY KEY  (id),
        KEY set_id (set_id),
        KEY product_id (product_id)
    ) $charset_collate;";

    $sql_clients = "CREATE TABLE {$prefix}clients (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        address varchar(255) NULL,
        phone varchar(30) NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id)
    ) $charset_collate;";

    $sql_orders = "CREATE TABLE {$prefix}orders (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        client_id bigint(20) unsigned NOT NULL,
        order_date datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status varchar(30) NOT NULL DEFAULT 'new',
        total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY  (id),
        KEY client_id (client_id),
        KEY status (status),
        KEY order_date (order_date)
    ) $charset_collate;";

    $sql_order_items = "CREATE TABLE {$prefix}order_items (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint(20) unsigned NOT NULL,
        product_id bigint(20) unsigned NOT NULL,
        set_id bigint(20) unsigned NULL,
        quantity int(11) NOT NULL DEFAULT 1,
        price decimal(10,2) NOT NULL DEFAULT 0.00,
        discount_amount decimal(10,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY  (id),
        KEY order_id (order_id),
        KEY product_id (product_id),
        KEY set_id (set_id)
    ) $charset_collate;";

    $sql_payments = "CREATE TABLE {$prefix}payments (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint(20) unsigned NOT NULL,
        payment_method varchar(30) NULL,
        amount decimal(10,2) NOT NULL DEFAULT 0.00,
        status varchar(30) NULL,
        PRIMARY KEY  (id),
        KEY order_id (order_id),
        KEY status (status)
    ) $charset_collate;";

    $sql_delivery = "CREATE TABLE {$prefix}delivery (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint(20) unsigned NOT NULL,
        delivery_method varchar(30) NULL,
        address varchar(255) NULL,
        delivery_cost decimal(10,2) NOT NULL DEFAULT 0.00,
        tracking_number varchar(60) NULL,
        PRIMARY KEY  (id),
        KEY order_id (order_id),
        KEY tracking_number (tracking_number)
    ) $charset_collate;";

    $sql_notifications = "CREATE TABLE {$prefix}notifications (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        message text NULL,
        type varchar(30) NULL,
        is_read tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY is_read (is_read),
        KEY type (type)
    ) $charset_collate;";

    $sql_inventory_transactions = "CREATE TABLE {$prefix}inventory_transactions (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        product_id bigint(20) unsigned NOT NULL,
        order_id bigint(20) unsigned NULL,
        quantity int(11) NOT NULL,
        type varchar(20) NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY product_id (product_id),
        KEY order_id (order_id),
        KEY type (type),
        KEY created_at (created_at)
    ) $charset_collate;";

    dbDelta($sql_products);
    dbDelta($sql_furniture_sets);
    dbDelta($sql_set_items);
    dbDelta($sql_clients);
    dbDelta($sql_orders);
    dbDelta($sql_order_items);
    dbDelta($sql_payments);
    dbDelta($sql_delivery);
    dbDelta($sql_notifications);
    dbDelta($sql_inventory_transactions);

    update_option('fs_database_core_version', '1.1.1');
}

register_activation_hook(__FILE__, 'fs_database_install');