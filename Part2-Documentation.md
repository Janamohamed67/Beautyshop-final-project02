# Beauty Cosmetics Shop - Updated Phase II Documentation

**Course:** Network and Web Programming (CNC111)  
**Implementation:** HTML5, CSS3, JavaScript, PHP, MySQL, AJAX (XMLHttpRequest), JSON and XML.

## 1. Phase II project scope

Phase I delivered the customer-facing pages, product catalogue, cart, checkout interface and order confirmation using HTML, CSS and JavaScript. Phase II keeps that interface and adds a server-side layer. Products are read from MySQL, category data is returned as XML, order submission is handled by PHP, and contact inquiries are stored in the database.

The application remains a student demonstration: it does not process real card payments, store card numbers/CVV, send email, or provide an administrator dashboard.

## 2. Requirements and stakeholders

### Main stakeholders

- **Customers:** browse products, manage the cart and submit orders.
- **Website administrator:** product and order management is future scope, not part of this customer-facing implementation.
- **Development team:** designs, implements and tests the website.
- **Teaching assistant / supervisor:** evaluates the project and provides feedback.
- **Suppliers:** provide cosmetic products.
- **Delivery service:** delivers submitted orders to customers.

### Functional requirements

| ID | Requirement |
|---|---|
| FR1 | View the home page and featured products. |
| FR2 | Browse products and filter by category. |
| FR3 | Search products by name, brand or category. |
| FR4 | View product details, image and price. |
| FR5 | Add products to the cart. |
| FR6 | Update quantities and remove cart items. |
| FR7 | View subtotal, discount, shipping and total. |
| FR8 | Enter customer information and validate it on client and server. |
| FR9 | Submit an order and view a confirmation. |
| FR10 | Read About Us and submit a contact inquiry. |
| FR11 | Load products as JSON and categories as XML through AJAX. |
| FR12 | Store customers, orders, order items and contact messages in MySQL. |

### Non-functional requirements

| Quality | Requirement |
|---|---|
| Usability | Clear navigation and short path from browsing to confirmation. |
| Performance | Small asynchronous API requests; no full-page refresh for product/category data. |
| Reliability | Server calculates totals and stores order rows in a transaction. |
| Compatibility | Standard HTML, CSS, JavaScript, PHP and MySQL; verify supported browsers manually. |
| Responsiveness | Existing responsive layout adapts to desktop, tablet and mobile. |
| Maintainability | HTML, CSS, JavaScript, PHP APIs, configuration and SQL schema are separated. |
| Security | Server validates incoming values, uses prepared statements and does not receive card data. |

### Existing diagrams

The Phase I customer journey and Phase II purchase workflow are represented in the included diagrams:

![Activity diagram](activity-diagram.png)

![Sequence diagram](sequence-diagram.png)

## 3. Architecture and request flow

```mermaid
flowchart LR
  A[Browser: HTML CSS JavaScript] -->|XMLHttpRequest GET JSON| B[PHP API]
  A -->|XMLHttpRequest GET XML| B
  A -->|XMLHttpRequest POST JSON| B
  B -->|PDO prepared statements| C[(MySQL Database)]
  C --> B
  B -->|JSON or XML response| A
```

### Endpoints

| Endpoint | HTTP method | Request / response | Responsibility |
|---|---|---|---|
| `products.php` | GET | JSON response | Returns active product records from `products`. |
| `categories.php` | GET | XML response | Returns distinct categories from `products`. |
| `create_order.php` | POST | JSON request and response | Validates checkout input, recalculates totals, and saves an order transactionally. |
| `contact.php` | POST | JSON request and response | Validates and saves a Contact Us message. |

### Typical AJAX flow

1. A page event occurs, such as page load or form submission.
2. JavaScript creates an `XMLHttpRequest` object.
3. `open()` selects the HTTP method and endpoint.
4. `send()` transmits the request asynchronously.
5. The server reads the request and uses MySQL when needed.
6. The response callback checks the HTTP status and processes the returned JSON or XML.
7. JavaScript updates only the relevant part of the DOM; the whole page is not reloaded for the data request.

