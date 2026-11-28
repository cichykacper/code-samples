<?php

declare(strict_types=1);

namespace DeliveryRecommendations\Service;

use Context;
use Db;
use ImageType;

final class CartRecommendationService {
    public function __construct(private readonly Context $context) {
    }

    /**
     * Pobiera unikalne daty wysyłki dla kombinacji znajdujących się w koszyku.
     *
     * @param array<int, array<string, mixed>> $cartProducts
     * @return string[]
     */
    public function getDeliveryDatesForCart(array $cartProducts): array {
        $combinationIds = [];
        foreach ($cartProducts as $product) {
            $combId = (int) ($product['id_product_attribute'] ?? 0);
            if ($combId > 0) {
                $combinationIds[$combId] = $combId;
            }
        }

        if ($combinationIds === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS('
            SELECT DISTINCT `delivery_date`
            FROM `' . _DB_PREFIX_ . 'delivery_slots`
            WHERE `id_product_attribute` IN (' . implode(',', $combinationIds) . ')
              AND (`stock_qty` - `reserved_qty`) > 0
        ');

        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return array_column($rows, 'delivery_date');
    }

    /**
     * Zwraca aktywne produkty dostępne w podanych terminach wysyłki
     * z pominięciem produktów znajdujących się już w koszyku.
     */
    public function getRecommendedProducts(
        array $dates,
        array $excludedProductIds,
        int $limit = 12
    ): array {
        $cleanDates = array_values(array_unique(array_filter(array_map('trim', $dates))));
        if ($cleanDates === []) {
            return [];
        }

        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $limit = max(1, $limit);

        $dateList = implode("','", array_map('pSQL', $cleanDates));

        $excludeSql = '';
        $cleanExcluded = array_values(array_unique(array_filter(array_map('intval', $excludedProductIds))));
        if ($cleanExcluded !== []) {
            $excludeSql = 'AND ds.id_product NOT IN (' . implode(',', $cleanExcluded) . ')';
        }

        $sql = '
            SELECT
                ds.id_product,
                MIN(ds.id_product_attribute) AS id_product_attribute,
                pl.name,
                pl.link_rewrite,
                img.id_image
            FROM `' . _DB_PREFIX_ . 'delivery_slots` ds
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                ON ps.id_product = ds.id_product
                AND ps.id_shop = ' . $idShop . '
                AND ps.active = 1
            INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON pl.id_product = ds.id_product
                AND pl.id_lang = ' . $idLang . '
                AND pl.id_shop = ' . $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'image_shop` img
                ON img.id_product = ds.id_product
                AND img.id_shop = ' . $idShop . '
                AND img.cover = 1
            WHERE ds.delivery_date IN (\'' . $dateList . '\')
              AND (ds.stock_qty - ds.reserved_qty) > 0
              ' . $excludeSql . '
            GROUP BY ds.id_product, pl.name, pl.link_rewrite, img.id_image
            ORDER BY pl.name ASC
            LIMIT ' . $limit;

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return $this->mapForTemplate($rows, $idLang, $idShop);
    }

    /**
     * Buduje gotowe adresy URL produktu i zdjęcia okładkowego.
     */
    private function mapForTemplate(array $rows, int $idLang, int $idShop): array {
        $link = $this->context->link;
        $imageSize = ImageType::getFormattedName('home');
        $items = [];

        foreach ($rows as $row) {
            $idProduct = (int) $row['id_product'];
            $idAttr = (int) $row['id_product_attribute'];
            $idImage = (int) ($row['id_image'] ?? 0);
            $rewrite = (string) $row['link_rewrite'];

            $items[] = [
                'id_product' => $idProduct,
                'id_product_attribute' => $idAttr,
                'name' => (string) $row['name'],
                'url' => $link->getProductLink(
                    $idProduct,
                    $rewrite,
                    null,
                    null,
                    $idLang,
                    $idShop,
                    $idAttr
                ),
                'image_url' => $idImage > 0
                    ? $link->getImageLink($rewrite, $idImage, $imageSize)
                    : '',
            ];
        }

        return $items;
    }
}