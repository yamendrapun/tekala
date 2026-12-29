# Live demo

The live demo runs on [Laravel Cloud](https://cloud.laravel.com). It sleeps when nobody is there, which keeps the cost low, and wakes up with the next visitor.

## Setup

1. Create an application from this repository, with the root directory `backend` and the region Tokyo. Choose the smallest server that can scale to zero.
2. Add a MySQL database (the smallest one, also with scale to zero) and a **public** storage bucket with the disk name `public`. The pictures of the crafts go there, because files on the server are lost with each update.
3. Set a spending limit.
4. Turn on the scheduler.
5. Enter the commands:

   | | |
   |---|---|
   | Build | `composer install --no-dev --optimize-autoloader && composer website && php artisan optimize` |
   | Deploy | `php artisan migrate --force` |

6. Enter the settings below and deploy.
7. Run `php artisan db:seed --force` once. It adds the crafts, the demo accounts and the made-up customers.
8. In Stripe's test mode, add a webhook to `/api/v1/stripe/webhook` with the events `checkout.session.completed` and `checkout.session.async_payment_succeeded`.

## Settings

| Setting | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | The address of the shop, with `https://` |
| `JWT_SECRET` | A long random text. `php artisan jwt:secret --show` makes one |
| `DEMO_MODE` | `true`. Protects the demo accounts and deletes what visitors left every night |
| `QUEUE_CONNECTION` | `deferred`. Emails go out right after the answer, so no job has to run every minute |
| `CACHE_STORE` | `database` |
| `SESSION_DRIVER` | `array` |
| `MAIL_MAILER` | `array` sends no emails. Sending them needs an own domain, see below |
| `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | The keys of the test mode |

Laravel Cloud adds `APP_KEY` and the settings of the database and the bucket itself.

## Own domain and emails

An own domain can be added at any time. Change `APP_URL` with it. Email services only send for a domain that you own, so until then nobody gets an email, and "Forgot password" doesn't work.

## What is different from a normal shop

- Laravel delivers the finished website. `composer website` builds it and copies it into `backend`.
- Unpaid orders are cancelled once an hour and not every minute, so that the server can sleep.
- One visitor can place 20 orders and open 20 accounts an hour.
