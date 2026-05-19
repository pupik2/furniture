<?php
/**
 * Plugin Name: Furniture Shop Discounts
 * Description: Логика расчета скидок для интернет-магазина мебели. Реализация паттерна Strategy.
 * Version: 1.0.0
 * Author: Furniture Shop
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FS_DISCOUNTS_PLUGIN_PATH', plugin_dir_path(__FILE__));

require_once FS_DISCOUNTS_PLUGIN_PATH . 'includes/interface-discount-strategy.php';
require_once FS_DISCOUNTS_PLUGIN_PATH . 'includes/class-no-discount-strategy.php';
require_once FS_DISCOUNTS_PLUGIN_PATH . 'includes/class-set-discount-strategy.php';
require_once FS_DISCOUNTS_PLUGIN_PATH . 'includes/class-discount-calculator.php';