## 4. Database design

### Tables

| Table | Main columns | Purpose |
|---|---|---|
| `products` | `id` (PK), `category`, `brand`, `name`, `price`, `discount`, `is_featured`, `image`, `description`, `is_active` | Stores the shop catalogue. |
| `customers` | `id` (PK), `full_name`, `email`, `phone`, `address`, `city` | Stores delivery information for each submitted order. |
| `orders` | `id` (PK), `order_code` (unique), `customer_id` (FK), `subtotal`, `discount_amount`, `shipping_fee`, `total_amount`, `promo_code`, `payment_method`, `order_status` | Stores one checkout transaction. |
| `order_items` | `id` (PK), `order_id` (FK), `product_id` (FK), `product_name`, `quantity`, `unit_price`, `line_total` | Stores the products included in an order. |
| `contact_messages` | `id` (PK), `sender_name`, `sender_email`, `message_text` | Stores inquiries sent from Contact Us. |

### Relationships

```mermaid
erDiagram
  CUSTOMERS ||--o{ ORDERS : places
  ORDERS ||--|{ ORDER_ITEMS : contains
  PRODUCTS ||--o{ ORDER_ITEMS : appears_in
  CUSTOMERS { int id PK }
  ORDERS { int id PK
    int customer_id FK }
  ORDER_ITEMS { int id PK
    int order_id FK
    int product_id FK }
  PRODUCTS { int id PK }
```

- One customer can place many orders.
- One order contains one or more order items.
- One product can appear in many order items.
- `order_items` stores the product name and unit price at purchase time, so the order history remains understandable if catalogue details later change.

Import `schema.sql` to create the database, tables and 20 starter products.

## 5. AJAX and data interchange

### JSON

`products.php` returns product records as JSON. `main.js` requests that endpoint using `requestJSON()` in `api.js`. The helper uses `XMLHttpRequest`, sets the request headers, sends the request, and calls `JSON.parse(xhr.responseText)` when the response arrives.

For order submission, `buildOrderRequest()` creates a JavaScript object containing customer details, payment selection, product IDs, quantities and the promo code. `requestJSON()` uses `JSON.stringify()` to convert that object to JSON text before sending it with POST to `create_order.php`. The PHP endpoint decodes the JSON body and returns a JSON confirmation object.

### XML

`categories.php` returns a valid XML document similar to:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<categories>
  <category>Fragrance</category>
  <category>Hair Care</category>
  <category>Makeup</category>
  <category>Skincare</category>
