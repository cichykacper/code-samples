# PrestaShop — Rekomendacje w koszyku według daty wysyłki
Przykładowy moduł do PrestaShop 1.7 / 8 wyświetlający w koszyku propozycje innych produktów dostępnych w tych samych terminach dostawy.

## Problem i działanie
Moduł sprawdza terminy wysyłki wariantów dodanych do koszyka i podpowiada w jego stopce inne dostępne produkty na ten sam dzień — ułatwiając klientowi dodanie kolejnych pozycji bez dodatkowych kosztów dostawy.

> **Kontekst danych:** Kod obejmuje wyłącznie warstwę Front Office. Tabela `ps_delivery_slots` powinna być zasilana z zewnątrz — przez panel zarządzania harmonogramem w Back Office.

## Najważniejsze elementy w kodzie
* **Hooki PrestaShop:** `displayShoppingCartFooter` do renderowania sekcji oraz `actionFrontControllerSetMedia` do warunkowego ładowania skryptów wyłącznie na stronie koszyka.
* **SQL:** zbiorcze zapytanie po daty dla produktów z koszyka.
* **Smarty i JS:** przygotowanie linków po stronie PHP, escapowanie zmiennych w `.tpl` oraz inicjalizacja karuzeli Slick.
