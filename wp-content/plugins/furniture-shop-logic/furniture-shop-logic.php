<?php
/**
 * Plugin Name: Furniture Shop Database Core
 * Description: Создание таблиц БД на основе схемы бд.drawio.png для магазина мебели.
 * Version: 1.0
 */

if (!defined('ABSPATH')) exit;

function fs_database_install() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    $prefix = $wpdb->prefix . 'fs_'; // Префикс для наших таблиц

    // 1. Таблица товаров (products) [1, 2]
    $sql_products = "CREATE TABLE {$prefix}products (
        id INT NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        style VARCHAR(50),
        category VARCHAR(50),
        stock_quantity INT NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 2. Таблица готовых комплектов (furniture_sets) [1, 3]
    $sql_furniture_sets = "CREATE TABLE {$prefix}furniture_sets (
        id INT NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        description TEXT,
        discount_percent DECIMAL(5,2) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 3. Состав комплектов (set_items) - связь M:N [1]
    $sql_set_items = "CREATE TABLE {$prefix}set_items (
        id INT NOT NULL AUTO_INCREMENT,
        set_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 4. Таблица клиентов (clients) [1, 2]
    $sql_clients = "CREATE TABLE {$prefix}clients (
        id INT NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL, -- Ссылка на wp_users
        address VARCHAR(255),
        phone VARCHAR(30),
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 5. Таблица заказов (orders) [1, 4]
    $sql_orders = "CREATE TABLE {$prefix}orders (
        id INT NOT NULL AUTO_INCREMENT,
        client_id INT NOT NULL,
        order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(30),
        total_amount DECIMAL(10,2),
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 6. Позиции заказа (order_items) [1, 4]
    // Содержит set_id для реализации паттерна Strategy [5, 6]
    $sql_order_items = "CREATE TABLE {$prefix}order_items (
        id INT NOT NULL AUTO_INCREMENT,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        set_id INT DEFAULT NULL, 
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        discount_amount DECIMAL(10,2) DEFAULT 0.00,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 7. Таблица платежей (payments) [1, 4]
    $sql_payments = "CREATE TABLE {$prefix}payments (
        id INT NOT NULL AUTO_INCREMENT,
        order_id INT NOT NULL,
        payment_method VARCHAR(30),
        amount DECIMAL(10,2),
        status VARCHAR(30),
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 8. Таблица доставки (delivery) [1, 7]
    $sql_delivery = "CREATE TABLE {$prefix}delivery (
        id INT NOT NULL AUTO_INCREMENT,
        order_id INT NOT NULL,
        delivery_method VARCHAR(30),
        address VARCHAR(255),
        delivery_cost DECIMAL(10,2),
        tracking_number VARCHAR(60),
        PRIMARY KEY (id)
    ) $charset_collate;";

    // 9. Таблица уведомлений (notifications) [1]
    $sql_notifications = "CREATE TABLE {$prefix}notifications (
        id INT NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL,
        message TEXT,
        type VARCHAR(30),
        is_read BOOLEAN DEFAULT FALSE,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // Выполнение SQL-запросов через dbDelta
    dbDelta($sql_products);
    dbDelta($sql_furniture_sets);
    dbDelta($sql_set_items);
    dbDelta($sql_clients);
    dbDelta($sql_orders);
    dbDelta($sql_order_items);
    dbDelta($sql_payments);
    dbDelta($sql_delivery);
    dbDelta($sql_notifications);
}

// Привязка функции к хуку активации плагина
register_activation_hook(__FILE__, 'fs_database_install');