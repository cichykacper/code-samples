<?php

declare(strict_types=1);

require_once __DIR__ . '/src/EbayFulfillmentClient.php';
require_once __DIR__ . '/src/OrderMapper.php';

use App\Ebay\OrderMapper;

// Przykładowy payload zgodny ze strukturą odpowiedzi eBay Sell Fulfillment API
$sampleApiPayload = [
    'orderId'                => '01-00000-00001',
    'legacyOrderId'          => '01-00000-00001',
    'sellerId'               => 'demo_seller_eu',
    'creationDate'           => '1970-01-01T14:10:00.000Z',
    'lastModifiedDate'       => '1970-01-02T09:15:00.000Z',
    'orderPaymentStatus'     => 'PAID',
    'orderFulfillmentStatus' => 'FULFILLED',
    'salesRecordReference'   => '1001',
    'buyer' => [
        'username' => 'test_buyer_de',
        'taxAddress' => [
            'postalCode'  => '10115',
            'countryCode' => 'DE',
        ],
        'buyerRegistrationAddress' => [
            'contactAddress' => [
                'city'            => 'Berlin',
                'postalCode'      => '10115',
                'countryCode'     => 'DE',
                'stateOrProvince' => 'default',
            ],
        ],
    ],
    'lineItems' => [
        [
            'lineItemId'            => '10000000000001',
            'legacyItemId'          => '110000000001',
            'legacyVariationId'     => '220000000001',
            'sku'                   => 'KB-MECH-75-RED-DE',
            'title'                 => 'Wireless Mechanical Gaming Keyboard 75% RGB Hot-Swap',
            'quantity'              => 2,
            'soldFormat'            => 'FIXED_PRICE',
            'listingMarketplaceId'  => 'EBAY_DE',
            'purchaseMarketplaceId' => 'EBAY_DE',
            'lineItemFulfillmentStatus' => 'FULFILLED',
            'lineItemCost' => [
                'value'    => '138.00',
                'currency' => 'EUR',
            ],
            'total' => [
                'value'    => '138.00',
                'currency' => 'EUR',
            ],
            'deliveryCost' => [
                'shippingCost' => [
                    'value'    => '0.00',
                    'currency' => 'EUR',
                ],
            ],
            'itemLocation' => [
                'location'    => 'Poznan',
                'postalCode'  => '60001',
                'countryCode' => 'PL',
            ],
            'variationAspects' => [
                ['name' => 'Switch Type', 'value' => 'Linear Red'],
                ['name' => 'Layout', 'value' => 'QWERTZ (DE)'],
                ['name' => 'Color', 'value' => 'Matte Black'],
            ],
            'properties' => [
                'buyerProtection' => true,
            ],
            'taxes' => [],
            'appliedPromotions' => [],
            'lineItemFulfillmentInstructions' => [
                'shipByDate'               => '1970-01-04T21:59:59.000Z',
                'guaranteedDelivery'       => false,
                'minEstimatedDeliveryDate' => '1970-01-05T22:00:00.000Z',
                'maxEstimatedDeliveryDate' => '1970-01-07T22:00:00.000Z',
            ],
        ],
    ],
    'cancelStatus' => [
        'cancelState'    => 'NONE_REQUESTED',
        'cancelRequests' => [],
    ],
    'pricingSummary' => [
        'priceSubtotal' => ['value' => '138.00', 'currency' => 'EUR'],
        'deliveryCost'  => ['value' => '0.00', 'currency' => 'EUR'],
        'total'         => ['value' => '138.00', 'currency' => 'EUR'],
    ],
    'paymentSummary' => [
        'refunds' => [],
        'payments' => [
            [
                'amount'             => ['value' => '120.06', 'currency' => 'EUR'],
                'paymentDate'        => '1970-01-01T14:10:01.000Z',
                'paymentMethod'      => 'EBAY',
                'paymentStatus'      => 'PAID',
                'paymentReferenceId' => 'PAY_REF_001',
            ],
        ],
        'totalDueSeller' => ['value' => '120.06', 'currency' => 'EUR'],
    ],
    'totalFeeBasisAmount'  => ['value' => '138.00', 'currency' => 'EUR'],
    'totalMarketplaceFee'  => ['value' => '17.94', 'currency' => 'EUR'],
    'fulfillmentHrefs' => [
        'https://api.ebay.com/sell/fulfillment/v1/order/01-00000-00001/shipping_fulfillment/90000000001',
    ],
    'fulfillmentStartInstructions' => [
        [
            'fulfillmentInstructionsType' => 'SHIP_TO',
            'ebaySupportedFulfillment'    => false,
            'minEstimatedDeliveryDate'    => '1970-01-05T22:00:00.000Z',
            'maxEstimatedDeliveryDate'    => '1970-01-07T22:00:00.000Z',
            'shippingStep' => [
                'shippingServiceCode' => 'DE_ExpressversandAusDemAusland',
                'shipTo' => [
                    'contactAddress' => [
                        'city'        => 'Berlin',
                        'postalCode'  => '10115',
                        'countryCode' => 'DE',
                    ],
                ],
            ],
        ],
    ],
];

$mapper = new OrderMapper();
$normalizedOrder = $mapper->map($sampleApiPayload);

echo json_encode($normalizedOrder, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;