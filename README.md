# Tekala (テカラ)

A demo online shop for handmade crafts from Nepal and Japan, in English and Japanese. Customers can buy with test payments and vote for the products the shop should bring next.

**Te** (手) is "hand" in Japanese and **kala** (कला) is "art" in Nepali.

> The project is not finished yet. The API has accounts, products, pictures, a cart, orders, test payments, reviews, voting and the admin part. The website has the home page, the list with filters and search, the page of each craft with its reviews, the voting page, the cart, the checkout with a test payment, the login, and the customer's own orders, addresses and account. The admin has an overview, the orders, the reviews, the crafts with their pictures and stock, the categories and the votes. A live demo follows.

- [Architecture](docs/architecture.md)
- [API design](docs/api.md)
- [Database design](docs/database.md)
- [Screens](docs/screens.md)

## Tools

- **Backend:** Laravel 13 API with JWT login, PHP 8.5, MySQL 9.7
- **Frontend:** React 19, TypeScript, Vite, React Router, TanStack Query, Tailwind CSS
- Docker for everything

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
