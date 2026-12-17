# Faro Store — User stories, business rules and acceptance criteria

**Version:** 0.1  
**Date:** 2026-12-16  
**Status:** definition closed; not implemented.  
**Base document:** [`00-faro-vision.md`](00-faro-vision.md)  
**Security contract:** [`02-faro-store-security-contract.md`](02-faro-store-security-contract.md)

## How to read this document

- Each story has an identifier `US-XX`.
- Business rules use `BR-<story>-<number>`; for example, `BR-03-02` is the second rule of story `US-03`.
- Acceptance criteria use `AC-<story>-<number>` and are written in Gherkin (`Scenario`, `Given`, `When`, `Then`).
- Each criterion is backed by at least one rule, and each rule has at least one criterion that verifies it.
- The criteria describe the correct functional behavior, which is that of the patched version. Intentional deviations in the vulnerable version are covered in the security contract, not here.

## Story summary

| ID | Story | Primary role | Rules | Criteria |
|---|---|---|---:|---:|
| US-01 | Browse the catalog and search for products | Visitor | 6 | 8 |
| US-02 | View product details | Visitor | 4 | 5 |
| US-03 | Manage the shopping cart | Visitor | 5 | 9 |
| US-04 | Create a customer account | Visitor | 4 | 7 |
| US-05 | Sign in and sign out | Registered customer / Admin | 5 | 9 |
| US-06 | Complete a purchase | Registered customer | 6 | 9 |
| US-07 | View my orders | Registered customer | 4 | 5 |
| US-08 | Add products to the catalog | Admin | 4 | 6 |
| US-09 | Edit, deactivate and reactivate products | Admin | 4 | 8 |
| US-10 | View and filter orders | Admin | 5 | 7 |
| US-11 | Update an order's status | Admin | 5 | 6 |
| US-12 | Import products from a ZIP file | Admin | 4 | 9 |

---

## US-01 — Browse the catalog and search for products

### User story

| Element | Content |
|---|---|
| **ID** | US-01 |
| **As a** | Faro Store visitor |
| **I want to** | browse the catalog, search by name or description and filter by category |
| **So that** | I can find available products before deciding on a purchase |

**INVEST assessment:** independent, small, testable and valuable on its own. It does not depend on other stories.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-01-01 | The home page and the catalog only show products with `activo = true`. Inactive products do not appear in the grid, in search results or in category filters. | What data is visible and to whom? |
| BR-01-02 | The `q` search matches partially against the product's name, short description or long description, case-insensitively and ignoring accents. | How is the search processed? |
| BR-01-03 | Category and search filters are optional and combine with AND logic: if both are present, only products that satisfy both are shown. | What validations apply to the filters? |
| BR-01-04 | If there are no results, the message “No products match those filters” and a “Clear filters” link that restores the full catalog are shown. | What alternative states are shown? |
| BR-01-05 | An active product with stock 0 remains visible in the catalog with the “Sold out” label and without an “Add to cart” button. | What actions are allowed based on stock? |
| BR-01-06 | The catalog can be sorted by “Featured” (default option), “Price: low to high”, “Price: high to low” and “Newest” (most recent first). | What calculations or sorting are applied? |

### Acceptance criteria (Gherkin)

**AC-01-01 — Inactive products are not listed**

```gherkin
Scenario: Inactive products do not appear in the catalog
  Given the catalog has 3 active products and 1 inactive product
  When the visitor opens the "Products" page
  Then they see the 3 active products
  And they do not see the inactive product
```

**AC-01-02 — Category with all its products inactive**

```gherkin
Scenario: A category without active products shows the empty state
  Given the only product in the "Gifts" category is inactive
  When the visitor filters the catalog by the "Gifts" category
  Then they see no products
  And they see the message "No products match those filters"
```

**AC-01-03 — Search ignoring case and accents**

```gherkin
Scenario: Searching "cafe" finds "High-Altitude Coffee"
  Given the active product "High-Altitude Coffee" exists
  When the visitor searches for "cafe" in lowercase and without an accent
  Then "High-Altitude Coffee" appears in the results
```

**AC-01-04 — Combined search and category**

```gherkin
Scenario: Search and category are applied together
  Given the visitor typed "mug" in the search
  When they select the "Table" category
  Then they only see active products in the "Table" category that match "mug"
```

**AC-01-05 — Empty state with filters**

```gherkin
Scenario: A search with no matches shows the empty state
  Given the visitor is in the catalog
  When they search for "zzz"
  Then they see the message "No products match those filters"
  And they see the "Clear filters" link
```

**AC-01-06 — Clear filters**

```gherkin
Scenario: Clearing filters restores the catalog
  Given the visitor is in an empty state with filters applied
  When they select "Clear filters"
  Then all active products are shown
```

**AC-01-07 — Sold-out product remains visible**

```gherkin
Scenario: An active product with no stock is shown as sold out
  Given "Hand Grinder" is active and has stock 0
  When the visitor opens the catalog
  Then "Hand Grinder" appears with the "Sold out" label
  And it has no "Add to cart" button
```

**AC-01-08 — Sort by ascending price**

```gherkin
Scenario: Sort products by price from low to high
  Given the visitor is in the catalog
  When they choose the "Price: low to high" sort order
  Then the products are shown from lowest to highest price
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-01-01 | AC-01-01, AC-01-02 |
| BR-01-02 | AC-01-03 |
| BR-01-03 | AC-01-04 |
| BR-01-04 | AC-01-05, AC-01-06 |
| BR-01-05 | AC-01-07 |
| BR-01-06 | AC-01-08 |

---

## US-02 — View product details

### User story

| Element | Content |
|---|---|
| **ID** | US-02 |
| **As a** | Faro Store visitor |
| **I want to** | view a product's full details page |
| **So that** | I can learn its price, availability and features before adding it to the cart |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-02-01 | The details page shows the name, category, price, availability (“In stock” or “Sold out”), long description, image and purchase actions. It does not show the exact stock quantity. | What data is visible? |
| BR-02-02 | An inactive product or a nonexistent slug responds with the 404 page “We couldn't find that product” and a “Back to the catalog” link. | What validations apply before rendering? |
| BR-02-03 | On the details page, the “Add to cart” button is only enabled if the product is active and has stock greater than 0. If stock is 0, “Sold out” is shown and the button is disabled. | What actions are allowed based on stock? |
| BR-02-04 | Up to 4 active related products from the same category are shown, excluding the current product. If there are no related products, the section does not appear. | What selection process is applied? |

### Acceptance criteria (Gherkin)

**AC-02-01 — Available product details page**

```gherkin
Scenario: Details page for an active product with stock
  Given "High-Altitude Coffee" is active and has stock 5
  When the visitor opens the details page for "High-Altitude Coffee"
  Then they see the name, category, price and the "In stock" label
  And they see the "Add to cart" button enabled
