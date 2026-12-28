# Database design

## Overview

```mermaid
erDiagram
    users ||--o{ refresh_tokens : "stays logged in with"
    users ||--o{ addresses : saves
    users |o--o{ orders : places
    users ||--o{ reviews : writes
    users ||--o{ votes : casts
    categories ||--o{ products : groups
    products ||--o{ product_images : shows
    products |o--o{ order_items : "sold as"
    products ||--o{ stock_movements : counts
    products ||--o{ reviews : receives
    products |o--o{ product_ideas : "brought back or created from"
    orders ||--|{ order_items : contains
    orders |o--o{ stock_movements : causes
    product_ideas ||--o{ votes : collects
```

Every table also has `id`, `created_at` and `updated_at`. "Optional" means that the column may be empty.

## Shop

### users

Laravel's own table for accounts, with two more columns.

| Column | Type | Notes |
|---|---|---|
| is_admin | boolean | No by default. Never set from a form. |
| locale | `en` or `ja` | The language of the emails |

### refresh_tokens

Keeps customers logged in. See [Login with JWT](api.md#login-with-jwt).

| Column | Type | Notes |
|---|---|---|
| user_id | link | Deleted with the account |
| family | text | The same for all tokens that come from one login |
| token_hash | text, unique | Never the token itself |
| expires_at | time | |
| used_at | time, optional | A used token must not work again |

### categories

| Column | Type | Notes |
|---|---|---|
| slug | text, unique | Used in the address of the page |
| name_en, name_ja | text | |
| position | number | The order in the menu |

### products

| Column | Type | Notes |
|---|---|---|
| category_id | link | A category with products can't be deleted |
| slug | text, unique | |
| name_en, name_ja | text | |
| description_en, description_ja | long text | |
| origin | `nepal` or `japan` | |
| price | whole yen | Includes tax |
| stock | number, 0 or more | How many can be sold now |
| is_published | boolean | Hides a product without deleting it |

### product_images

| Column | Type | Notes |
|---|---|---|
| product_id | link | Deleted with the product |
| path | text | The large file. The small one has the same name with `-small` |
| alt_en, alt_ja | text | Describes the picture for people who can't see it |
| position | number, 1 or more | The first one is the main picture |

### stock_movements

The history of every change in stock, so that a wrong number can be explained.

| Column | Type | Notes |
|---|---|---|
| product_id | link | A craft that was ordered can't be deleted, so its history stays |
| order_id | link, optional | |
| user_id | link, optional | The admin who changed it by hand |
| change | number | Such as `-2` or `10` |
| reason | `order`, `cancelled`, `restock` or `correction` | |

### reviews

| Column | Type | Notes |
|---|---|---|
| product_id, user_id | links | One review for each customer and product |
| rating | 1 to 5 | |
| comment | long text, optional | |

Only customers with a paid or shipped order of the product can review it. The average is worked out when it is needed and not stored, so it can't be wrong.

## Orders

### addresses

| Column | Type | Notes |
|---|---|---|
| user_id | link | Deleted with the account |
| name, phone | text | |
| postal_code, prefecture, city, line1 | text | The shop only ships inside Japan |
| line2 | text, optional | Building and room |

### orders

| Column | Type | Notes |
|---|---|---|
| number | text, unique | Shown to the customer, and hard to guess |
| user_id | link, optional | Empty after the customer deletes the account |
| status | `pending`, `paid`, `shipped` or `cancelled` | |
| subtotal, shipping_fee, total | whole yen | Include tax |
| tax | whole yen | The part of the total that is tax |
| ship_name, ship_phone, ship_postal_code, ship_prefecture, ship_city, ship_line1, ship_line2 | text | A copy of the address |
| stripe_session_id | text, unique, optional | The payment page at Stripe |
| stripe_payment_intent_id | text, optional | The payment itself, needed to give money back |
| expires_at | time | When an unpaid order is cancelled |
| paid_at, shipped_at, cancelled_at | time, optional | |
| refunded_at | time, optional | When the money went back. The status is then `cancelled` |

### order_items

| Column | Type | Notes |
|---|---|---|
| order_id | link | |
| product_id | link, optional | Empty if the product is deleted later |
| name_en, name_ja | text | A copy from the time of the order |
| unit_price | whole yen | A copy from the time of the order |
| quantity | number, 1 or more | |

A product appears once in each order.

## Voting

### product_ideas

Products that customers can vote for. Only the admin adds them.

| Column | Type | Notes |
|---|---|---|
| product_id | link, optional | A sold-out product, or the new product when it arrives |
| name_en, name_ja | text | |
| description_en, description_ja | long text | |
| origin | `nepal` or `japan` | |
| image_path | text, optional | One picture, saved in the same way as the pictures of products |
| status | `open`, `planned` or `in_shop` | Votes are only possible while it is `open` or `planned` |

### votes

| Column | Type | Notes |
|---|---|---|
| product_idea_id, user_id | links | Unique together, so nobody can vote twice |
| notified_at | time, optional | Stops the same email from being sent twice |

## Decisions

**Prices are whole yen and include tax.** Yen has no decimals, and shops in Japan must show the price with tax. Everything here has 10% tax, so the tax inside a total is `total * 10 / 110`, rounded down.

**Orders keep a copy of names, prices and the address.** An old order must not change when a product gets a new price or a customer moves.

**The cart is on the customer's device, not in a table.** Visitors can fill it before they log in, and a mobile app could do the same. It holds only product ids and quantities. The server looks up every price and checks the stock, both in the cart and again when the order is placed. The cost is that a cart doesn't follow the customer to another device.

**Stock goes down when the order is placed, not when it is paid.** The server locks the product rows, checks the stock and creates the order in one transaction, so two people can't buy the last item. If the order isn't paid within 30 minutes (`expires_at`), it is cancelled and the stock goes back.

**Shipping is ¥600, and free from ¥10,000.** The fee is copied into the order, so a new fee doesn't change old orders.

**Only Stripe can mark an order as paid.** Stripe tells the server directly. A visit to the "thank you" page proves nothing.

**`stock` is stored, and also explained by `stock_movements`.** Adding up the history for every product page would be slow. Both are always changed together, and a test checks that they agree.

**Two languages are two columns.** With only English and Japanese this is easier to read and search than a separate translations table. A third language would be a reason to change it. The original Nepali name of a craft, such as ढाका, is part of the description.
