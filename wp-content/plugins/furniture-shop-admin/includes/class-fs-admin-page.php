<?php

if (!defined('ABSPATH')) {
    exit;
}

abstract class FS_Admin_Page
{
    protected wpdb $wpdb;

    protected string $productsTable;
    protected string $setsTable;
    protected string $setItemsTable;
    protected string $ordersTable;
    protected string $orderItemsTable;
    protected string $clientsTable;
    protected string $inventoryTable;

    public function __construct()
    {
        global $wpdb;

        $this->wpdb = $wpdb;

        $prefix = $this->wpdb->prefix . 'fs_';

        $this->productsTable   = $prefix . 'products';
        $this->setsTable       = $prefix . 'furniture_sets';
        $this->setItemsTable   = $prefix . 'set_items';
        $this->ordersTable     = $prefix . 'orders';
        $this->orderItemsTable = $prefix . 'order_items';
        $this->clientsTable    = $prefix . 'clients';
        $this->inventoryTable  = $prefix . 'inventory_transactions';
    }

    protected function render_page_start(string $title): void
    {
        echo '<div class="wrap fs-admin-wrap">';
        echo '<h1>' . esc_html($title) . '</h1>';
        $this->render_notice();
    }

    protected function render_page_end(): void
    {
        echo '</div>';
    }

    protected function render_notice(): void
    {
        if (empty($_GET['fs_message'])) {
            return;
        }

        $type = sanitize_text_field($_GET['fs_type'] ?? 'success');
        $message = sanitize_text_field(wp_unslash($_GET['fs_message']));

        $class = $type === 'error' ? 'notice notice-error' : 'notice notice-success';

        echo '<div class="' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($message) . '</p></div>';
    }

    protected function redirect_with_message(string $page, string $message, string $type = 'success'): void
    {
        wp_safe_redirect(
            add_query_arg(
                [
                    'page'       => $page,
                    'fs_message' => rawurlencode($message),
                    'fs_type'    => $type,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    protected function render_input(
        string $label,
        string $name,
        mixed $value = '',
        bool $required = false,
        string $type = 'text',
        string $step = ''
    ): void {
        echo '<label><strong>' . esc_html($label) . '</strong></label>';

        echo '<input 
            type="' . esc_attr($type) . '" 
            name="' . esc_attr($name) . '" 
            value="' . esc_attr((string) $value) . '" 
            class="regular-text" ';

        if ($required) {
            echo 'required ';
        }

        if ($step !== '') {
            echo 'step="' . esc_attr($step) . '" ';
        }

        if ($type === 'number') {
            echo 'min="0" ';
        }

        echo '>';
    }

    protected function render_textarea(string $label, string $name, string $value = ''): void
    {
        echo '<label><strong>' . esc_html($label) . '</strong></label>';
        echo '<textarea name="' . esc_attr($name) . '" rows="4" class="large-text">' . esc_textarea($value) . '</textarea>';
    }

    protected function get_status_badge(string $status): string
    {
        $class = 'fs-status fs-status--' . sanitize_html_class($status);

        return '<span class="' . esc_attr($class) . '">' . esc_html($status) . '</span>';
    }

    protected function money(float $value): string
    {
        return number_format($value, 2, '.', ' ') . ' ₽';
    }

    protected function table_exists(string $table): bool
    {
        $found = $this->wpdb->get_var(
            $this->wpdb->prepare('SHOW TABLES LIKE %s', $table)
        );

        return $found === $table;
    }
}