```

**AC-02-02 — Inactive product**

```gherkin
Scenario: The details page for an inactive product returns 404
  Given "Retired Mug" is inactive
  When the visitor opens the URL for "Retired Mug"
  Then they receive the 404 page with the message "We couldn't find that product"
  And they see the "Back to the catalog" link
```

**AC-02-03 — Sold-out product**

```gherkin
Scenario: Details page for an active product with no stock
  Given "Hand Grinder" is active and has stock 0
  When the visitor opens the details page for "Hand Grinder"
  Then they see the "Sold out" label
  And the "Add to cart" button is disabled
```

**AC-02-04 — Related products from the same category**

```gherkin
Scenario: The details page shows at most four related products from the same category
  Given there are 5 active products in the same category as the current product
  When the visitor opens the current product's details page
  Then they see 4 related products from that category
  And none of the related products is the current product
```

**AC-02-05 — Category with no related products**

```gherkin
Scenario: When there are no related products, the section is not shown
  Given the current product is the only active product in its category
  When the visitor opens its details page
  Then the related products section is not shown
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-02-01 | AC-02-01 |
| BR-02-02 | AC-02-02 |
| BR-02-03 | AC-02-01, AC-02-03 |
| BR-02-04 | AC-02-04, AC-02-05 |

---

## US-03 — Manage the shopping cart

### User story

| Element | Content |
|---|---|
| **ID** | US-03 |
| **As a** | Faro Store visitor |
| **I want to** | add, update and remove products from the cart |
| **So that** | I can prepare my purchase and see the total before paying |

**INVEST assessment:** independent, small and testable. The cart is session-based and does not require an account.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-03-01 | Only active products with stock greater than 0 can be added, in a whole-number quantity between 1 and 10. The total quantity of the same product in the cart cannot exceed 10 or the available stock. If the operation exceeds the limit, it is rejected in full and the previous quantity is kept. | What data and actions are valid? |
| BR-03-02 | The cart belongs to the browser session. Signing in as a customer keeps the products and quantities; signing out empties the cart. | How is state preserved? |
| BR-03-03 | Each line shows the name, current unit price, quantity and subtotal. The summary shows the products subtotal, estimated shipping and total. Shipping is S/ 12 if the subtotal is less than S/ 100, and S/ 0 if it is greater than or equal to S/ 100. Amounts are rounded to two decimal places. | What calculations are applied? |
| BR-03-04 | Removing a line removes the product from the cart. If the cart becomes empty, “Your cart is empty”, the “Browse the catalog” link and a header counter of 0 are shown. | What process is followed when removing? |
| BR-03-05 | When loading the cart, inactive or out-of-stock products are discarded with the notice “We removed a product that is no longer available”. If stock is lower than the requested quantity, the quantity is adjusted to the available stock with the notice “We adjusted a product's quantity to the available stock”. | What validations apply before rendering? |

### Acceptance criteria (Gherkin)

**AC-03-01 — Add a product**

```gherkin
Scenario: Add two units of an available product
  Given "Stoneware Mug" is active and has stock 5
  When the visitor adds 2 units of "Stoneware Mug" from its details page
  Then the cart shows 2 units of "Stoneware Mug"
  And it shows the line subtotal
  And the header counter shows 2
```

**AC-03-02 — Ten-unit limit**

```gherkin
Scenario: More than ten units of the same product cannot be added
  Given the cart already has 10 units of "Stoneware Mug"
  When the visitor tries to add one more unit of "Stoneware Mug"
  Then the operation is rejected
  And the quantity of "Stoneware Mug" remains 10
  And the message "Maximum 10 units per product" is shown
```

**AC-03-03 — Stock limit**

```gherkin
Scenario: More than the available stock cannot be added
  Given "High-Altitude Coffee" is active and has stock 3
  When the visitor tries to add 4 units of "High-Altitude Coffee"
  Then the operation is rejected
  And the cart does not change
  And the message "Only 3 units are available" is shown
```

**AC-03-04 — The cart is preserved when signing in**

```gherkin
Scenario: Signing in preserves the cart
  Given a visitor added 2 different products to their cart
  When they sign in as a customer
  Then the cart keeps both products and their quantities
```

**AC-03-05 — Free shipping once the threshold is exceeded**

```gherkin
Scenario: Shipping is recalculated when exceeding S/ 100
  Given the cart has a subtotal of S/ 80 and a product priced at S/ 30 with quantity 1
  When the visitor increases that product's quantity to 2
  Then the subtotal shows S/ 110
  And shipping shows S/ 0
  And the total shows S/ 110
```

**AC-03-06 — Summary with shipping below the threshold**

```gherkin
Scenario: A cart with a subtotal below one hundred shows shipping
  Given the cart has a subtotal of S/ 80
  When the visitor opens the cart
  Then they see subtotal S/ 80
  And they see shipping S/ 12
  And they see total S/ 92
```

**AC-03-07 — Remove the last product**

```gherkin
Scenario: Removing the only product leaves the cart empty
  Given the cart has a single product
  When the visitor removes it
  Then they see the message "Your cart is empty"
  And they see the "Browse the catalog" link
  And the header counter shows 0
```

**AC-03-08 — Product deactivated when opening the cart**

```gherkin
Scenario: A deactivated product is removed from the cart
  Given a product in the cart was deactivated by the admin
  When the visitor opens the cart
  Then the product line no longer appears
  And the notice "We removed a product that is no longer available" is shown
```

**AC-03-09 — Adjustment for insufficient stock when opening the cart**

