<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Orders_Admin_Page extends FS_Admin_Page
{
    public function handle_action(string $action): void
    {
        match ($action) {
            'update_order_status' => $this->handle_update_order_status(),
            default => null,
        };
    }

    private function handle_update_order_status(): void
    {
        check_admin_referer('fs_update_order_status');

        $orderId = absint($_POST['order_id'] ?? 0);
        $status = sanitize_text_field(wp_unslash($_POST['status'] ?? 'new'));

        $allowedStatuses = ['new', 'processing', 'paid', 'completed', 'cancelled'];

        if (!in_array($status, $allowedStatuses, true)) {
            $this->redirect_with_message('fs-orders', 'Некорректный статус заказа.', 'error');
        }

        if ($orderId > 0) {
            $this->wpdb->update(
                $this->ordersTable,
                ['status' => $status],
                ['id' => $orderId],
                ['%s'],
                ['%d']
            );
        }

        $this->redirect_with_message('fs-orders', 'Статус заказа обновлён.');
    }

    public function render(): void
    {
        $orderId = absint($_GET['order_id'] ?? 0);

        if ($orderId > 0) {
            $this->render_order_detail_page($orderId);
            return;
        }

        $orders = $this->wpdb->get_results(
            "SELECT o.*, c.phone, c.address, u.user_email
             FROM {$this->ordersTable} o
             LEFT JOIN {$this->clientsTable} c ON c.id = o.client_id
             LEFT JOIN {$this->wpdb->users} u ON u.ID = c.user_id
             ORDER BY o.id DESC",
            ARRAY_A
        );

        $this->render_page_start('Заказы');

        echo '<div class="fs-admin-panel">';
        echo '<h2>Список заказов</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>ID</th><th>Дата</th><th>Клиент</th><th>Статус</th><th>Сумма</th><th>Действия</th>';
        echo '</tr></thead><tbody>';

        if (!$orders) {
            echo '<tr><td colspan="6">Заказов пока нет.</td></tr>';
        } else {
            foreach ($orders as $order) {
                $url = admin_url('admin.php?page=fs-orders&order_id=' . (int) $order['id']);

                echo '<tr>';
                echo '<td><strong>#' . esc_html($order['id']) . '</strong></td>';
                echo '<td>' . esc_html($order['order_date']) . '</td>';
                echo '<td>';
                echo esc_html($order['user_email'] ?: 'Client #' . $order['client_id']);
                if (!empty($order['phone'])) {
                    echo '<br><small>' . esc_html($order['phone']) . '</small>';
                }
                echo '</td>';
                echo '<td>' . $this->get_status_badge((string) $order['status']) . '</td>';
                echo '<td><strong>' . esc_html($this->money((float) $order['total_amount'])) . '</strong></td>';
                echo '<td><a class="button button-small" href="' . esc_url($url) . '">Открыть</a></td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</div>';

        $this->render_page_end();
    }

    private function render_order_detail_page(int $orderId): void
    {
        $order = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT o.*, c.phone, c.address, u.user_email
                 FROM {$this->ordersTable} o
                 LEFT JOIN {$this->clientsTable} c ON c.id = o.client_id
                 LEFT JOIN {$this->wpdb->users} u ON u.ID = c.user_id
                 WHERE o.id = %d",
                $orderId
            ),
            ARRAY_A
        );

        if (!$order) {
            $this->render_page_start('Заказ не найден');
            echo '<p>Заказ не найден.</p>';
            $this->render_page_end();
            return;
        }

        $items = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT oi.*, p.name AS product_name, fs.name AS set_name
                 FROM {$this->orderItemsTable} oi
                 LEFT JOIN {$this->productsTable} p ON p.id = oi.product_id
                 LEFT JOIN {$this->setsTable} fs ON fs.id = oi.set_id
                 WHERE oi.order_id = %d
                 ORDER BY oi.id ASC",
                $orderId
            ),
            ARRAY_A
        );

        $this->render_page_start('Заказ #' . $orderId);

        echo '<p><a href="' . esc_url(admin_url('admin.php?page=fs-orders')) . '">← Все заказы</a></p>';

        echo '<div class="fs-admin-layout">';

        echo '<div class="fs-admin-panel">';
        echo '<h2>Информация о заказе</h2>';
        echo '<p><strong>Дата:</strong> ' . esc_html($order['order_date']) . '</p>';
        echo '<p><strong>Клиент:</strong> ' . esc_html($order['user_email'] ?: 'Client #' . $order['client_id']) . '</p>';
        echo '<p><strong>Телефон:</strong> ' . esc_html($order['phone'] ?: '—') . '</p>';
        echo '<p><strong>Адрес:</strong> ' . esc_html($order['address'] ?: '—') . '</p>';
        echo '<p><strong>Сумма:</strong> ' . esc_html($this->money((float) $order['total_amount'])) . '</p>';

        echo '<form method="post">';
        wp_nonce_field('fs_update_order_status');
        echo '<input type="hidden" name="fs_action" value="update_order_status">';
        echo '<input type="hidden" name="order_id" value="' . esc_attr($orderId) . '">';

        echo '<label><strong>Статус</strong></label>';
        echo '<select name="status">';
        foreach (['new', 'processing', 'paid', 'completed', 'cancelled'] as $status) {
            echo '<option value="' . esc_attr($status) . '" ' . selected($order['status'], $status, false) . '>';
            echo esc_html($status);
            echo '</option>';
        }
        echo '</select>';

        submit_button('Обновить статус');
        echo '</form>';

        echo '</div>';

        echo '<div class="fs-admin-panel fs-admin-panel--wide">';
        echo '<h2>Позиции заказа</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr><th>Товар</th><th>Комплект</th><th>Кол-во</th><th>Цена</th><th>Скидка</th></tr></thead><tbody>';

        if (!$items) {
            echo '<tr><td colspan="5">Позиции заказа отсутствуют.</td></tr>';
        } else {
            foreach ($items as $item) {
                echo '<tr>';
                echo '<td>' . esc_html($item['product_name'] ?: 'Product #' . $item['product_id']) . '</td>';
                echo '<td>' . esc_html($item['set_name'] ?: '—') . '</td>';
                echo '<td>' . esc_html($item['quantity']) . '</td>';
                echo '<td>' . esc_html($this->money((float) $item['price'])) . '</td>';
                echo '<td>' . esc_html($this->money((float) $item['discount_amount'])) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</div>';

        echo '</div>';

        $this->render_page_end();
    }
}