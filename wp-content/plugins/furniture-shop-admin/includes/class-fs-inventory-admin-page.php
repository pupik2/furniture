<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Inventory_Admin_Page extends FS_Admin_Page
{
    public function handle_action(string $action): void
    {
        match ($action) {
            'process_inventory' => $this->handle_process_inventory(),
            default => null,
        };
    }

    private function handle_process_inventory(): void
    {
        check_admin_referer('fs_process_inventory');

        $productId = absint($_POST['product_id'] ?? 0);
        $quantity = absint($_POST['quantity'] ?? 0);
        $type = sanitize_text_field(wp_unslash($_POST['type'] ?? ''));

        if ($productId <= 0 || $quantity <= 0) {
            $this->redirect_with_message('fs-inventory', 'Выберите товар и количество.', 'error');
        }

        if (!in_array($type, ['income', 'expense'], true)) {
            $this->redirect_with_message('fs-inventory', 'Некорректный тип операции.', 'error');
        }

        $product = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT id, stock_quantity FROM {$this->productsTable} WHERE id = %d",
                $productId
            ),
            ARRAY_A
        );

        if (!$product) {
            $this->redirect_with_message('fs-inventory', 'Товар не найден.', 'error');
        }

        $currentStock = (int) $product['stock_quantity'];

        if ($type === 'expense' && $currentStock < $quantity) {
            $this->redirect_with_message('fs-inventory', 'Недостаточно товара на складе.', 'error');
        }

        $newStock = $type === 'income'
            ? $currentStock + $quantity
            : $currentStock - $quantity;

        $this->wpdb->query('START TRANSACTION');

        $updated = $this->wpdb->update(
            $this->productsTable,
            ['stock_quantity' => $newStock],
            ['id' => $productId],
            ['%d'],
            ['%d']
        );

        $inserted = $this->wpdb->insert(
            $this->inventoryTable,
            [
                'product_id' => $productId,
                'order_id'   => null,
                'quantity'   => $quantity,
                'type'       => $type,
                'created_at' => current_time('mysql'),
            ],
            ['%d', null, '%d', '%s', '%s']
        );

        if ($updated === false || $inserted === false) {
            $this->wpdb->query('ROLLBACK');
            $this->redirect_with_message('fs-inventory', 'Ошибка складской операции.', 'error');
        }

        $this->wpdb->query('COMMIT');

        $this->redirect_with_message('fs-inventory', 'Складская операция выполнена.');
    }

    public function render(): void
    {
        $products = $this->wpdb->get_results(
            "SELECT id, name, stock_quantity FROM {$this->productsTable} ORDER BY name ASC",
            ARRAY_A
        );

        $transactions = $this->wpdb->get_results(
            "SELECT it.*, p.name AS product_name
             FROM {$this->inventoryTable} it
             LEFT JOIN {$this->productsTable} p ON p.id = it.product_id
             ORDER BY it.id DESC
             LIMIT 100",
            ARRAY_A
        );

        $this->render_page_start('Склад');

        echo '<div class="fs-admin-layout">';

        echo '<div class="fs-admin-panel">';
        echo '<h2>Складская операция</h2>';

        echo '<form method="post">';
        wp_nonce_field('fs_process_inventory');
        echo '<input type="hidden" name="fs_action" value="process_inventory">';

        echo '<label><strong>Товар</strong></label>';
        echo '<select name="product_id" required>';
        echo '<option value="">Выберите товар</option>';

        foreach ($products as $product) {
            echo '<option value="' . esc_attr($product['id']) . '">';
            echo esc_html($product['name'] . ' — остаток: ' . $product['stock_quantity']);
            echo '</option>';
        }

        echo '</select>';

        echo '<label><strong>Тип операции</strong></label>';
        echo '<select name="type" required>';
        echo '<option value="income">Приход</option>';
        echo '<option value="expense">Расход</option>';
        echo '</select>';

        $this->render_input('Количество', 'quantity', 1, true, 'number', '1');

        submit_button('Выполнить операцию');

        echo '</form>';
        echo '</div>';

        echo '<div class="fs-admin-panel fs-admin-panel--wide">';
        echo '<h2>История операций</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr><th>ID</th><th>Дата</th><th>Товар</th><th>Тип</th><th>Кол-во</th><th>Заказ</th></tr></thead><tbody>';

        if (!$transactions) {
            echo '<tr><td colspan="6">Складских операций пока нет.</td></tr>';
        } else {
            foreach ($transactions as $transaction) {
                echo '<tr>';
                echo '<td>' . esc_html($transaction['id']) . '</td>';
                echo '<td>' . esc_html($transaction['created_at']) . '</td>';
                echo '<td>' . esc_html($transaction['product_name'] ?: 'Product #' . $transaction['product_id']) . '</td>';
                echo '<td>' . esc_html($transaction['type']) . '</td>';
                echo '<td>' . esc_html($transaction['quantity']) . '</td>';
                echo '<td>' . ($transaction['order_id'] ? '#' . esc_html($transaction['order_id']) : '—') . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</div>';

        echo '</div>';

        $this->render_page_end();
    }
}