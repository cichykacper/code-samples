# eBay Sell Fulfillment API — Klient REST i maper zamówień

Przykładowy klient do pobierania zamówień z eBay API, wysyłania numerów przesyłek oraz normalizacji danych zamówienia do ujednoliconego formatu.

## Problem i działanie
Odpowiedzi z eBay Fulfillment API mają rozbudowaną strukturę, a komunikacja wymaga obsługi wygasających tokenów OAuth2 i paginacji. Klient automatyzuje pobieranie zamówień oraz odświeżanie autoryzacji, a osobny maper przekształca pobrane dane w spójny format.

> **Kontekst uruchomienia:** Plik `example.php` demonstruje działanie mapera na przykładowym payloadzie zgodnym ze strukturą eBay API (`php example.php`), bez konieczności podawania kluczy dostępowych.

## Najważniejsze elementy w kodzie
- **OAuth2 i cURL:** automatyczne odświeżanie `access_token` przy odpowiedzi `HTTP 401`, callback `onTokenRefresh` do zapisu nowego tokena.
- **Paginacja i fulfillment:** pobieranie zamówień paczkami (`limit` / `offset`) oraz metoda do przekazywania numerów przesyłek.
- **Mapowanie danych:** rozdzielenie warstwy HTTP od logiki biznesowej, normalizacja danych zamówienia do ujednoliconego formatu.

## Przykładowy wynik (`php example.php`)
```json
{
    "external_order_id": "01-00000-00001",
    "source": "ebay",
    "status_code": "FULFILLED",
    "status_id": 3,
    "created_at": "1970-01-01T14:10:00.000Z",
    "currency": "EUR",
    "total_paid": 138,
    "delivery_cost": 0,
    "shipping_service": "DE_ExpressversandAusDemAusland",
    "customer": {
        "username": "test_buyer_de",
        "fullname": "",
        "company": "",
        "email": "",
        "phone": ""
    },
    "shipping_address": {
        "street": "",
        "city": "Berlin",
        "postcode": "10115",
        "country": "DE"
    },
    "invoice_address": {
        "street": "",
        "city": "Berlin",
        "postcode": "10115",
        "country": "DE"
    },
    "items": [
        {
            "line_item_id": "10000000000001",
            "item_id": "110000000001",
            "variation_id": "220000000001",
            "sku": "KB-MECH-75-RED-DE",
            "title": "Wireless Mechanical Gaming Keyboard 75% RGB Hot-Swap",
            "attributes": "Switch Type: Linear Red, Layout: QWERTZ (DE), Color: Matte Black",
            "unit_price": 69,
            "quantity": 2
        }
    ]
}
```
