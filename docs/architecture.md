# Architecture

```mermaid
flowchart LR
    web[React website] --> api[Laravel API]
    app[Mobile app, maybe later] -.-> api
    api --> db[(MySQL)]
    api --> stripe[Stripe]
    stripe -- order is paid --> api
    api --> mail[Emails]
```

Both parts are in one repository:

| Folder | What it does |
|---|---|
| `backend/` | The Laravel API. All rules for prices, stock, orders, votes and permissions |
| `frontend/` | The React website. Shows what the API sends, and never decides a price or a stock level |
| `docs/` | The design |

## One address

The browser sees the website and the API at the same address. On a developer's computer, Vite passes `/api` and `/storage` on to Laravel. Online, Laravel delivers the finished React files itself, so there is only one server to run, and no cross-origin (CORS) setup.

## Decisions

**An API instead of Inertia.** Inertia would be less work for one website. The API keeps the rules apart from the pages, so that a mobile app could use them too.

**React with Vite instead of Next.js.** Laravel is already the server, so a second one would mostly pass data along. The cost is that search engines find the product pages less easily. A real shop should think about this again.

**Login with JWT.** A short-lived access token and a refresh token, explained in the [API design](api.md#login-with-jwt). It works the same for the website and a mobile app. The cost is more code than Laravel Sanctum, whose cookie login would be simpler for a website alone.

**Every address starts with `/api/v1`.** An old mobile app must keep working after the API changes.

**The language is sent with each request.** The website sends `Accept-Language: en` or `ja`, and the API answers in that language. The rest of the request stays the same.

**A scheduler cancels unpaid orders.** Every minute it looks for orders that were not paid in time. In Docker it is the `scheduler` service. Online it needs one cron job that runs `php artisan schedule:run`. The [live demo](live-demo.md) does this only once an hour, so that its server can sleep.

**Emails wait in a queue.** They are saved in the database, and the scheduler sends them every minute. If the mail server is down, the payment still goes through and the email is tried again. No second program has to run all the time. The live demo sends them right after the answer, without trying again.