</categories>
```

`loadCategoriesFromXML()` sends an asynchronous GET request. When the request is complete and the status is 200, it reads `xhr.responseXML`, calls `getElementsByTagName("category")`, gets each category's `textContent`, creates HTML button elements with `document.createElement()`, and appends them to the category-filter container. This demonstrates XML DOM parsing rather than treating XML as one large string.

## 6. Client-side and server-side validation

### Client side (JavaScript)

`checkout.js` uses the form `submit`, `blur`, `input` and `change` events through `addEventListener()`. The `rules` object contains validation functions and regular expressions for: full name, email, Egyptian mobile number, address, city, card number, expiry date and CVV. Field errors are placed beside the matching controls; the first invalid field receives focus. The card fields are only checked locally for the demonstration and are not included in the AJAX request.

`main.js` also checks the Contact Us form before sending it.

### Server side (PHP)

`create_order.php` repeats validation because browser validation can be bypassed. It checks the name pattern, email format, Egyptian phone pattern, address length, allowed city, payment option, promo code, product IDs and quantities. `contact.php` independently validates contact name, email and message length. The PHP server never trusts the price or total sent by the browser.

### Calculation and integrity

The server loads product prices and discounts from MySQL, calculates the subtotal, applies the `BEAUTY10` promo discount when supplied, determines shipping (50 EGP below the free-shipping threshold; free from 1,000 EGP after promo discount), and computes the final total. It then inserts the customer, order and all order items inside one database transaction. On failure, the transaction is rolled back.

Prepared SQL statements are used to keep user data separate from SQL commands. No card number, expiry date or CVV is sent to PHP or stored in MySQL.

## 7. Front-end evaluation notes

- The pages use lowercase element names, correctly nested and closed container elements, quoted attributes, and XHTML-compatible self-closing syntax for void elements such as `meta`, `link`, `input` and `br`. Boolean attributes are written with explicit values, and the document root declares the XHTML namespace. The eight page files were parsed locally as XML to verify well-formedness. This is a well-formedness check; perform the final W3C validator check on the submitted version as part of final browser testing.
- Styling remains in the external CSS files under ``. The project uses element, class, ID, attribute, descendant/child and pseudo-class selectors. The responsive stylesheet contains the existing desktop/tablet/mobile layout rules.
- Behavior remains separated into external JavaScript files: `products.js`, `api.js`, `main.js`, `cart.js` and `checkout.js`. Event handling uses `addEventListener()` rather than inline `onclick`/`onerror` attributes.

## 8. Files added or changed

| File | Change |
|---|---|
| `database.php` | MySQL connection settings and PDO connection. |
| `schema.sql` | Database and table definitions plus starter product records. |
| `_common.php` | Shared JSON responses, request checks and database helper. |
| `products.php` | JSON product API. |
| `categories.php` | XML category API. |
| `create_order.php` | Server-side checkout validation, total calculation and database transaction. |
| `contact.php` | Server-side contact validation and persistence. |
| `api.js` | Reusable XMLHttpRequest helper for JSON requests. |
| `main.js` | Loads product JSON, loads category XML, and submits contact messages. |
| `checkout.js` | Posts the order to PHP and uses the server response for confirmation. |
| `cart.js` | Refreshes cart totals after the server product catalogue is loaded. |
| `products.html` | Category buttons are generated from XML data. |
| `confirmation.html` | Print action uses an external JavaScript event listener. |

## 9. Testing checklist

Run the website through Apache/PHP with MySQL active and the schema imported. Do not use `file://` URLs.

| ID | Test | Expected result |
|---|---|---|
| P1 | Open Home and Products pages | Products are returned by `products.php` and rendered. |
| P2 | Open Products page | Category filter buttons are parsed from `categories.php` XML. |
| P3 | Search and choose a category | The visible products match both filters. |
| P4 | Add products and reload Cart | Cart quantities persist in localStorage; current product prices are used. |
| P5 | Apply `BEAUTY10` | Client shows the 10% promo discount. |
| P6 | Submit empty/invalid checkout | JavaScript displays field errors; no order request is sent until client validation passes. |
| P7 | Send a forged invalid checkout request | PHP returns HTTP 422 and field-specific validation errors. |
| P8 | Place a valid order | PHP recalculates totals and stores customer, order and order items in MySQL. |
| P9 | Inspect order tables | One row exists in `customers`, one in `orders`, and one row per product in `order_items`. |
| P10 | Inspect stored payment data | Only `cod` or `card_demo` is stored; card details are not stored. |
| P11 | Submit a valid contact message | The message is stored in `contact_messages`. |
| P12 | Submit an invalid contact message directly to PHP | PHP returns HTTP 422. |
| P13 | Disable MySQL and reload | The page can fall back to the local catalogue, but order/contact saving reports a server/database error. |
| P14 | Test desktop and mobile layout | Existing responsive CSS keeps the interface usable without horizontal overflow. |
| P15 | Test Chrome, Firefox and Edge | Record the actual browser/version and Pass/Fail after manual checks. |

**Checks completed while preparing this version:** PHP syntax checks (`php -l`) passed for every PHP file; JavaScript syntax checks (`node --check`) passed for every JavaScript file; all eight static HTML files parsed successfully as XML; invalid checkout and contact payloads were rejected by PHP with HTTP 422 and field-specific errors. The preparation environment does not include the PDO MySQL driver or a running MySQL server, so successful database reads/writes and a full browser checkout were not verified here. **Do not mark database integration or browser compatibility as Pass until you run the project with MySQL and manually test Chrome, Firefox and Edge.**

