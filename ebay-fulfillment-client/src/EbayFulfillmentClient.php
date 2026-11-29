<?php

namespace App\Ebay;

use RuntimeException;

/**
 * Klient HTTP dla eBay Sell Fulfillment API.
 */
final class EbayFulfillmentClient {
    private const BASE_URL = 'https://api.ebay.com';
    private const TIMEOUT_SECONDS = 15;

    private string $accessToken;

    private $onTokenRefresh;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $refreshToken,
        string $accessToken = '',
        ?callable $onTokenRefresh = null
    ) {
        $this->accessToken = $accessToken;
        $this->onTokenRefresh = $onTokenRefresh;
    }

    /**
     * Pobiera wszystkie zamówienia zmodyfikowane po wskazanej dacie.
     */
    public function fetchOrdersSince(string $isoDateUtc, int $pageSize = 100): array {
        $allOrders = [];
        $offset = 0;
        $limit = max(1, min(200, $pageSize));

        do {
            $response = $this->request('GET', '/sell/fulfillment/v1/order', [
                'filter' => sprintf('lastmodifieddate:[%s..]', $isoDateUtc),
                'limit' => $limit,
                'offset' => $offset,
            ]);

            $orders = is_array($response['orders'] ?? null) ? $response['orders'] : [];
            $allOrders = array_merge($allOrders, $orders);
            $offset += $limit;
        } while (count($orders) === $limit);

        return $allOrders;
    }

    /**
     * Pobiera szczegóły pojedynczego zamówienia.
     */
    public function getOrder(string $orderId): array {
        return $this->request('GET', '/sell/fulfillment/v1/order/' . rawurlencode($orderId));
    }

    /**
     * Wysyła numer przesyłki i kod przewoźnika dla zamówienia.
     */
    public function addShippingFulfillment(string $orderId, string $carrierCode, string $trackingNumber, array $lineItems): array {
        return $this->request(
            'POST',
            '/sell/fulfillment/v1/order/' . rawurlencode($orderId) . '/shipping_fulfillment',
            [],
            [
                'lineItems' => $lineItems,
                'shippingCarrierCode' => $carrierCode,
                'trackingNumber' => $trackingNumber,
            ]
        );
    }

    /**
     * Wykonuje żądanie HTTP. W przypadku wygaśnięcia tokena (HTTP 401)
     * automatycznie pobiera nowy access_token i ponawia zapytanie jeden raz.
     */
    private function request(string $method, string $endpoint, array $query = [], ?array $body = null): array {
        if ($this->accessToken === '') {
            $this->refreshAccessToken();
        }

        $url = self::BASE_URL . $endpoint;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $response = $this->executeCurl($method, $url, $this->accessToken, $body);

        // Jeśli token wygasł (401) - ponawia żądanie
        if ($response['httpCode'] === 401) {
            $this->refreshAccessToken();
            $response = $this->executeCurl($method, $url, $this->accessToken, $body);
        }

        if ($response['httpCode'] < 200 || $response['httpCode'] >= 300) {
            throw new RuntimeException(
                sprintf('eBay API error (HTTP %d): %s', $response['httpCode'], $response['raw'])
            );
        }

        if ($response['raw'] === '') {
            return [];
        }

        $decoded = json_decode($response['raw'], true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Nieprawidłowa odpowiedź JSON z eBay API.');
        }

        return $decoded;
    }

    /**
     * Wymienia refresh_token na nowy access_token przez OAuth2.
     */
    private function refreshAccessToken(): void {
        $url = self::BASE_URL . '/identity/v1/oauth2/token';
        $authHeader = 'Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret);

        $postFields = http_build_query([
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->refreshToken,
            'scope' => 'https://api.ebay.com/oauth/api_scope/sell.fulfillment',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: ' . $authHeader,
            ],
        ]);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Błąd połączenia OAuth2 z eBay: ' . $error);
        }

        $data = json_decode($raw, true);
        if ($httpCode !== 200 || empty($data['access_token'])) {
            throw new RuntimeException(sprintf('Nie udało się odświeżyć tokena (HTTP %d).', $httpCode));
        }

        $this->accessToken = (string) $data['access_token'];

        if ($this->onTokenRefresh !== null) {
            ($this->onTokenRefresh)($this->accessToken, (int) ($data['expires_in'] ?? 7200));
        }
    }


    private function executeCurl(string $method, string $url, string $token, ?array $body): array {
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
        }

        $ch = curl_init();
        curl_setopt_array($ch, $options);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Błąd cURL podczas połączenia z eBay API: ' . $error);
        }

        return [
            'httpCode' => $httpCode,
            'raw' => $raw,
        ];
    }
}