```gherkin
Scenario: The quantity is adjusted to the available stock
  Given the cart has 4 units of "Stoneware Mug"
  And the stock of "Stoneware Mug" dropped to 2
  When the visitor opens the cart
  Then the quantity of "Stoneware Mug" is shown as 2
  And the notice "We adjusted a product's quantity to the available stock" is shown
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-03-01 | AC-03-01, AC-03-02, AC-03-03 |
| BR-03-02 | AC-03-04 (and AC-05-06 in US-05) |
| BR-03-03 | AC-03-05, AC-03-06 |
| BR-03-04 | AC-03-07 |
| BR-03-05 | AC-03-08, AC-03-09 |

---

## US-04 — Create a customer account

### User story

| Element | Content |
|---|---|
| **ID** | US-04 |
| **As a** | Faro Store visitor |
| **I want to** | create an account with my name, email and password |
| **So that** | I can shop in the store and view my orders |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-04-01 | Registration requires a full name of 2 to 80 characters, an email in a valid format, a password of 8 to 64 characters with at least one letter and one digit, and a confirmation matching the password. Each invalid field shows a specific error next to the field. | What data is valid and how is it validated? |
| BR-04-02 | The email is normalized to lowercase and no other account may exist with the same email, case-insensitively. If it already exists, “An account already exists with that email” is shown. | What uniqueness validations apply? |
| BR-04-03 | Public registration always creates an account with the `cliente` role, even if the request includes another role. When completed, the account is signed in and the user is redirected to the home page. | What process and permissions apply? |
| BR-04-04 | If there are errors, the account is not created, the entered name and email are preserved, the password fields are left empty, and the corresponding errors are shown. | What happens on errors? |

### Acceptance criteria (Gherkin)

**AC-04-01 — Successful registration**

```gherkin
Scenario: Valid customer registration
  Given the visitor is on the "Create account" page
  When they submit the name "Ana Torres", the email "ana.torres@faro.test", the password "Faro2026!" and the confirmation "Faro2026!"
  Then an account is created with the "cliente" role
  And the session starts automatically
  And the header shows the name "Ana Torres"
```

**AC-04-02 — Email with invalid format**

```gherkin
Scenario: Registration with an invalid email
  Given the visitor is on the "Create account" page
  When they submit the email "ana.torres-faro.test" along with the other valid data
  Then the account is not created
  And they see the message "Enter a valid email" next to the email field
```

**AC-04-03 — Password too short**

```gherkin
Scenario: Registration with a short password
  Given the visitor is on the "Create account" page
  When they submit the password "Faro26" and the confirmation "Faro26" along with the other valid data
  Then the account is not created
  And they see the message "Password must be between 8 and 64 characters" next to the password field
```

**AC-04-04 — Different confirmation**

```gherkin
Scenario: Registration with passwords that do not match
  Given the visitor is on the "Create account" page
  When they submit the password "Faro2026!" and the confirmation "Faro2027!" along with the other valid data
  Then the account is not created
  And they see the message "Passwords do not match" next to the confirmation field
```

**AC-04-05 — Duplicate email ignoring case**

```gherkin
Scenario: An already registered email cannot be reused
  Given an account exists with the email "cliente@faro.test"
  When a visitor tries to register with the email "Cliente@Faro.Test" and the other valid data
  Then the account is not created
  And the message "An account already exists with that email" is shown
```

**AC-04-06 — Public registration does not allow choosing a role**

```gherkin
Scenario: An attempt to register as admin still creates a customer
  Given a visitor submits a valid registration with the additional field "rol=administrador"
  When the system processes the registration
  Then the created account has the "cliente" role
  And the visitor cannot access "/admin"
```

**AC-04-07 — Errors preserve valid data**

```gherkin
Scenario: A confirmation error preserves name and email
  Given the visitor enters the name "Ana", the email "ana@faro.test" and the passwords "Faro2026!" and "Faro2027!"
  When they submit the registration form
  Then the account is not created
  And the name and email remain filled in on the form
  And the password fields are left empty
  And they see the message "Passwords do not match"
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-04-01 | AC-04-01, AC-04-02, AC-04-03, AC-04-04 |
| BR-04-02 | AC-04-05 |
| BR-04-03 | AC-04-01, AC-04-06 |
| BR-04-04 | AC-04-07 |

## US-05 — Sign in and sign out

### User story

| Element | Content |
|---|---|
| **ID** | US-05 |
| **As a** | registered customer or store admin |
| **I want to** | sign in and sign out |
| **So that** | I can access my orders or the back office according to my role and protect my account when I finish |

**INVEST assessment:** independent, small and testable. The authentication mechanism inherited from the vulnerable version is described in the security contract; the functional behavior is defined here.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-05-01 | Signing in asks for email and password. If the credentials are not valid, it shows the generic message “Incorrect email or password”, without indicating which field failed or whether the email exists. | What validations and messages are applied? |
| BR-05-02 | After a successful sign-in: a customer is redirected to `/account/orders`, an admin to `/admin`. If the user had requested an internal route allowed for their role, they return to that route. It never redirects to an external domain. | What navigation process is applied? |
| BR-05-03 | Signing out invalidates the session, empties the cart, redirects to the home page and leaves private routes inaccessible. | What process is followed when signing out? |
| BR-05-04 | Routes under `/account/*` require a session with the `cliente` role and routes under `/admin/*` require a session with the `administrador` role. A visitor who tries to open a private route is sent to the login page with the notice “Sign in to continue”. | What permissions are required? |
| BR-05-05 | An authenticated user with insufficient role receives the 403 page “You don't have permission to view this page”, with a link to their corresponding area and no data from the restricted zone. | What happens when permission is insufficient? |

### Acceptance criteria (Gherkin)

**AC-05-01 — Customer sign-in**

```gherkin
Scenario: A customer signs in with the correct credentials
  Given a registered customer exists with email "cliente@faro.test" and password "Cliente2026!"
  When they sign in with those credentials
  Then they are redirected to "/account/orders"
  And the header shows their name
```

**AC-05-02 — Incorrect password**

```gherkin
Scenario: A customer enters an incorrect password
  Given a registered customer exists with email "cliente@faro.test"
  When they try to sign in with that email and the password "Wrong2026!"
  Then they see the message "Incorrect email or password"
  And they remain signed out
```