## 10. Known limitations

- The database layer requires MySQL and PHP's PDO MySQL extension. The preparation environment used to assemble this archive did not have the PDO MySQL driver or a running MySQL server, so live database writes could not be tested here.
- Card payment is a demo-only selection. There is no payment gateway or real transaction.
- There is no administrator dashboard; the Phase I documentation placed product administration outside the customer-facing scope.
- The confirmation summary is copied into localStorage for display on the next page, while the authoritative order records are stored in MySQL.
- The browser cart still uses localStorage. The database remains the source of truth for product prices and the saved order.

## 11. Expected discussion questions

1. **Why did you add PHP?** The evaluation sheet accepts ASP.NET or PHP for server-side implementation. PHP was selected because the JSON lecture includes examples of exchanging JSON with a PHP server.
2. **Why do you need a database?** To persist products, customers, orders and order items outside the browser, and to make submitted orders available after refresh or on another device.
3. **What is AJAX?** Asynchronous JavaScript and XML; it lets the browser exchange data with a server in the background and update part of the page without reloading the whole page.
4. **Is AJAX a programming language?** No. It is a way of using JavaScript and HTTP requests to exchange data asynchronously.
5. **What is XMLHttpRequest?** A browser object used to send HTTP requests and receive server responses.
6. **What are `open()` and `send()`?** `open()` configures the HTTP method and URL; `send()` sends the request (and POST body when supplied).
7. **What is a callback?** A function executed when an asynchronous operation completes, such as the `onload` handler of XMLHttpRequest.
8. **What does status 200 mean?** The HTTP request succeeded. The order endpoint returns 201 when a new order is created.
9. **What is JSON?** A text-based data interchange format made of name/value pairs, arrays and supported primitive values.
10. **What is `JSON.stringify()`?** It converts a JavaScript object or array into JSON text before sending it to the server.
11. **What is `JSON.parse()`?** It converts JSON text received from the server into a JavaScript object or array.
12. **Why use POST for placing an order?** The order payload is sent in the HTTP request body rather than being exposed in the URL; POST is appropriate for creating data.
13. **Why use XML as well as JSON?** The evaluation sheet asks for both. This project uses JSON for product and order data, and XML for category data.
14. **How do you read XML in JavaScript?** `XMLHttpRequest` returns `responseXML`; then `getElementsByTagName("category")` finds category nodes and `textContent` reads their values.
15. **What is the XML DOM?** A tree representation of XML elements and text nodes, with parent/child relationships and DOM methods.
16. **Why not use `innerHTML` on XML nodes?** XML DOM nodes should be read with XML DOM methods; `innerHTML` is an HTML-element property, not the method used to navigate XML content.
17. **Why validate on both client and server?** Client validation gives immediate feedback; server validation protects the database because client-side JavaScript can be disabled or bypassed.
18. **Why use regular expressions?** To check whether a value follows a required text pattern, such as a phone number or email-like format.
19. **Why use prepared statements?** They separate SQL commands from user-supplied values and help prevent SQL injection.
20. **Why does the server recalculate the total?** A user can edit browser data, so the server must take prices from the database and calculate discounts, shipping and total itself.
21. **Why do you need `order_items`?** One order can contain many products, and each line needs its own product, quantity and purchase-time unit price.
22. **Why use a database transaction?** The customer, order and order-item rows must be saved together; if a step fails, rollback prevents a partly saved order.
23. **Do you process card payments?** No. It is a student demonstration only. Card details are validated in the browser but are never sent to PHP or saved.
24. **What happens when the AJAX request fails?** The callback receives an error response and the page shows a user-friendly message; the whole browser page does not need to reload.
25. **What is the difference between GET and POST?** GET retrieves data and commonly places parameters in the URL; POST sends data in the request body and is used here to create orders and save inquiries.
