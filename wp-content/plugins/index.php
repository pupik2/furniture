<?php

declare(strict_types=1);

$config = [
    'siteName' => 'Furniture Studio',
    'graphqlEndpoint' => 'https://your-domain.com/graphql',
];

?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($config['siteName'], ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="/assets/css/home.css">
</head>
<body>
<div class="app-shell">
    <header class="site-header">
        <a href="/" class="brand">
            <span class="brand-mark"></span>
            <span><?= htmlspecialchars($config['siteName'], ENT_QUOTES, 'UTF-8'); ?></span>
        </a>

        <nav class="main-nav">
            <a href="#sets">Комплекты</a>
            <a href="#products">Товары</a>
            <a href="#about">О магазине</a>
        </nav>

        <button class="cart-button" type="button" data-cart-open>
            Корзина
            <span class="cart-count" data-cart-count>0</span>
        </button>
    </header>

    <main>
        <section class="hero">
            <div class="hero-content">
                <p class="eyebrow">Headless мебельный магазин</p>
                <h1>Готовые интерьерные решения и мебель для современного дома</h1>
                <p class="hero-text">
                    Выбирайте отдельные товары или готовые комплекты со скидкой.
                    Остатки и цены загружаются напрямую из WordPress через WPGraphQL.
                </p>

                <div class="hero-actions">
                    <a href="#sets" class="button button-primary">Смотреть комплекты</a>
                    <a href="#products" class="button button-secondary">Каталог товаров</a>
                </div>
            </div>

            <div class="hero-card">
                <div class="hero-card-inner">
                    <span class="hero-card-label">Interior Set</span>
                    <h2>Japandi Living Room</h2>
                    <p>Диван, кресло, столик и декор в едином стиле.</p>
                    <div class="hero-card-footer">
                        <span>Скидка на комплект</span>
                        <strong>до 20%</strong>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="sets">
            <div class="section-header">
                <div>
                    <p class="eyebrow">Готовые комплекты</p>
                    <h2>Интерьерные решения</h2>
                </div>
                <p>
                    Каждый комплект состоит из нескольких товаров.
                    При покупке комплекта товары попадут в заказ с `setId`.
                </p>
            </div>

            <div class="grid sets-grid" data-sets-list>
                <article class="skeleton-card"></article>
                <article class="skeleton-card"></article>
                <article class="skeleton-card"></article>
            </div>
        </section>

        <section class="section" id="products">
            <div class="section-header">
                <div>
                    <p class="eyebrow">Каталог</p>
                    <h2>Популярные товары</h2>
                </div>

                <div class="filters">
                    <button type="button" class="filter-button is-active" data-filter="all">Все</button>
                    <button type="button" class="filter-button" data-filter="in-stock">В наличии</button>
                </div>
            </div>

            <div class="grid products-grid" data-products-list>
                <article class="skeleton-card"></article>
                <article class="skeleton-card"></article>
                <article class="skeleton-card"></article>
                <article class="skeleton-card"></article>
            </div>
        </section>

        <section class="about-section" id="about">
            <div>
                <p class="eyebrow">Архитектура</p>
                <h2>WordPress как headless CMS</h2>
            </div>
            <p>
                Админка и данные находятся в WordPress, кастомные таблицы хранят товары,
                комплекты, заказы и склад. Фронтенд общается с backend через WPGraphQL.
            </p>
        </section>
    </main>
</div>

<aside class="cart-drawer" data-cart-drawer aria-hidden="true">
    <div class="cart-drawer-header">
        <h2>Корзина</h2>
        <button type="button" class="icon-button" data-cart-close>×</button>
    </div>

    <div class="cart-items" data-cart-items></div>

    <div class="cart-footer">
        <div class="cart-total">
            <span>Итого</span>
            <strong data-cart-total>0 ₽</strong>
        </div>

        <button type="button" class="button button-primary button-full" data-checkout>
            Оформить заказ
        </button>
    </div>
</aside>

<div class="overlay" data-overlay></div>

<script>
    window.FS_CONFIG = {
        graphqlEndpoint: <?= json_encode($config['graphqlEndpoint'], JSON_UNESCAPED_SLASHES); ?>
    };
</script>
<script src="/assets/js/home.js" type="module"></script>
</body>
</html>