**AC-05-03 — Nonexistent email with the same message**

```gherkin
Scenario: A nonexistent email does not reveal that the account does not exist
  Given no account exists with the email "nadie@faro.test"
  When someone tries to sign in with that email and the password "Whatever2026!"
  Then they see exactly the message "Incorrect email or password"
  And they remain signed out
```

**AC-05-04 — Admin sign-in**

```gherkin
Scenario: An admin signs in with the correct credentials
  Given an admin exists with valid credentials
  When they sign in
  Then they are redirected to "/admin"
```

**AC-05-05 — Return to the requested route**

```gherkin
Scenario: A visitor returns to the private route they had requested
  Given a visitor tried to open "/account/orders" and was sent to the login page
  When they sign in as a customer
  Then they return to "/account/orders"
  And they see their list of orders
```

**AC-05-06 — Sign out**

```gherkin
Scenario: Signing out clears the session and the cart
  Given a customer is authenticated and has a product in the cart
  When they sign out
  Then they return to the home page
  And the cart is left empty
  And when opening "/account/orders" they are redirected to the login page
```

**AC-05-07 — Private route for a visitor**

```gherkin
Scenario: A visitor cannot open the back office
  Given there is no active session
  When the visitor opens "/admin/orders"
  Then they are redirected to the login page
  And they see the notice "Sign in to continue"
```

**AC-05-08 — Customer in the admin area**

```gherkin
Scenario: A customer receives 403 in the back office
  Given a customer is authenticated
  When they open "/admin/products"
  Then they receive the 403 page with the message "You don't have permission to view this page"
  And they do not see back office data
```

**AC-05-09 — No external redirects**

```gherkin
Scenario: The return parameter does not allow leaving the site
  Given a visitor opens "/login?next=https://ejemplo.test"
  When they sign in as a customer with the correct credentials
  Then they are redirected to "/account/orders"
  And they are not redirected to the "ejemplo.test" domain
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-05-01 | AC-05-01, AC-05-02, AC-05-03 |
| BR-05-02 | AC-05-01, AC-05-04, AC-05-05, AC-05-09 |
| BR-05-03 | AC-05-06 |
| BR-05-04 | AC-05-05, AC-05-07 |
| BR-05-05 | AC-05-08 |

---

## US-06 — Complete a purchase

### User story

| Element | Content |
|---|---|
| **ID** | US-06 |
| **As a** | registered Faro Store customer |
| **I want to** | confirm my cart with my delivery details |
| **So that** | I can create an order and pay for it on delivery |

**INVEST assessment:** independent of the other administration stories, small and testable. It depends functionally on US-03 and US-05.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-06-01 | Only an authenticated customer with a non-empty cart can start checkout. A visitor is redirected to the login page with the notice “Sign in to continue” and their cart is preserved. An admin receives 403. A customer with an empty cart is redirected to the cart with the message “Your cart is empty”. | What permissions and conditions are required? |
| BR-06-02 | Both when entering checkout and when confirming the purchase, active products and stock are revalidated. If something fails, the order is not created, stock is not modified, and the user returns to the cart with the message “Insufficient stock for [product]. Available: N” or “A product in your cart is no longer available”. | What validations apply before confirming? |
| BR-06-03 | The required delivery details are: full name (2 to 80 characters), phone (6 to 15 digits, allowing a leading `+` and spaces), address (10 to 150 characters), city (2 to 60 characters) and optional reference (up to 120 characters). Each invalid detail shows an error next to the field. | What data is valid? |
| BR-06-04 | The subtotal is the sum of `current unit price × quantity`. Shipping is S/ 0 if the subtotal is greater than or equal to S/ 100; otherwise it is S/ 12. The total is the subtotal plus shipping, rounded to two decimal places. The payment method is always “cash on delivery”. | What calculations are applied? |
| BR-06-05 | On confirmation, in a single transaction the order is created with status `pendiente`, a sequential number in the format `FS-000001`, a historical copy of the SKU, name, unit price and quantity of each item is saved, and stock is deducted. Stock can never go negative. | What transactional process is followed? |
| BR-06-06 | After a successful confirmation, the cart is emptied and the confirmation page is shown with the order number, status “Pending”, number of items, delivery details and total. | What observable result is shown? |

### Acceptance criteria (Gherkin)

**AC-06-01 — Visitor at checkout**

```gherkin
Scenario: A visitor with a cart is sent to the login page
  Given a visitor has products in the cart
  When they open "/checkout"
  Then they are redirected to the login page with the notice "Sign in to continue"
  And the cart keeps its products
```

**AC-06-02 — Empty cart**

```gherkin
Scenario: A customer with an empty cart cannot start checkout
  Given a customer is authenticated and their cart is empty
  When they open "/checkout"
  Then they are redirected to the cart
  And they see the message "Your cart is empty"
```

**AC-06-03 — Insufficient stock on confirmation**

```gherkin
Scenario: Stock changes before confirming the purchase
  Given a customer has checkout open with 2 units of "Stoneware Mug"
  And the stock of "Stoneware Mug" drops to 1 before they confirm
  When the customer confirms the purchase
  Then the order is not created
  And they see the message "Insufficient stock for Stoneware Mug. Available: 1"
  And stock is not modified
```

**AC-06-04 — Phone required**

```gherkin
Scenario: Checkout without a phone
  Given a customer is at checkout with all data valid except the phone left empty
  When they submit the purchase form
  Then the order is not created
  And they see the message "Enter a contact phone" next to the phone field
```

**AC-06-05 — Address too short**

```gherkin
Scenario: Checkout with an address that is too short
  Given a customer is at checkout with all data valid except the address "Sol 123"
  When they submit the purchase form
  Then the order is not created
  And they see the message "Address must be at least 10 characters" next to the address field
```

**AC-06-06 — Total with shipping**

```gherkin
Scenario: Checkout with a subtotal below one hundred
  Given a customer has a subtotal of S/ 80 in the cart
  When they open checkout
  Then they see subtotal S/ 80
  And they see shipping S/ 12
  And they see total S/ 92
