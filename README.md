# Tekala (テカラ)

A demo online shop for handmade crafts from Nepal and Japan, in English and Japanese. A Laravel API and a React website, built as a portfolio project.

**Te** (手) is "hand" in Japanese and **kala** (कला) is "art" in Nepali.

**[Try the live demo](https://tekala.laravel.cloud)**. On the login page you can enter as a customer or as the admin with one click. The server sleeps when nobody is there, so the first page can take a few seconds.

![The home page with the newest crafts](docs/images/home.webp)

## What you can do

- **Shop:** search and filter the crafts, fill a cart, and pay with a test card. No real money is ever moved.
- **Review:** customers can review the crafts that they bought.
- **Vote:** customers choose which crafts the shop should bring next, and get an email when one arrives.
- **Manage:** the admin ships and refunds orders, and looks after crafts, pictures, stock, votes and reviews.

| A craft | The cart |
|---|---|
| ![A tea bowl with its price, stock and rating](docs/images/craft.webp) | ![The cart with shipping, tax and total](docs/images/cart.webp) |
| **The vote** | **The shop in Japanese** |
| ![Three crafts that customers can vote for](docs/images/vote.webp) | ![The list of crafts with filters, in Japanese](docs/images/shop-japanese.webp) |
| **Admin: overview** | **Admin: orders** |
| ![Sales, orders to ship and crafts with low stock](docs/images/admin.webp) | ![The list of orders with search and filters](docs/images/admin-orders.webp) |

On a phone:

| Home | Cart | Reviews |
|---|---|---|
| ![The home page on a phone](docs/images/phone-home.webp) | ![The cart on a phone](docs/images/phone-cart.webp) | ![Reviews in Japanese and English on a phone](docs/images/phone-reviews.webp) |

## Built with

- **Backend:** Laravel 13, PHP 8.5, MySQL 9.7, JWT login, Stripe
- **Frontend:** React 19, TypeScript, Vite, React Router, TanStack Query, Tailwind CSS
- **Quality:** PHPUnit, Larastan, Pint, Vitest and oxlint, run by GitHub Actions for every pull request
- Docker for development, Laravel Cloud for the live demo

## Worth a look in the code

- **The last item is never sold twice.** An order locks its crafts in the database until it is saved, and every change of a stock number is written to a history. See [`PlaceOrder.php`](backend/app/Actions/Orders/PlaceOrder.php) and [`ChangeStock.php`](backend/app/Actions/Stock/ChangeStock.php).
- **A stolen login ends itself.** The access token lives only in memory, and each refresh token works once. If an old one is used again later, the whole login ends. See [`RotateRefreshToken.php`](backend/app/Actions/Auth/RotateRefreshToken.php).
- **Only Stripe can mark an order as paid.** The website can't, and a repeated message from Stripe changes nothing. See [`MarkOrderPaid.php`](backend/app/Actions/Orders/MarkOrderPaid.php).
- **The API is ready for a mobile app.** It has versions, pages and clear errors, and doesn't depend on the website. See the [API design](docs/api.md).
- **A new admin address can't be left open by mistake.** A test goes through the real list of addresses. See [`AdminAccessTest.php`](backend/tests/Feature/Admin/AdminAccessTest.php).
- **A public demo stays safe.** Demo accounts can look at everything but not change it, and what visitors leave is deleted every night. See [`ResetDemo.php`](backend/app/Actions/ResetDemo.php).

More about the design: [architecture](docs/architecture.md), [API](docs/api.md), [database](docs/database.md), [screens](docs/screens.md) and [live demo](docs/live-demo.md).

## Setup

You only need [Docker](https://www.docker.com/products/docker-desktop/).

```sh
docker compose up -d
docker compose exec api composer setup
docker compose exec api php artisan db:seed
```

The last command adds 24 crafts with photos, orders and reviews of six made-up customers, and two demo accounts, `customer@example.com` and `admin@example.com`, both with the password `password`. On your computer they can change everything. For a public demo, set `DEMO_MODE=true` in `backend/.env`, and they can only look. The live demo then also deletes everything that visitors left, every night at 4:00 in Japan (`php artisan demo:reset`).

If you set up the project before it had photos, add them with `docker compose exec api php artisan db:seed --class=PhotoSeeder`. For the orders and reviews, use `--class=DemoActivitySeeder`.

| Address | What it is |
|---|---|
| <http://localhost:8110> | The website |
| <http://localhost:8111/api/v1/status> | The API, for Postman |
| <http://localhost:8111/telescope> | Telescope, which shows every request, query and error. Only in development |
| <http://localhost:8028> | Emails (Mailpit) |
| <http://localhost:8112> | phpMyAdmin, after `docker compose up -d phpmyadmin`. Log in as `tekala` with the password `local-only` |

To stop everything, run `docker compose --profile "*" down`. Adding `-v` deletes the database too.

## Photos

The photos are from [Wikimedia Commons](https://commons.wikimedia.org), [Unsplash](https://unsplash.com) and [Pexels](https://www.pexels.com), cropped and made smaller. They keep their own licences. The photographers and licences are in [`photos.php`](backend/database/data/photos.php) and on the page "Photo credits" of the website.

## Payments

Payments use [Stripe](https://stripe.com) in test mode, so no real money is ever moved. Keys for real money are refused. Everything else works without this setup.

1. Create a free Stripe account and copy the **secret key** of the test mode. It starts with `sk_test_`.
2. Write it into `backend/.env` as `STRIPE_SECRET`.
3. Run `docker compose run --rm --entrypoint sh stripe -c 'stripe listen --api-key "$STRIPE_SECRET" --print-secret'` and write the answer, which starts with `whsec_`, into `backend/.env` as `STRIPE_WEBHOOK_SECRET`.
4. Run `docker compose up -d stripe`. It passes Stripe's messages on to the API.

Pay with the card number `4242 4242 4242 4242`, any date in the future and any three digits.

## Checks

```sh
docker compose exec api composer check   # code style, types and tests of the API
docker compose exec web npm run check    # code style, types, tests and build of the website
```

GitHub runs the same checks for every pull request.

## Postman

Import both files from [docs/postman](docs/postman) and choose the environment **Tekala local**.
