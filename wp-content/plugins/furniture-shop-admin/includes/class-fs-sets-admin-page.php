<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Sets_Admin_Page extends FS_Admin_Page
{
    public function handle_action(string $action): void
    {
        match ($action) {
            'save_set' => $this->handle_save_set(),
            'delete_set' => $this->handle_delete_set(),
            'add_set_item' => $this->handle_add_set_item(),
            'delete_set_item' => $this->handle_delete_set_item(),
            default => null,
        };
    }

    private function handle_save_set(): void
    {
        check_admin_referer('fs_save_set');

        $id = absint($_POST['id'] ?? 0);

        $data = [
            'name'             => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
            'description'      => sanitize_textarea_field(wp_unslash($_POST['description'] ?? '')),
            'discount_percent' => (float) ($_POST['discount_percent'] ?? 0),
        ];

        if ($data['name'] === '') {
            $this->redirect_with_message('fs-sets', 'Название комплекта обязательно.', 'error');
        }

        if ($data['discount_percent'] < 0 || $data['discount_percent'] > 100) {
            $this->redirect_with_message('fs-sets', 'Скидка должна быть от 0 до 100%.', 'error');
        }

        $format = ['%s', '%s', '%f'];

        if ($id > 0) {
            $this->wpdb->update(
                $this->setsTable,
                $data,
                ['id' => $id],
                $format,
                ['%d']
            );

            $this->redirect_with_message('fs-sets', 'Комплект обновлён.');
        }

        $this->wpdb->insert($this->setsTable, $data, $format);

        $this->redirect_with_message('fs-sets', 'Комплект добавлен.');
    }

    private function handle_delete_set(): void
    {
        $id = absint($_GET['id'] ?? 0);

        check_admin_referer('fs_delete_set_' . $id);

        if ($id > 0) {
            $this->wpdb->delete($this->setItemsTable, ['set_id' => $id], ['%d']);
            $this->wpdb->delete($this->setsTable, ['id' => $id], ['%d']);
        }

        $this->redirect_with_message('fs-sets', 'Комплект удалён.');
    }

    private function handle_add_set_item(): void
    {
        check_admin_referer('fs_add_set_item');

        $setId = absint($_POST['set_id'] ?? 0);
        $productId = absint($_POST['product_id'] ?? 0);
        $quantity = absint($_POST['quantity'] ?? 1);

        if ($setId <= 0 || $productId <= 0 || $quantity <= 0) {
            $this->redirect_with_message('fs-sets', 'Некорректные данные состава комплекта.', 'error');
        }

        $this->wpdb->insert(
            $this->setItemsTable,
            [
                'set_id'     => $setId,
                'product_id' => $productId,
                'quantity'   => $quantity,
            ],
            ['%d', '%d', '%d']
        );

        $this->redirect_with_message('fs-sets', 'Товар добавлен в комплект.');
    }

    private function handle_delete_set_item(): void
    {
        $id = absint($_GET['id'] ?? 0);

        check_admin_referer('fs_delete_set_item_' . $id);

        if ($id > 0) {
            $this->wpdb->delete($this->setItemsTable, ['id' => $id], ['%d']);
        }

        $this->redirect_with_message('fs-sets', 'Товар удалён из комплекта.');
    }

    public function render(): void
    {
        $editId = absint($_GET['edit'] ?? 0);
        $editingSet = null;

        if ($editId > 0) {
            $editingSet = $this->wpdb->get_row(
                $this->wpdb->prepare(
                    "SELECT * FROM {$this->setsTable} WHERE id = %d",
                    $editId
                ),
                ARRAY_A
            );
        }

        $sets = $this->wpdb->get_results(
            "SELECT * FROM {$this->setsTable} ORDER BY id DESC",
            ARRAY_A
        );

        $products = $this->wpdb->get_results(
            "SELECT id, name, price, stock_quantity FROM {$this->productsTable} ORDER BY name ASC",
            ARRAY_A
        );

        $this->render_page_start('Комплекты');

        echo '<div class="fs-admin-layout">';

        echo '<div class="fs-admin-panel">';
        echo '<h2>' . ($editingSet ? 'Редактировать комплект' : 'Добавить комплект') . '</h2>';

        echo '<form method="post">';
        wp_nonce_field('fs_save_set');
        echo '<input type="hidden" name="fs_action" value="save_set">';
        echo '<input type="hidden" name="id" value="' . esc_attr($editingSet['id'] ?? 0) . '">';

        $this->render_input('Название', 'name', $editingSet['name'] ?? '', true);
        $this->render_textarea('Описание', 'description', $editingSet['description'] ?? '');
        $this->render_input('Скидка, %', 'discount_percent', $editingSet['discount_percent'] ?? '0.00', true, 'number', '0.01');

        submit_button($editingSet ? 'Сохранить комплект' : 'Добавить комплект');

        echo '</form>';
        echo '</div>';

        echo '<div class="fs-admin-panel fs-admin-panel--wide">';
        echo '<h2>Список комплектов</h2>';

        if (!$sets) {
            echo '<p>Комплекты пока не добавлены.</p>';
        } else {
            foreach ($sets as $set) {
                $this->render_set_card($set, $products);
            }
        }

        echo '</div>';
        echo '</div>';

        $this->render_page_end();
    }

    private function render_set_card(array $set, array $products): void
    {
        $items = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT si.id, si.quantity, p.name, p.price, p.stock_quantity
                 FROM {$this->setItemsTable} si
                 LEFT JOIN {$this->productsTable} p ON p.id = si.product_id
                 WHERE si.set_id = %d
                 ORDER BY si.id ASC",
                (int) $set['id']
            ),
            ARRAY_A
        );

        $total = 0.00;

        foreach ($items as $item) {
            $total += (float) $item['price'] * (int) $item['quantity'];
        }

        $discount = $total * ((float) $set['discount_percent'] / 100);
        $final = $total - $discount;

        $editUrl = admin_url('admin.php?page=fs-sets&edit=' . (int) $set['id']);
        $deleteUrl = wp_nonce_url(
            admin_url('admin.php?page=fs-sets&fs_action=delete_set&id=' . (int) $set['id']),
            'fs_delete_set_' . (int) $set['id']
        );

        echo '<div class="fs-set-card">';

        echo '<div class="fs-set-card__head">';
        echo '<div>';
        echo '<h3>' . esc_html($set['name']) . '</h3>';
        echo '<p>' . esc_html($set['description']) . '</p>';
        echo '</div>';
        echo '<div>';
        echo '<a class="button button-small" href="' . esc_url($editUrl) . '">Редактировать</a> ';
        echo '<a class="button button-small button-link-delete" href="' . esc_url($deleteUrl) . '" onclick="return confirm(\'Удалить комплект?\')">Удалить</a>';
        echo '</div>';
        echo '</div>';

        echo '<div class="fs-admin-mini-stats">';
        echo '<span>Скидка: <strong>' . esc_html($set['discount_percent']) . '%</strong></span>';
        echo '<span>До скидки: <strong>' . esc_html($this->money($total)) . '</strong></span>';
        echo '<span>После скидки: <strong>' . esc_html($this->money($final)) . '</strong></span>';
        echo '</div>';

        echo '<table class="widefat striped">';
        echo '<thead><tr><th>Товар</th><th>Кол-во</th><th>Цена</th><th>Остаток</th><th></th></tr></thead><tbody>';

        if (!$items) {
            echo '<tr><td colspan="5">В комплекте пока нет товаров.</td></tr>';
        } else {
            foreach ($items as $item) {
                $deleteItemUrl = wp_nonce_url(
                    admin_url('admin.php?page=fs-sets&fs_action=delete_set_item&id=' . (int) $item['id']),
                    'fs_delete_set_item_' . (int) $item['id']
                );

                echo '<tr>';
                echo '<td>' . esc_html($item['name'] ?: 'Товар удалён') . '</td>';
                echo '<td>' . esc_html($item['quantity']) . '</td>';
                echo '<td>' . esc_html($this->money((float) $item['price'])) . '</td>';
                echo '<td>' . esc_html($item['stock_quantity']) . '</td>';
                echo '<td><a class="button button-small button-link-delete" href="' . esc_url($deleteItemUrl) . '">Удалить</a></td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';

        echo '<form method="post" class="fs-inline-form">';
        wp_nonce_field('fs_add_set_item');
        echo '<input type="hidden" name="fs_action" value="add_set_item">';
        echo '<input type="hidden" name="set_id" value="' . esc_attr($set['id']) . '">';

        echo '<select name="product_id" required>';
        echo '<option value="">Выберите товар</option>';

        foreach ($products as $product) {
            echo '<option value="' . esc_attr($product['id']) . '">';
            echo esc_html($product['name'] . ' — ' . $this->money((float) $product['price']));
            echo '</option>';
        }

        echo '</select>';
        echo '<input type="number" name="quantity" value="1" min="1" required>';

        submit_button('Добавить в комплект', 'secondary', '', false);

        echo '</form>';

        echo '</div>';
    }
}