```

**AC-06-07 — Total with free shipping**

```gherkin
Scenario: Checkout with a subtotal of one hundred or more
  Given a customer has a subtotal of S/ 120 in the cart
  When they open checkout
  Then they see subtotal S/ 120
  And they see shipping S/ 0
  And they see total S/ 120
```

**AC-06-08 — Confirmed purchase**

```gherkin
Scenario: A customer confirms a valid purchase
  Given a customer is at checkout with valid delivery details
  And their cart has 2 units of "Stoneware Mug" and the product has stock 5
  When they confirm the purchase
  Then an order is created with status "Pending" and a number in the format "FS-000001"
  And the stock of "Stoneware Mug" drops to 3
  And the cart is left empty
  And the confirmation shows the order number, the "Pending" status and the total
```

**AC-06-09 — Two customers and the last unit**

```gherkin
Scenario: The last available product is not sold twice
  Given "High-Altitude Coffee" has stock 1
  And customer A has already confirmed an order with that unit
  When customer B confirms their purchase with the same unit in the cart
  Then customer B's order is not created
  And the stock of "High-Altitude Coffee" remains at 0
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-06-01 | AC-06-01, AC-06-02 |
| BR-06-02 | AC-06-03 |
| BR-06-03 | AC-06-04, AC-06-05 |
| BR-06-04 | AC-06-06, AC-06-07 |
| BR-06-05 | AC-06-08, AC-06-09 |
| BR-06-06 | AC-06-08 |

---

## US-07 — View my orders

### User story

| Element | Content |
|---|---|
| **ID** | US-07 |
| **As a** | registered Faro Store customer |
| **I want to** | see the list and details of my orders |
| **So that** | I can track their status and keep a record of my purchases |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-07-01 | The list shows only the authenticated customer's orders, sorted from newest to oldest, with number, date in `dd/mm/yyyy` format, readable status and total. If they have no orders, it shows “You don't have any orders yet” and the “Browse the catalog” link. | What data is shown and in what order? |
| BR-07-02 | The details page shows number, date, status, delivery details, items with quantity, unit price and subtotal, order subtotal, shipping and total. | What historical data is shown? |
| BR-07-03 | An order that belongs to another customer or a nonexistent number responds with the 404 page “We couldn't find that order” and the “Back to my orders” link, without revealing any order data. | What permissions and validations apply? |
| BR-07-04 | Cancelled orders remain visible in the list and on the details page with the status “Cancelled”. | What happens with final statuses? |

### Acceptance criteria (Gherkin)

**AC-07-01 — Own list sorted**

```gherkin
Scenario: A customer sees only their orders, from newest to oldest
  Given a customer has orders FS-000002 and FS-000004
  And another customer has order FS-000003
  When the first customer opens "My orders"
  Then they see orders FS-000004 and FS-000002 in that order
  And each one shows date, status and total
  And they do not see order FS-000003
```

**AC-07-02 — Customer with no orders**

```gherkin
Scenario: A customer with no orders sees the empty state
  Given a customer has no orders
  When they open "My orders"
  Then they see the message "You don't have any orders yet"
  And they see the "Browse the catalog" link
```

**AC-07-03 — Details of a cancelled order**

```gherkin
Scenario: The details of a cancelled order remain available
  Given a customer has a cancelled order with 2 items
  When they open that order's details
  Then they see the "Cancelled" status
  And they see each item with quantity, unit price and subtotal
  And they see the order's shipping and total
```

**AC-07-04 — Another customer's order**

```gherkin
Scenario: A customer cannot see another customer's order
  Given order FS-000003 belongs to another customer
  When the current customer opens the URL for FS-000003
  Then they receive the 404 page with the message "We couldn't find that order"
```

**AC-07-05 — Nonexistent order**

```gherkin
Scenario: A nonexistent order number returns 404
  Given order FS-999999 does not exist
  When the customer opens the URL for FS-999999
  Then they receive the 404 page with the message "We couldn't find that order"
  And they see the "Back to my orders" link
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-07-01 | AC-07-01, AC-07-02 |
| BR-07-02 | AC-07-03 |
| BR-07-03 | AC-07-04, AC-07-05 |
| BR-07-04 | AC-07-03 |

---

## US-08 — Add products to the catalog

### User story

| Element | Content |
|---|---|
| **ID** | US-08 |
| **As a** | Faro Store admin |
| **I want to** | add products with their commercial details |
| **So that** | I can include them in the catalog and put them up for sale |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-08-01 | The following are required: SKU in a format of 4 to 20 alphanumeric characters or hyphens, name of 3 to 80 characters, an existing category, a decimal price greater than 0 and less than or equal to S/ 99 999.99 with up to two decimal places, a whole-number stock between 0 and 9999, a short description of 10 to 160 characters and an optional long description of up to 2000 characters. The image is optional; if submitted, it must be a JPG, PNG or WebP of up to 1 MB. If no image is submitted, a default image is used. | What data is valid? |
| BR-08-02 | The SKU is normalized to uppercase and must be unique case-insensitively. If it already exists, “A product with that SKU already exists” is shown. The SKU cannot be modified after the product is created. | What uniqueness validations apply? |
| BR-08-03 | Every new product is created with `activo = true`. If stock is 0, it is still published and shown as “Sold out” in the store. | What process is applied when creating? |
| BR-08-04 | If there are errors, the product is not created, the valid data entered is preserved and the errors are shown next to each field. | What happens on errors? |

### Acceptance criteria (Gherkin)

**AC-08-01 — Successful creation**

```gherkin
Scenario: An admin adds a valid product
  Given the admin is on "New product"
  When they submit SKU "CAF-010", name "Tarrazú Coffee", category "Coffee", price 42.90, stock 8, a valid short description and a valid long description
  Then the product is created as active
  And it appears in the back office list
  And it appears in the store catalog as "In stock"
```

**AC-08-02 — Duplicate SKU ignoring case**

```gherkin
Scenario: A SKU cannot be repeated
  Given the product with SKU "CAF-001" exists
  When the admin tries to create a product with SKU "caf-001" and the other valid data
  Then the product is not created
  And they see the message "A product with that SKU already exists"
