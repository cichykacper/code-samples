<?php

namespace App\Ebay;

/**
 * Normalizuje surową odpowiedź zamówienia z eBay Fulfillment API
 * do spójnej struktury wewnętrznej.
 */
final class OrderMapper
{
    public const STATUS_MAP = [
        'NOT_STARTED'      => 1,
        'IN_PROGRESS'      => 2,
        'FULFILLED'        => 3,
        'CANCEL_REQUESTED' => 4,
        'CANCEL_REJECTED'  => 5,
        'CANCEL_COMPLETED' => 6,
    ];

    public function map(array $ebayOrder): array
    {
        $statusName = $this->resolveStatus($ebayOrder);

        $buyerReg = $ebayOrder['buyer']['buyerRegistrationAddress'] ?? [];$buyerContact = $buyerReg['contactAddress'] ?? $buyerReg;

        $shippingStep =$ebayOrder['fulfillmentStartInstructions'][0]['shippingStep'] ?? [];
        $shipTo =$shippingStep['shipTo']['contactAddress'] ?? [];
        $taxAddress =$ebayOrder['buyer']['taxAddress'] ?? [];

        $deliveryCost = (float) ($ebayOrder['pricingSummary']['deliveryCost']['value'] ?? 0);
        $deliveryDiscount = (float) ($ebayOrder['pricingSummary']['deliveryDiscount']['value'] ?? 0);

        return [
            'external_order_id' => (string) ($ebayOrder['orderId'] ?? ''),
            'source'            => 'ebay',
            'status_code'       => $statusName,
            'status_id'         => self::STATUS_MAP[$statusName] ?? 0, 'created_at'        => (string) ($ebayOrder['creationDate'] ?? ''),
            'currency'          => (string) ($ebayOrder['pricingSummary']['total']['currency'] ?? 'EUR'),
            'total_paid'        => $this->resolvePaidAmount($ebayOrder,$statusName),
            'delivery_cost'     => round($deliveryCost + $deliveryDiscount, 2), 'shipping_service'  => (string) ($shippingStep['shippingServiceCode'] ?? ''),
            'customer' => [
                'username' => (string) ($ebayOrder['buyer']['username'] ?? ''),
                'fullname' => (string) ($buyerReg['fullName'] ?? ''),
                'company'  => (string) ($ebayOrder['buyer']['companyName'] ?? ''),
                'email'    => (string) ($buyerReg['email'] ?? ''),
                'phone'    => (string) ($buyerReg['primaryPhone']['phoneNumber'] ?? ''),
            ],
            'shipping_address' => [
                'street'   => (string) ($shipTo['addressLine1'] ?? ''),
                'city'     => (string) ($shipTo['city'] ?? ''),
                'postcode' => (string) ($shipTo['postalCode'] ?? ''),
                'country'  => (string) ($shipTo['countryCode'] ?? ''),
            ],
            'invoice_address' => [
                'street'   => (string) ($shipTo['addressLine1'] ?? ''),
                'city'     => (string) ($taxAddress['city'] ?? $shipTo['city'] ?? $buyerContact['city'] ?? ''),
                'postcode' => (string) ($taxAddress['postalCode'] ?? $shipTo['postalCode'] ?? ''),
                'country'  => (string) ($taxAddress['countryCode'] ?? $shipTo['countryCode'] ?? ''),
            ],
            'items' => $this->mapLineItems($ebayOrder['lineItems'] ?? []),
        ];
    }

    /**
     * Ustala status zamówienia.
     */
    private function resolveStatus(array $ebayOrder): string
    {
        $status = (string) ($ebayOrder['orderFulfillmentStatus'] ?? 'UNKNOWN');
        $cancelState = (string) ($ebayOrder['cancelStatus']['cancelState'] ?? '');

        if (in_array($cancelState, ['CANCELED', 'IN_PROGRESS'], true)) {
            $requestState = (string) ($ebayOrder['cancelStatus']['cancelRequests'][0]['cancelRequestState'] ?? '');

            return match ($requestState) {
                'COMPLETED' => 'CANCEL_COMPLETED',
                'REJECTED'  => 'CANCEL_REJECTED',
                'REQUESTED' => 'CANCEL_REQUESTED',
                default     => $status,
            };
        }

        return $status;
    }

    private function resolvePaidAmount(array $ebayOrder, string$statusName): float
    {
        if (in_array($statusName, ['IN_PROGRESS', 'FULFILLED'], true)) {
            return (float) ($ebayOrder['pricingSummary']['total']['value'] ?? 0);
        }

        return 0.0;
    }

    /**
     * Mapuje pozycje zamówienia.
     */
    private function mapLineItems(array $lineItems): array
    {
        $grouped = [];

        foreach ($lineItems as $item) {$qty = max(1, (int) ($item['quantity'] ?? 1));$lineTotal = (float) ($item['lineItemCost']['value'] ?? 0);$unitPrice = round($lineTotal / $qty, 2);

            // Łączenie zduplikowanych pozycji tego samego SKU
            $sku = (string) ($item['sku'] ?? '');
            $itemId = (string) ($item['legacyItemId'] ?? '');
            $key =$itemId . '|' . $sku . '\vert{}' .$unitPrice;

            if (isset($grouped[$key])) {$grouped[$key]['quantity'] +=$qty;
                continue;
            }

            $grouped[$key] = [
                'line_item_id' => (string) ($item['lineItemId'] ?? ''),
                'item_id'      => $itemId,
                'variation_id' => (string) ($item['legacyVariationId'] ?? ''),
                'sku'          => $sku,
                'title'        => (string) ($item['title'] ?? ''),
                'attributes'   => $this->formatVariationAspects($item['variationAspects'] ?? []),
                'unit_price'   => $unitPrice,
                'quantity'     => $qty,
            ];
        }

        return array_values($grouped);
    }

    private function formatVariationAspects(array $aspects): string
    {
        $parts = [];
        foreach ($aspects as$aspect) {
            $name = trim((string) ($aspect['name'] ?? ''));
            $value = trim((string) ($aspect['value'] ?? ''));
            if ($name !== '' && $value !== '') {$parts[] = $name . ': ' .$value;
            }
        }

        return implode(', ', $parts);
    }
}