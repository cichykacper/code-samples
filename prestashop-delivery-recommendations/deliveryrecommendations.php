<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/src/Service/CartRecommendationService.php';

use DeliveryRecommendations\Service\CartRecommendationService;

class DeliveryRecommendations extends Module {
    public function __construct() {
        $this->name = 'deliveryrecommendations';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Kacper Cichy';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Delivery Date Recommendations');
        $this->description = $this->l('Podpowiada w koszyku inne produkty dostępne na te same daty wysyłki.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    public function install(): bool {
        return parent::install()
            && $this->installDb()
            && $this->registerHook('displayShoppingCartFooter')
            && $this->registerHook('actionFrontControllerSetMedia');
    }

    public function uninstall(): bool {
        return $this->uninstallDb()
            && parent::uninstall();
    }

    private function installDb(): bool {
        return Db::getInstance()->execute('
            CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'delivery_slots` (
                `id_slot` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_product` INT(11) UNSIGNED NOT NULL,
                `id_product_attribute` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                `delivery_date` DATE NOT NULL,
                `stock_qty` INT(11) NOT NULL DEFAULT 0,
                `reserved_qty` INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_slot`),
                UNIQUE KEY `uniq_comb_date` (`id_product_attribute`, `delivery_date`),
                KEY `idx_delivery_date` (`delivery_date`),
                KEY `idx_product` (`id_product`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;
        ');
    }

    private function uninstallDb(): bool {
        return Db::getInstance()->execute(
            'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'delivery_slots`'
        );
    }

    /**
     * Ładuje style i skrypty tylko na stronie koszyka.
     */
    public function hookActionFrontControllerSetMedia(): void {
        if (($this->context->controller->php_self ?? '') !== 'cart') {
            return;
        }

        $this->context->controller->registerStylesheet(
            'dr-slick-css',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
            ['server' => 'remote', 'media' => 'all', 'priority' => 150]
        );

        $this->context->controller->registerJavascript(
            'dr-slick-js',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
            ['server' => 'remote', 'position' => 'bottom', 'priority' => 150]
        );

        $this->context->controller->registerJavascript(
            'dr-cart-recommendations-js',
            'modules/' . $this->name . '/views/js/cart-recommendations.js',
            ['position' => 'bottom', 'priority' => 160]
        );
    }

    /**
     * Wyświetla w stopce koszyka produkty pasujące do terminów wysyłki z bieżącego koszyka.
     */
    public function hookDisplayShoppingCartFooter(): string {
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart)) {
            return '';
        }

        // Pobranie zawartości koszyka
        $cartProducts = $cart->getProducts();
        if (empty($cartProducts)) {
            return '';
        }

        $service = new CartRecommendationService($this->context);
        $datesInCart = $service->getDeliveryDatesForCart($cartProducts);

        if ($datesInCart === []) {
            return '';
        }

        // Wykluczyć id produktów z koszyka
        $excludedIds = [];
        foreach ($cartProducts as $item) {
            $excludedIds[] = (int) $item['id_product'];
        }

        $recommendations = $service->getRecommendedProducts($datesInCart, $excludedIds);
        if ($recommendations === []) {
            return '';
        }

        $this->context->smarty->assign([
            'recommendedProducts' => $recommendations,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/cart_recommendations.tpl');
    }
}