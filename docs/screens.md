# Screens

Simple sketches that show what goes where. They are not the final design.

![Sketches of the home, shop, product, cart, checkout, voting, order and admin screens, and four phone screens](screens.png)

The sketches are made in [screens.html](screens.html).

## Decisions

- **One country and one kind of craft at a time.** With 24 crafts, choosing several would only make the filters harder to use. They are in the address of the page, so the back button works and a list can be shared.
- **A craft without a photo shows a pattern.** Woven diamonds for Nepal, waves for Japan.
- **Photo credits have their own page.** The footer links to it, because many licences ask to name the photographer.
- **A sold-out craft leads to voting.** Instead of a dead end, customers can ask for it to come back.
- **Shipping and tax are shown in the cart.** Nobody should find a surprise at the last step.
- **The cart is saved in the browser, with only ids and quantities.** Names, prices and stock always come from the API, so an old cart never shows an old price.
- **After ordering, the customer goes to the order first and then to the payment page.** The back button of the payment page leads to the order, where "Pay now" is waiting.
- **The "thank you" page asks the API if the order is paid.** The address of the page alone proves nothing.
- **Cancelling an order and removing an address ask once more, right where the button was.** The keyboard starts at "No".
- **Email, password and deleting the account are closed at first.** They are rare, and each one needs the current password.
- **The customer's own review is above the list.** There it can be changed or removed, even when it is on a later page.
- **The page says why there is no form for a review.** A visitor can log in, and everybody else reads that only buyers can write one.
- **After a vote, the list keeps its order.** Otherwise the card would jump away from under the mouse. The new order comes with the next visit.
- **A sold-out craft has the vote on its own page.** The customer doesn't have to look for it on the voting page.
- **Shipping and paying back ask once more.** Both send an email or money and can't be undone, so the question names the amount.
- **The keyboard starts at the content of each new page.** A filter or a tab changes only the list, so there it stays where it is.
- **A page with a bug says so and keeps the menu.** Without that, the visitor would see an empty page.
- **A demo account says at once what it can't do.** The forms are still there, because visitors should see them.
- **A new craft starts hidden.** It gets its pictures and stock first, and the admin then shows it.
- **Closing a vote has its own button.** It emails everybody who voted and can't be undone, so it is not one more choice in the form.
- **A customer who opens an admin page sees "page not found".** The API refuses the request in any case.
- **Visitors can fill the cart, but need an account to order.** This keeps orders, reviews and votes with one person.
- **An unpaid order has a "Pay now" button.** Closing the payment page by mistake doesn't lose the order.
- **The checkout says that it is a demo.** Nobody should think that they are really buying something.
