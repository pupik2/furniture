<?php

if (!defined('ABSPATH')) {
    exit;
}

class FS_Products_Admin_Page extends FS_Admin_Page
{
    public function handle_action(string $action): void
    {
        match ($action) {
            'save_product' => $this->handle_save_product(),
            'delete_product' => $this->handle_delete_product(),
            default => null,
        };
    }

    private function handle_save_product(): void
    {
        check_admin_referer('fs_save_product');

        $id = absint($_POST['id'] ?? 0);

        $data = [
            'name'           => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
            'description'    => sanitize_textarea_field(wp_unslash($_POST['description'] ?? '')),
            'price'          => (float) ($_POST['price'] ?? 0),
            'style'          => sanitize_text_field(wp_unslash($_POST['style'] ?? '')),
            'category'       => sanitize_text_field(wp_unslash($_POST['category'] ?? '')),
            'stock_quantity' => absint($_POST['stock_quantity'] ?? 0),
        ];

        if ($data['name'] === '') {
            $this->redirect_with_message('fs-products', 'Название товара обязательно.', 'error');
        }

        $format = ['%s', '%s', '%f', '%s', '%s', '%d'];

        if ($id > 0) {
            $this->wpdb->update(
                $this->productsTable,
                $data,
                ['id' => $id],
                $format,
                ['%d']
            );

            $this->redirect_with_message('fs-products', 'Товар обновлён.');
        }

        $this->wpdb->insert($this->productsTable, $data, $format);

        $this->redirect_with_message('fs-products', 'Товар добавлен.');
    }

    private function handle_delete_product(): void
    {
        $id = absint($_GET['id'] ?? 0);

        check_admin_referer('fs_delete_product_' . $id);

        if ($id > 0) {
            $this->wpdb->delete($this->productsTable, ['id' => $id], ['%d']);
        }

        $this->redirect_with_message('fs-products', 'Товар удалён.');
    }

    public function render(): void
    {
        $editId = absint($_GET['edit'] ?? 0);
        $editingProduct = null;

        if ($editId > 0) {
            $editingProduct = $this->wpdb->get_row(
                $this->wpdb->prepare(
                    "SELECT * FROM {$this->productsTable} WHERE id = %d",
                    $editId
                ),
                ARRAY_A
            );
        }

        $products = $this->wpdb->get_results(
            "SELECT * FROM {$this->productsTable} ORDER BY id DESC",
            ARRAY_A
        );

        $this->render_page_start('Товары');

        echo '<div class="fs-admin-layout">';

        echo '<div class="fs-admin-panel">';
        echo '<h2>' . ($editingProduct ? 'Редактировать товар' : 'Добавить товар') . '</h2>';

        echo '<form method="post">';
        wp_nonce_field('fs_save_product');
        echo '<input type="hidden" name="fs_action" value="save_product">';
        echo '<input type="hidden" name="id" value="' . esc_attr($editingProduct['id'] ?? 0) . '">';

        $this->render_input('Название', 'name', $editingProduct['name'] ?? '', true);
        $this->render_textarea('Описание', 'description', $editingProduct['description'] ?? '');
        $this->render_input('Цена', 'price', $editingProduct['price'] ?? '0.00', true, 'number', '0.01');
        $this->render_input('Стиль', 'style', $editingProduct['style'] ?? '');
        $this->render_input('Категория', 'category', $editingProduct['category'] ?? '');
        $this->render_input('Остаток', 'stock_quantity', $editingProduct['stock_quantity'] ?? 0, true, 'number', '1');

        submit_button($editingProduct ? 'Сохранить товар' : 'Добавить товар');

        echo '</form>';
        echo '</div>';

        echo '<div class="fs-admin-panel fs-admin-panel--wide">';
        echo '<h2>Список товаров</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>ID</th><th>Название</th><th>Категория</th><th>Стиль</th><th>Цена</th><th>Остаток</th><th>Действия</th>';
        echo '</tr></thead><tbody>';

        if (!$products) {
            echo '<tr><td colspan="7">Товары пока не добавлены.</td></tr>';
        } else {
            foreach ($products as $product) {
                $editUrl = admin_url('admin.php?page=fs-products&edit=' . (int) $product['id']);
                $deleteUrl = wp_nonce_url(
                    admin_url('admin.php?page=fs-products&fs_action=delete_product&id=' . (int) $product['id']),
                    'fs_delete_product_' . (int) $product['id']
                );

                echo '<tr>';
                echo '<td>' . esc_html($product['id']) . '</td>';
                echo '<td><strong>' . esc_html($product['name']) . '</strong></td>';
                echo '<td>' . esc_html($product['category']) . '</td>';
                echo '<td>' . esc_html($product['style']) . '</td>';
                echo '<td>' . esc_html($this->money((float) $product['price'])) . '</td>';
                echo '<td>' . esc_html($product['stock_quantity']) . '</td>';
                echo '<td>';
                echo '<a class="button button-small" href="' . esc_url($editUrl) . '">Редактировать</a> ';
                echo '<a class="button button-small button-link-delete" href="' . esc_url($deleteUrl) . '" onclick="return confirm(\'Удалить товар?\')">Удалить</a>';
                echo '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</div>';

        echo '</div>';

        $this->render_page_end();
    }
}