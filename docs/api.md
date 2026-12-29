# API design

Base address: `/api/v1`. Everything is JSON.

## Rules

| Topic | Rule |
|---|---|
| Names | Plural nouns, such as `/products`. The method says what happens: `GET` reads, `POST` creates, `PATCH` changes, `DELETE` removes |
| One item | `{ "data": { ... } }` |
| A list | `{ "data": [ ... ], "links": { ... }, "meta": { ... } }`. See [Pagination](#pagination) |
| Filters | `?origin=nepal&category=paper&min_price=1000&in_stock=1&search=bowl` |
| Sorting | `?sort=price`, or `?sort=-price` for highest first |
| Language | The header `Accept-Language: en` or `ja`. English if it is missing |
| Money | Whole yen with tax, as a number: `4800` |
| Times | ISO 8601 in UTC: `2026-12-28T12:00:00Z` |
| Limits | 60 requests a minute. Login and other sensitive requests have a lower limit |

### Pagination

Every list that can grow is sent in pages: products, reviews, orders, product ideas and all admin lists. Only categories, photo credits and a customer's addresses come all at once, because there are only a few.

| Parameter | Notes |
|---|---|
| `page` | Starts at 1 |
| `per_page` | 12 by default, 50 at most, so that nobody can ask for the whole database |

```json
{
  "data": [],
  "links": { "first": "...?page=1", "last": "...?page=2", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "last_page": 2, "per_page": 12, "total": 24 }
}
```

The links keep the filters and the sorting. A page after the last one gives an empty `data`, not an error.

### Errors

Every error has a `message` in the customer's language. Errors in a form also say which field is wrong.

```json
{
  "message": "The email field is required.",
  "errors": { "email": ["The email field is required."] }
}
```

| Code | Meaning |
|---|---|
| 401 | Not logged in, or the access token is too old |
| 403 | Logged in, but not allowed |
| 404 | Doesn't exist, or belongs to another customer |
| 409 | Not possible any more, such as a craft that has just sold out |
| 422 | Something in the request is wrong |
| 429 | Too many requests |

Another customer's order gives 404 and not 403, so that nobody can find out which orders exist.

## Login with JWT

There are two tokens:

| | Access token | Refresh token |
|---|---|---|
| What it is | A JWT | A long random text |
| Works for | 15 minutes | 14 days |
| Sent in | The header `Authorization: Bearer ...` | An `HttpOnly` cookie, only to `/api/v1/auth` |
| Kept by the website in | Memory, never `localStorage` | The cookie, which JavaScript can't read |
| Kept by the server | No | Yes, but only its hash |

1. Login gives both tokens.
2. When the access token is too old, the website asks `/auth/refresh` for a new one. The customer doesn't notice.
3. Each refresh token is replaced by a new one when it is used. If an old one comes back later, somebody may have stolen it, so that login ends. Logins on other devices go on. An old token still works for 30 seconds, because two open tabs may send the same one.
4. Logout deletes the refresh token and blocks the access token.

Login, registration and refresh give the same answer:

```json
{
  "data": {
    "user": { "id": 1, "name": "Hana Sato", "email": "hana@example.com", "locale": "en", "is_admin": false, "is_demo": false },
    "access_token": "eyJ0eXAi...",
    "token_type": "Bearer",
    "expires_in": 900
  }
}
```

A wrong email and a wrong password give the same 422 error, so that a stranger can't find out who has an account. After five tries in a minute, the answer is 429.

**Why two tokens?** A JWT is hard to take back once it has been given out. It is therefore short-lived, and the refresh token, which the server can delete at any time, keeps the customer logged in.

A mobile app would get the refresh token in the answer instead of a cookie, and keep it in the phone's secure storage.

## Account

**Forgot password.** `POST /auth/forgot-password` takes an `email` and always answers 204, with or without such an account. The email has a link that works once and for 60 minutes. Only its hash is saved, and the email is encrypted while it waits in the queue. The token is after the `#` of the link, because browsers never send that part to a server, so it can't end up in log files.

`POST /auth/reset-password` takes `email`, `token` and the new `password`. It logs out all devices, and the customer logs in again. A wrong, old or used link gives 422.

**Changes.** `PATCH /me` takes `name`, `locale`, `email` and `password`, all optional. A new email or password also needs `current_password`, so that nobody can take over the account on an open computer. The old email address always gets a warning. A new password logs out all other devices.

An access token that was given out before still works until it expires, 15 minutes at most.

**Deleting.** `DELETE /me` takes `current_password`. Addresses, reviews and votes are deleted too. Orders stay for the books, with their copy of the address, but without a link to an account. Unpaid orders are cancelled first. While a paid order has not been sent, or for an admin, the answer is 409.

All of these allow five tries a minute.

## Products

`GET /products` takes these parameters. All are optional, and they work together. A wrong value gives a 422 error.

| Parameter | Notes |
|---|---|
| `search` | Every word must be in the name or description, in either language |
| `category` | The slug of a category |
| `origin` | `nepal` or `japan` |
| `min_price`, `max_price` | Whole yen |
| `in_stock` | `1` leaves out what is sold out |
| `sort` | `price`, `-price`, `created_at` or `-created_at`. Newest first without it |

Each craft in the list looks like this. `image` is `null` when there is no picture, and `rating` is `null` until somebody writes a review.

```json
{
  "id": 1,
  "slug": "dhaka-scarf",
  "name": "Dhaka scarf",
  "origin": "nepal",
  "price": 4800,
  "stock": 8,
  "rating": 4.5,
  "reviews_count": 12,
  "category": { "slug": "textiles", "name": "Textiles" },
  "image": { "url": "https://.../01k….webp", "small_url": "https://.../01k…-small.webp", "alt": "A folded scarf" }
}
```

`GET /products/{slug}` adds `description`, `images` and `product_idea`, the [vote](#voting) to bring the craft back, or `null`. `can_review` says if this customer can write a review now, and is `null` for a visitor. `my_review` is the customer's own review, or `null`. A hidden craft gives 404.

## Cart

`POST /cart/quote` prices a cart and saves nothing. It works without a login.

```json
{ "items": [{ "product_id": 1, "quantity": 2 }] }
```

The answer has `subtotal`, `shipping_fee`, `total`, `tax` and `free_shipping_from`, and for each item its `total`, its `product` and a `problem`. While any item has a problem, `can_order` is `false`.

| `problem` | Meaning |
|---|---|
| `null` | Everything is fine |
| `not_enough_stock` | There are fewer left. `product.stock` says how many |
| `sold_out` | None are left |
| `unavailable` | No longer for sale. `product` is `null` |

## Orders

`POST /orders` takes the same `items`, the `address_id` of a saved address, and the `total` that the customer saw in the cart. If a price has changed since then, the answer is 409 and nobody pays a price they didn't see. It is also 409 when a craft has sold out.

A new order is `pending`, and its crafts are kept until `expires_at`, 30 minutes later. An unpaid order can be cancelled by the customer. After 30 minutes, the shop cancels it.

## Payment

`POST /orders/{number}/payment` answers with the address of a payment page at Stripe:

```json
{ "data": { "url": "https://checkout.stripe.com/..." } }
```

1. The website sends the customer to that page. Asking again gives the same page.
2. The customer pays with a card. The shop never sees the card number.
3. Stripe tells the API through `POST /stripe/webhook`. Only this makes the order `paid`. The message is signed, and one without a valid signature gives 400.
4. The customer gets an email.

A visit to the "thank you" page proves nothing, because anybody can open that address.

Before an order is cancelled, the API closes its payment page at Stripe. If the customer has paid in the same moment, the order becomes `paid` and is not cancelled. If Stripe can't be reached, the order stays as it is and the shop tries again a minute later, so nobody can pay for a cancelled order.

The answer is 409 when the order can't be paid any more, and 503 when Stripe can't be reached.

## Reviews

`GET /products/{slug}/reviews` shows the newest reviews first. `?rating=5` shows only those with five stars.

```json
{
  "id": 1,
  "rating": 5,
  "comment": "Light and warm.",
  "author": "H. S.",
  "is_mine": false,
  "created_at": "2026-12-28T12:00:00Z"
}
```

Everybody can read reviews, so `author` has only the initials.

`POST /products/{slug}/reviews` takes a `rating` from 1 to 5 and an optional `comment` of up to 1000 characters. The customer must have an order with this craft that is `paid` or `shipped`. Without one, or after a first review, the answer is 409.

Customers can change or delete their own review. The admin can delete any review, but not change it, because nobody should put words in a customer's mouth.

## Voting

`GET /product-ideas` shows what customers can vote for, the most votes first. It works without a login.

| Parameter | Notes |
|---|---|
| `status` | `open`, `planned` or `in_shop`. Without it, only `open` and `planned` |
| `sort` | `votes`, `-votes`, `created_at` or `-created_at` |

```json
{
  "id": 1,
  "name": "Wind chime",
  "description": "A glass wind chime ...",
  "origin": "japan",
  "status": "open",
  "votes_count": 12,
  "has_voted": true,
  "product_slug": null
}
```

`has_voted` is `null` for a visitor. If the access token is too old, the customer counts as a visitor here, because the list is for everybody. `product_slug` is a craft in the shop that belongs to the idea.

A customer has one vote for each idea and can take it back. Both requests answer with the idea and its new number of votes. Once the craft is in the shop, voting is over and the answer is 409.

## Admin

Every request looks up in the database if the account is an admin. The token doesn't say so, because an old token would keep the right for up to 15 minutes. Everybody else gets 403.

**Demo accounts.** The live demo has `DEMO_MODE=true`, and everybody knows the password of `customer@example.com` and `admin@example.com`. These two can then look at everything, but every change to the account, its addresses or the admin part gives 409. The demo admin sees only the initials of other customers, without their email and address, and can search orders only by number. `is_demo` in the account tells the website to explain this. Other accounts keep all their rights. Every night, the live demo deletes the accounts of all visitors, and all orders, reviews and votes.

**Crafts.** A new craft is hidden and has a stock of 0. The admin gets both languages at once, such as `name_en` and `name_ja`, and finds crafts by `id`, because the slug can change. `GET /admin/products` takes the same parameters as the shop, and also `is_published` and `sort=stock`. A craft that was ordered can't be deleted, only hidden, or its history would be lost. A category with crafts can't be deleted either. Both give 409.

**Stock.** `POST /admin/products/{id}/stock` takes how many come or go, not the new number, so that a sale in the same moment is not overwritten:

```json
{ "change": 10, "reason": "restock" }
```

`reason` is `restock` or `correction`. The history shows who did it. A stock below 0 gives 409.

**Orders.** `GET /admin/orders` takes `status` and `search`, which looks for an order number, name or email.

| Status | Ship | Cancel |
|---|---|---|
| `pending` | 409 | Cancelled, and the stock goes back |
| `paid` | Shipped, with an email | All the money goes back through Stripe, then the same, with an email |
| `shipped` | 409 | 409 |
| `cancelled` | 409 | 409 |

If Stripe can't be reached, the answer is 503 and the order stays `paid`. Trying again is safe, because Stripe pays back only once.

**Ideas to vote for.** Only the admin adds them. When a craft arrives, the admin links it and closes the vote in one request:

```json
{ "status": "in_shop", "product_id": 25 }
```

Everybody who voted then gets one email. The craft must be visible and in stock, or the answer is 409. After that, `status` and `product_id` can't change any more. To bring the same craft back another time, the admin adds a new idea.

**Overview.** `GET /admin/overview` has the `sales` of today and of the last 30 days without refunded orders, the number of `orders_to_ship`, and up to 10 crafts with `low_stock`, which means 3 or fewer. A day starts at midnight in Japan.

## Pictures

The admin sends a picture as a form (`multipart/form-data`) with the file in `image`, and for a craft also `alt_en` and `alt_ja`. These describe the picture for people who can't see it.

- JPEG, PNG or WebP, up to 10 MB, with 400 to 6000 pixels on each side. The API looks into the file and doesn't trust its name.
- Every picture is drawn again and saved as WebP in two sizes: `url` with up to 1600 pixels and `small_url` with up to 600, for lists. This also removes hidden data, such as the place where a phone took the photo.
- A craft has up to 8 pictures. The one with `position` 1 is the main picture. `PATCH /admin/images/{id}` with a new `position` moves the others.
- An idea has one picture. A new one replaces it.
- A new picture always gets a new file name, so browsers never show an old one.

## Addresses

The shop only ships inside Japan. `prefecture` is the Japanese name, such as `東京都`. `phone` and `postal_code` may be written with or without hyphens and in wide digits. A customer can save 10 addresses.

## Requests

### Everybody

| Request | What it does |
|---|---|
| `GET /status` | Shows if the API works, and with `is_demo` if this is the live demo |
| `GET /categories` | All categories |
| `GET /products` | Crafts, with filters, search and sorting |
| `GET /products/{slug}` | One craft |
| `GET /products/{slug}/reviews` | Its reviews |
| `POST /cart/quote` | Prices, shipping, tax and stock for the cart on the device |
| `GET /product-ideas` | Crafts to vote for |
| `GET /photo-credits` | Photographers and licences of the demo photos |

### Account

| Request | What it does |
|---|---|
| `POST /auth/register` | Create an account |
| `POST /auth/login` | Log in |
| `POST /auth/refresh` | Get a new access token |
| `POST /auth/logout` | Log out |
| `POST /auth/forgot-password`, `POST /auth/reset-password` | Choose a new password |
| `GET /me`, `PATCH /me`, `DELETE /me` | Show, change or delete the own account |

### Customers

| Request | What it does |
|---|---|
| `GET /addresses`, `POST /addresses`, `PATCH /addresses/{id}`, `DELETE /addresses/{id}` | Own addresses |
| `GET /orders`, `GET /orders/{number}` | Own orders |
| `POST /orders` | Place an order |
| `POST /orders/{number}/payment` | Get the Stripe payment page |
| `POST /orders/{number}/cancel` | Cancel an unpaid order |
| `POST /products/{slug}/reviews` | Review a craft they bought |
| `PATCH /reviews/{id}`, `DELETE /reviews/{id}` | Own reviews |
| `PUT /product-ideas/{id}/vote`, `DELETE /product-ideas/{id}/vote` | Vote, or take the vote back |

Voting is `PUT` because sending it twice gives the same result as sending it once.

### Admin

All start with `/admin` and need an admin account.

| Request | What it does |
|---|---|
| `GET /admin/overview` | Sales and what needs attention |
| `/admin/categories`, `/admin/categories/{id}` | List, create, change and delete |
| `/admin/products`, `/admin/products/{id}` | List, show, create, change and delete |
| `POST /admin/products/{id}/images` | Add a picture |
| `PATCH /admin/images/{id}`, `DELETE /admin/images/{id}` | Change its text or position, or delete it |
| `GET /admin/products/{id}/stock`, `POST /admin/products/{id}/stock` | Stock history, or a change by hand |
| `GET /admin/orders`, `GET /admin/orders/{number}` | All orders |
| `POST /admin/orders/{number}/ship`, `POST /admin/orders/{number}/cancel` | Send an order, or cancel it and give the money back |
| `/admin/product-ideas`, `/admin/product-ideas/{id}` | List with votes, show, create, change and delete |
| `POST /admin/product-ideas/{id}/image`, `DELETE /admin/product-ideas/{id}/image` | Set, replace or delete the picture of an idea |
| `GET /admin/reviews`, `DELETE /admin/reviews/{id}` | All reviews, with `?rating=`, and delete one |

### Stripe

| Request | What it does |
|---|---|
| `POST /stripe/webhook` | Stripe reports a payment. Refused without Stripe's signature |

## Testing with Postman

Import both files from [docs/postman](postman) and choose the environment **Tekala local**. **Log in** saves the access token for the other requests. The folder **Admin** has its own login.