```

**AC-08-03 — Zero price**

```gherkin
Scenario: A product with a zero price is not created
  Given the admin is on "New product"
  When they submit a price of 0 along with the other valid data
  Then the product is not created
  And they see the message "Price must be greater than 0"
```

**AC-08-04 — Non-integer stock**

```gherkin
Scenario: A product with decimal stock is not created
  Given the admin is on "New product"
  When they submit a stock of 1.5 along with the other valid data
  Then the product is not created
  And they see the message "Stock must be a whole number between 0 and 9999"
```

**AC-08-05 — Product created with zero stock**

```gherkin
Scenario: A valid product with zero stock is published as sold out
  Given the admin is on "New product"
  When they add a valid product with stock 0
  Then the product is active
  And in the catalog it appears with the "Sold out" label
```

**AC-08-06 — SKU error preserves the other data**

```gherkin
Scenario: A duplicate SKU does not erase the form data
  Given the product with SKU "CAF-001" exists
  When the admin submits name "Cloud Mug", SKU "CAF-001", category "Table", price 29.90, stock 4 and valid descriptions
  Then the product is not created
  And they see the error "A product with that SKU already exists"
  And the form preserves the name "Cloud Mug", the category "Table", the price 29.90, the stock 4 and the descriptions
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-08-01 | AC-08-01, AC-08-03, AC-08-04 |
| BR-08-02 | AC-08-02, AC-08-06 |
| BR-08-03 | AC-08-01, AC-08-05 |
| BR-08-04 | AC-08-06 |

## US-09 — Edit, deactivate and reactivate products

### User story

| Element | Content |
|---|---|
| **ID** | US-09 |
| **As a** | Faro Store admin |
| **I want to** | edit a product's data and control whether it is published |
| **So that** | I can keep the catalog up to date without deleting order history |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-09-01 | Name, category, price, stock, descriptions and image can be edited. The field validations from US-08 apply to the edited fields. The SKU is shown as read-only text and cannot be modified. | What data is valid and editable? |
| BR-09-02 | Price and stock changes affect calculations for new or reloaded carts and for new orders. Existing orders keep the name, SKU, unit price and quantity saved at the time of purchase. | What integrity processes are applied? |
| BR-09-03 | Deactivation is a soft delete: the product becomes `activo = false`, is hidden from the catalog and its public details page, but remains visible in the back office and in historical orders. The interface offers no hard delete. | What actions are allowed? |
| BR-09-04 | An inactive product can be reactivated: it becomes `activo = true` again and reappears in the catalog with its current stock. If stock is 0, it is shown as “Sold out”. | What process is applied on reactivation? |

### Acceptance criteria (Gherkin)

**AC-09-01 — Price change and historical order**

```gherkin
Scenario: Changing the price does not alter an existing order
  Given "Stoneware Mug" is active at S/ 30 and appears in an existing order
  When the admin saves a new price of S/ 35 for "Stoneware Mug"
  Then the catalog shows "Stoneware Mug" at S/ 35
  And the existing order still shows "Stoneware Mug" at S/ 30
```

**AC-09-02 — Cart recalculated with the current price**

```gherkin
Scenario: A cart opened after the change uses the new price
  Given the admin changed the price of "Stoneware Mug" from S/ 30 to S/ 35
  And a visitor has "Stoneware Mug" in their cart
  When the visitor opens the cart
  Then the line shows the unit price S/ 35
  And the line subtotal is recalculated at S/ 35
```

**AC-09-03 — Invalid price when editing**

```gherkin
Scenario: A negative price is not saved
  Given the admin is editing a product
  When they save the product with the price -5
  Then the change is not saved
  And they see the message "Price must be greater than 0"
```

**AC-09-04 — Read-only SKU**

```gherkin
Scenario: The SKU cannot be edited
  Given the admin is editing a product with SKU "CAF-001"
  When they view the edit form
  Then the SKU is shown as read-only text
  And there is no editable field for the SKU
```

**AC-09-05 — Deactivate a product**

```gherkin
Scenario: A deactivated product disappears from the store but not from the back office
  Given "High-Altitude Coffee" is active and appears in the catalog
  When the admin deactivates it
  Then "High-Altitude Coffee" no longer appears in the public catalog
  And in the back office it remains visible with the "Inactive" label
  And historical orders that include it still show it
```

**AC-09-06 — No hard delete**

```gherkin
Scenario: Editing does not offer deleting the product
  Given a product has historical orders
  When the admin opens that product's edit page
  Then there is no "Delete" or "Remove" action
```

**AC-09-07 — Reactivate a product with stock**

```gherkin
Scenario: An inactive product becomes available again
  Given "High-Altitude Coffee" is inactive and has stock 3
  When the admin reactivates it
  Then it appears in the catalog again
  And it is shown as "In stock"
```

**AC-09-08 — Reactivate a sold-out product**

```gherkin
Scenario: A reactivated product without stock is shown as sold out
  Given "Hand Grinder" is inactive and has stock 0
  When the admin reactivates it
  Then it appears in the catalog
  And it is shown as "Sold out"
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-09-01 | AC-09-03, AC-09-04 |
| BR-09-02 | AC-09-01, AC-09-02 |
| BR-09-03 | AC-09-05, AC-09-06 |
| BR-09-04 | AC-09-07, AC-09-08 |

---

## US-10 — View and filter orders

### User story

| Element | Content |
|---|---|
| **ID** | US-10 |
| **As a** | Faro Store admin |
| **I want to** | see all orders and filter them by status or by the customer's order number or email |
| **So that** | I can fulfill them and track their status |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-10-01 | The list shows all orders, from newest to oldest, with number, date and time, customer name and email, number of items, total and status. If there are no orders, it shows the corresponding empty state. | What data is shown and in what order? |
| BR-10-02 | The status filter is optional and accepts only the values `pendiente`, `preparando`, `enviado`, `entregado` and `cancelado`. Any other value shows “Invalid status” and no orders. | What filter values are valid? |
| BR-10-03 | The `q` search is optional and matches partially against the order number or the customer's email, case-insensitively. It combines with the status filter using AND logic. | What search process is applied? |
| BR-10-04 | If no orders match, “No orders match the current filters” and the “Clear filters” link are shown to restore the full list. | What alternative states are shown? |
| BR-10-05 | The administrative order details page shows the customer, delivery details, each item with quantity, unit price and subtotal, order subtotal, shipping, total, current status and the available status-change controls. | What information and actions does the details page contain? |

### Acceptance criteria (Gherkin)

**AC-10-01 — Full list sorted**

```gherkin
Scenario: The admin sees all orders from newest to oldest
  Given there are 5 orders from different customers and dates
  When the admin opens "Orders"
  Then they see the 5 orders sorted from newest to oldest
  And each row shows number, date and time, customer name and email, number of items, total and status
