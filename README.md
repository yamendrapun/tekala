# Tekala (テカラ)

A demo online shop for handmade crafts from Nepal and Japan, in English and Japanese. Customers can buy with test payments and vote for the products the shop should bring next.

**Te** (手) is "hand" in Japanese and **kala** (कला) is "art" in Nepali.

> The project is just starting. The API has accounts, products, a cart and orders. The shop itself is not built yet.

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

The last command adds 24 crafts and two demo accounts, `customer@example.com` and `admin@example.com`, both with the password `password`.

| Address | What it is |
|---|---|
| <http://localhost:8110> | The website |
| <http://localhost:8111/api/v1/status> | The API, for Postman |
| <http://localhost:8111/telescope> | Telescope, which shows every request, query and error. Only in development |
| <http://localhost:8028> | Emails (Mailpit) |
| <http://localhost:8112> | phpMyAdmin, after `docker compose up -d phpmyadmin`. Log in as `tekala` with the password `local-only` |

To stop everything, run `docker compose --profile tools down`. Adding `-v` deletes the database too.

## Checks

```sh
docker compose exec api composer check   # code style, types and tests of the API
docker compose exec web npm run check    # code style, types, tests and build of the website
```

GitHub runs the same checks for every pull request.

## Postman

Import both files from [docs/postman](docs/postman) and choose the environment **Tekala local**.
