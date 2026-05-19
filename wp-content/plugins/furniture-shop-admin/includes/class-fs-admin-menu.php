<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Admin_Menu extends FS_Admin_Page
{
    private FS_Products_Admin_Page $productsPage;
    private FS_Sets_Admin_Page $setsPage;
    private FS_Orders_Admin_Page $ordersPage;
    private FS_Inventory_Admin_Page $inventoryPage;

    public function __construct()
    {
        parent::__construct();

        $this->productsPage = new FS_Products_Admin_Page();
        $this->setsPage = new FS_Sets_Admin_Page();
        $this->ordersPage = new FS_Orders_Admin_Page();
        $this->inventoryPage = new FS_Inventory_Admin_Page();

        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'handle_actions']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function register_menu(): void
    {
        add_menu_page(
            'Furniture Shop',
            'Furniture Shop',
            'manage_options',
            'fs-dashboard',
            [$this, 'render_dashboard_page'],
            'dashicons-store',
            26
        );

        add_submenu_page(
            'fs-dashboard',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'fs-dashboard',
            [$this, 'render_dashboard_page']
        );

        add_submenu_page(
            'fs-dashboard',
            'Товары',
            'Товары',
            'manage_options',
            'fs-products',
            [$this->productsPage, 'render']
        );

        add_submenu_page(
            'fs-dashboard',
            'Комплекты',
            'Комплекты',
            'manage_options',
            'fs-sets',
            [$this->setsPage, 'render']
        );

        add_submenu_page(
            'fs-dashboard',
            'Заказы',
            'Заказы',
            'manage_options',
            'fs-orders',
            [$this->ordersPage, 'render']
        );

        add_submenu_page(
            'fs-dashboard',
            'Склад',
            'Склад',
            'manage_options',
            'fs-inventory',
            [$this->inventoryPage, 'render']
        );
    }

    public function handle_actions(): void
    {
        if (!is_admin() || !current_user_can('manage_options')) {
            return;
        }

        $action = sanitize_text_field($_POST['fs_action'] ?? $_GET['fs_action'] ?? '');

        if ($action === '') {
            return;
        }

        if (str_contains($action, 'product')) {
            $this->productsPage->handle_action($action);
            return;
        }

        if (str_contains($action, 'set')) {
            $this->setsPage->handle_action($action);
            return;
        }

        if (str_contains($action, 'order')) {
            $this->ordersPage->handle_action($action);
            return;
        }

        if (str_contains($action, 'inventory')) {
            $this->inventoryPage->handle_action($action);
        }
    }

    public function render_dashboard_page(): void
    {
        $this->render_page_start('Dashboard');

        $totalProducts = (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->productsTable}");
        $inStockProducts = (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->productsTable} WHERE stock_quantity > 0");
        $totalSets = (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->setsTable}");
        $newOrders = (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->ordersTable} WHERE status = 'new'");

        echo '<div class="fs-admin-cards">';
        $this->render_stat_card('Товаров', $totalProducts, 'Всего позиций в каталоге');
        $this->render_stat_card('В наличии', $inStockProducts, 'Товары с остатком больше 0');
        $this->render_stat_card('Комплектов', $totalSets, 'Готовые интерьерные решения');
        $this->render_stat_card('Новых заказов', $newOrders, 'Требуют обработки');
        echo '</div>';

        $lowStock = $this->wpdb->get_results(
            "SELECT id, name, stock_quantity 
             FROM {$this->productsTable} 
             WHERE stock_quantity <= 2 
             ORDER BY stock_quantity ASC 
             LIMIT 10",
            ARRAY_A
        );

        echo '<div class="fs-admin-panel">';
        echo '<h2>Низкие остатки</h2>';

        if (!$lowStock) {
            echo '<p>Нет товаров с низким остатком.</p>';
        } else {
            echo '<table class="widefat striped">';
            echo '<thead><tr><th>ID</th><th>Товар</th><th>Остаток</th></tr></thead><tbody>';

            foreach ($lowStock as $item) {
                echo '<tr>';
                echo '<td>' . esc_html($item['id']) . '</td>';
                echo '<td>' . esc_html($item['name']) . '</td>';
                echo '<td><strong>' . esc_html($item['stock_quantity']) . '</strong></td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
        }

        echo '</div>';

        $this->render_page_end();
    }

    private function render_stat_card(string $label, int $value, string $description): void
    {
        echo '<div class="fs-admin-card">';
        echo '<span>' . esc_html($label) . '</span>';
        echo '<strong>' . esc_html($value) . '</strong>';
        echo '<p>' . esc_html($description) . '</p>';
        echo '</div>';
    }

    public function enqueue_assets(string $hook): void
    {
        if (strpos($hook, 'fs-') === false) {
            return;
        }

        wp_register_style('fs-admin-inline', false);
        wp_enqueue_style('fs-admin-inline');
        wp_add_inline_style('fs-admin-inline', $this->get_admin_css());
    }

    private function get_admin_css(): string
    {
        return '
            .fs-admin-wrap { max-width: 1400px; }
            .fs-admin-cards {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 16px;
                margin: 24px 0;
            }
            .fs-admin-card,
            .fs-admin-panel,
            .fs-set-card {
                background: #fff;
                border: 1px solid #dcdcde;
                border-radius: 14px;
                box-shadow: 0 8px 24px rgba(0,0,0,0.04);
            }
            .fs-admin-card { padding: 20px; }
            .fs-admin-card span { color: #646970; font-weight: 600; }
            .fs-admin-card strong {
                display: block;
                margin: 8px 0;
                font-size: 34px;
                line-height: 1;
            }
            .fs-admin-card p { margin: 0; color: #646970; }
            .fs-admin-layout {
                display: grid;
                grid-template-columns: 360px minmax(0, 1fr);
                gap: 20px;
                align-items: start;
                margin-top: 20px;
            }
            .fs-admin-panel { padding: 20px; }
            .fs-admin-panel h2 { margin-top: 0; }
            .fs-admin-panel form label { display: block; margin: 14px 0 6px; }
            .fs-admin-panel input.regular-text,
            .fs-admin-panel textarea,
            .fs-admin-panel select,
            .fs-inline-form select,
            .fs-inline-form input {
                width: 100%;
                max-width: 100%;
            }
            .fs-admin-panel--wide { overflow-x: auto; }
            .fs-set-card { padding: 18px; margin-bottom: 18px; }
            .fs-set-card__head {
                display: flex;
                justify-content: space-between;
                gap: 20px;
                align-items: flex-start;
                margin-bottom: 14px;
            }
            .fs-set-card h3 { margin: 0 0 6px; font-size: 20px; }
            .fs-set-card p { margin: 0; color: #646970; }
            .fs-admin-mini-stats {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin: 14px 0;
            }
            .fs-admin-mini-stats span {
                display: inline-flex;
                gap: 5px;
                padding: 7px 10px;
                border-radius: 999px;
                background: #f6f7f7;
                border: 1px solid #dcdcde;
            }
            .fs-inline-form {
                display: grid;
                grid-template-columns: minmax(220px, 1fr) 120px auto;
                gap: 10px;
                margin-top: 14px;
                align-items: center;
            }
            .fs-status {
                display: inline-flex;
                padding: 4px 9px;
                border-radius: 999px;
                font-size: 12px;
                font-weight: 700;
                background: #f0f0f1;
            }
            .fs-status--new { background: #e7f5ff; color: #006ba1; }
            .fs-status--processing { background: #fff4d6; color: #8a5a00; }
            .fs-status--paid,
            .fs-status--completed { background: #e6f6ed; color: #137333; }
            .fs-status--cancelled { background: #fde8e8; color: #b42318; }

            @media (max-width: 1100px) {
                .fs-admin-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .fs-admin-layout { grid-template-columns: 1fr; }
            }

            @media (max-width: 640px) {
                .fs-admin-cards { grid-template-columns: 1fr; }
                .fs-inline-form { grid-template-columns: 1fr; }
            }
        ';
    }
}