```

**AC-10-02 — Filter by status**

```gherkin
Scenario: Filter orders by "Shipped" status
  Given there are orders with statuses "Pending", "Preparing" and "Shipped"
  When the admin filters by "Shipped"
  Then they only see orders with the "Shipped" status
  And the results counter matches the number of orders shown
```

**AC-10-03 — Invalid filter status**

```gherkin
Scenario: An unknown filter status returns no orders
  Given the admin is on "Orders"
  When they force the filter "status=lost"
  Then they see the message "Invalid status"
  And they see no orders
```

**AC-10-04 — Partial search by email**

```gherkin
Scenario: Search orders by part of the customer's email
  Given an order exists for the customer "lucia@faro.test"
  When the admin searches for "LUCIA"
  Then the order for "lucia@faro.test" appears in the results
```

**AC-10-05 — Combined search and status**

```gherkin
Scenario: Search by number combines with status
  Given the admin typed "FS-0000" in the search
  When they select the "Cancelled" status
  Then they only see cancelled orders whose number contains "FS-0000"
```

**AC-10-06 — No matches**

```gherkin
Scenario: An order search with no matches shows the empty state
  Given the admin is on "Orders"
  When they search for "zzz"
  Then they see the message "No orders match the current filters"
  And they see the "Clear filters" link
```

**AC-10-07 — Administrative details**

```gherkin
Scenario: The admin sees a complete order details page
  Given an order exists with 2 items
  When the admin opens its details
  Then they see the customer's name and email
  And they see the delivery address
  And they see each item with quantity, unit price and subtotal
  And they see subtotal, shipping, total, status and the status-change controls
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-10-01 | AC-10-01 |
| BR-10-02 | AC-10-02, AC-10-03 |
| BR-10-03 | AC-10-04, AC-10-05 |
| BR-10-04 | AC-10-06 |
| BR-10-05 | AC-10-07 |

---

## US-11 — Update an order's status

### User story

| Element | Content |
|---|---|
| **ID** | US-11 |
| **As a** | Faro Store admin |
| **I want to** | advance or cancel an order according to its current status |
| **So that** | I can reflect logistics progress and keep inventory correct |

**INVEST assessment:** independent, small and testable.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-11-01 | The only allowed transitions are: `pendiente → preparando`, `preparando → enviado`, `enviado → entregado`, `pendiente → cancelado` and `preparando → cancelado`. Any other transition is rejected. | What actions are allowed and in what order? |
| BR-11-02 | When cancelling an order in status `pendiente` or `preparando`, the purchased quantity is returned to each product's stock. The restock is applied only once, even if the cancellation request is repeated. | What inventory process is applied? |
| BR-11-03 | The statuses `entregado` and `cancelado` are final: they do not allow further changes and the details page does not show controls to modify them. | What happens with final statuses? |
| BR-11-04 | If a disallowed transition is attempted, the status does not change and “You can't move from [Current status] to [Target status]” is shown. | What message is shown on an error? |
| BR-11-05 | A successful change is saved immediately and is reflected both in the back office list and details page and in the customer's “My orders”. | How is the change propagated? |

### Acceptance criteria (Gherkin)

**AC-11-01 — Advance from pending to preparing**

```gherkin
Scenario: The admin marks an order as preparing
  Given order FS-000010 exists with status "Pending"
  When the admin confirms the status change to "Preparing"
  Then the order is left with status "Preparing"
  And the back office shows confirmation of the change
  And the customer sees the order as "Preparing" in "My orders"
```

**AC-11-02 — Disallowed status jump**

```gherkin
Scenario: An order cannot go directly from pending to delivered
  Given an order exists with status "Pending"
  When the admin tries to change it to "Delivered"
  Then the status remains "Pending"
  And they see the message "You can't move from Pending to Delivered"
```

**AC-11-03 — Cancellation with stock restock**

```gherkin
Scenario: Cancelling an order returns its units to stock
  Given an order exists with status "Preparing" with 2 units of "Stoneware Mug"
  And the current stock of "Stoneware Mug" is 3
  When the admin cancels the order
  Then the order is left with status "Cancelled"
  And the stock of "Stoneware Mug" rises to 5
```

**AC-11-04 — Cancellation does not restock twice**

```gherkin
Scenario: Repeating the cancellation does not duplicate the restock
  Given order FS-000010 is already "Cancelled" with 2 units of "Stoneware Mug"
  And its stock has already been restocked
  When the cancellation is attempted again on that order
  Then the status remains "Cancelled"
  And the stock of "Stoneware Mug" does not increase again
```

**AC-11-05 — A delivered order cannot be cancelled**

```gherkin
Scenario: A delivered order is a final state
  Given an order exists with status "Delivered"
  When the admin tries to change it to "Cancelled"
  Then the status remains "Delivered"
  And they see the message "You can't move from Delivered to Cancelled"
```

**AC-11-06 — Cancelled order without controls**

```gherkin
Scenario: A cancelled order shows no status-change actions
  Given an order exists with status "Cancelled"
  When the admin opens its details
  Then they do not see controls to change the status
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-11-01 | AC-11-01, AC-11-02 |
| BR-11-02 | AC-11-03, AC-11-04 |
| BR-11-03 | AC-11-05, AC-11-06 |
| BR-11-04 | AC-11-02, AC-11-05 |
| BR-11-05 | AC-11-01 |

---

## US-12 — Import products from a ZIP file

### User story

| Element | Content |
|---|---|
| **ID** | US-12 |
| **As a** | Faro Store admin |
| **I want to** | import a batch of products from a ZIP file with a CSV and an images folder |
| **So that** | I can load several products into the catalog without adding them one by one |

**INVEST assessment:** independent, small and testable. The import is a bulk load of new products; it does not update existing products.

### Business rules

| ID | Rule | Question it answers |
|---|---|---|
| BR-12-01 | The file must be a ZIP of up to 5 MB containing `products.csv` at the root and, optionally, an `images/` folder. Only the CSV and the images it references are processed; paths outside `images/`, unreferenced entries and symbolic links are rejected. | What structure and limits are valid? |
| BR-12-02 | `products.csv` must have exactly the header `sku,name,category,price,stock,short_description,long_description,image` and at most 200 data rows. Each row complies with the product validations from US-08, the SKU does not exist in the database or repeat within the file, the category exists, and the referenced image exists in `images/`, is JPG, PNG or WebP and weighs at most 1 MB. | What data is valid? |
| BR-12-03 | The import is all or nothing: if there is at least one error, no product is created and no image is saved, and all errors are listed with row number and reason. | What process is applied on errors? |
| BR-12-04 | If everything is valid, the products are created as active with the indicated stock, the summary “N products imported” is shown with a link to the back office list, and the products become available in the public catalog. Products with stock 0 are shown as “Sold out”. | What result is obtained in the successful case? |

### Acceptance criteria (Gherkin)

**AC-12-01 — File that is not a ZIP**

```gherkin
Scenario: Upload a file that is not a ZIP
  Given the admin is on "Import products"
  When they upload a PDF file
  Then they see the message "The file must be a ZIP"
  And no product is created
```

**AC-12-02 — ZIP too large**

```gherkin
Scenario: Upload a ZIP that exceeds 5 MB
  Given the admin is on "Import products"
  When they upload a ZIP file of 5.1 MB
  Then they see the message "The file exceeds the 5 MB limit"
  And no product is created
```

**AC-12-03 — Row with invalid price**

```gherkin
Scenario: A row with zero price invalidates the entire import
  Given the admin has a ZIP with two rows and row 2 has price 0
  When they upload the ZIP on "Import products"
  Then neither of the two products is created
  And they see the message "Row 2: price must be greater than 0"
```

**AC-12-04 — Nonexistent referenced image**

```gherkin
Scenario: An image that is not in the ZIP invalidates the import
  Given the admin has a ZIP whose row 1 references "images/missing.jpg"
  When they upload the ZIP on "Import products"
  Then no product is created
  And they see the message "Row 1: the referenced image does not exist in the ZIP"
```

**AC-12-05 — SKU already exists**

```gherkin
Scenario: An already registered SKU invalidates the import
  Given a product with SKU "CAF-001" exists
  And the admin has a ZIP whose row 1 uses SKU "CAF-001"
  When they upload the ZIP on "Import products"
  Then no product is created
  And they see the message "Row 1: SKU CAF-001 already exists"
```

**AC-12-06 — Multiple errors in one import**

```gherkin
Scenario: All errors in an invalid import are reported
  Given the admin has a ZIP with two invalid rows: price 0 in row 1 and a nonexistent category in row 2
  When they upload the ZIP on "Import products"
  Then no product is created
  And they see the error for row 1
  And they see the error for row 2
```

**AC-12-07 — CSV with incorrect columns**

```gherkin
Scenario: A CSV without the stock column is rejected
  Given the admin has a ZIP whose "products.csv" does not include the "stock" column
  When they upload the ZIP on "Import products"
  Then they see the message "The CSV does not have the required columns"
  And no product is created
```

**AC-12-08 — Successful import**

```gherkin
Scenario: Import a valid ZIP with two products
  Given the admin has a valid ZIP with 2 products: one with stock 5 and another with stock 0
  When they upload the ZIP on "Import products"
  Then they see the message "2 products imported"
  And both appear active in the back office list
  And the product with stock 5 appears as "In stock" in the catalog
  And the product with stock 0 appears as "Sold out" in the catalog
```

**AC-12-09 — Image too large**

```gherkin
Scenario: An image that exceeds 1 MB invalidates the import
  Given the admin has a valid ZIP except that its image weighs 1.5 MB
  When they upload the ZIP on "Import products"
  Then no product is created
  And they see the message "Row 1: the image exceeds the 1 MB limit"
```

### BR ↔ AC Traceability

| Rule | Criteria that verify it |
|---|---|
| BR-12-01 | AC-12-01, AC-12-02 |
| BR-12-02 | AC-12-03, AC-12-04, AC-12-05, AC-12-07, AC-12-09 |
| BR-12-03 | AC-12-03, AC-12-04, AC-12-05, AC-12-06, AC-12-09 |
| BR-12-04 | AC-12-08 |

---

## Appendix A — Coverage summary

| Story | Rules | Criteria | Do all rules have a criterion? |
|---|---:|---:|---|
| US-01 | 6 | 8 | Yes |
| US-02 | 4 | 5 | Yes |
| US-03 | 5 | 9 | Yes |
| US-04 | 4 | 7 | Yes |
| US-05 | 5 | 9 | Yes |
| US-06 | 6 | 9 | Yes |
| US-07 | 4 | 5 | Yes |
| US-08 | 4 | 6 | Yes |
| US-09 | 4 | 8 | Yes |
| US-10 | 5 | 7 | Yes |
| US-11 | 5 | 6 | Yes |
| US-12 | 4 | 9 | Yes |
| **Total** | **56** | **88** | **Yes** |

## Appendix B — Relationship to the security contract

The criteria in this document must pass in the **patched version**. The vulnerable version preserves the functional behavior described, but intentionally deviates at the three points detailed in `02-faro-store-security-contract.md`:

1. Inherited authentication mechanism with MD5 and loose comparison.
2. Back office order search built by SQL concatenation.
3. Insecure extraction of ZIP files during import.

The `VS-01` through `VS-08` verifications in the security contract are additional to the functional criteria and are run against both versions.

## Appendix C — Open decisions for implementation

These decisions do not change the stories or criteria, but must be resolved before coding:

- Concrete PHP framework or micro-structure (controllers, templates and repositories).
- Template engine and asset organization.
- Functional and security testing tool.
- Migration and seed strategy.
- Local proxy and `store.faro.test` resolution mechanism.
- Definitive palette and fonts within the approved visual direction.
- Initial set of original product images.
