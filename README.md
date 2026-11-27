# Mirjana_BackInStock

Back in stock email alerts for Magento 2 / Adobe Commerce, built API-first with GraphQL.

Customers (or guests) subscribe to an out-of-stock product. A cron job checks stock every 15 minutes and emails subscribers once the product is available again.

## Features

- GraphQL mutations to subscribe / unsubscribe, and a query for the customer's own subscriptions (with pagination)
- Guest and logged-in customer support (guests can be disabled in config)
- Duplicate protection: subscribing twice returns the existing pending subscription
- Composite products (configurable, bundle, grouped) require a specific child SKU
- Cron checks stock for up to 1000 products in a single query
- Runs in its own cron group (separate process), so slow SMTP never blocks indexers or orders
- Max 1000 emails per run, one store emulation per store instead of per email
- Failed emails are retried; after 5 failed attempts an alert is marked **Failed** so a bad address can't block the queue (a run where no email goes out at all counts as a mail server problem and is not counted)
- Emails to customers go to their current account email, even if they changed it after subscribing
- Daily cleanup of sent alerts, and of alerts that were never sent (configurable), so guest emails are not stored forever
- Store-scoped config and a translatable, one-time email with product image and a "Shop now" button
- Admin grid (Catalog → Inventory → Back In Stock Alerts) with filters, mass delete and CSV/XML export
- Luma "Notify Me" form on out-of-stock product pages (AJAX, full-page-cache safe)
- `backInStockStatus` query so headless storefronts can show "You'll be notified" per product
- Service contracts (repository + management interfaces), declarative schema, unit tests

## Requirements

- Magento 2.4.6+ / Adobe Commerce
- PHP 8.1 – 8.4

## Installation

```bash
mkdir -p app/code/Mirjana/BackInStock
# copy module files into app/code/Mirjana/BackInStock
bin/magento module:enable Mirjana_BackInStock
bin/magento setup:upgrade
bin/magento cache:flush
```

## Configuration

**Stores → Configuration → Catalog → Catalog → Back In Stock Alerts**

| Setting | Default |
|---|---|
| Enabled | Yes |
| Enable Back In Stock for Guests | Yes |
| Guest Subscriptions per IP per Hour | 10 |
| Max Pending Alerts per Email | 20 |
| Delete Sent Alerts After (Days) | 90 |
| Delete Unsent Alerts After (Days) | 365 |
| Email Sender | General Contact |
| Email Template | Back In Stock Alert |

### Recommended

Set **Stores → Configuration → Catalog → Inventory → Stock Options → Display Out of Stock Products** to **Yes**. Otherwise out-of-stock products are hidden on the storefront and customers can't subscribe to them.

## GraphQL

### Subscribe (guest)

```graphql
mutation {
  subscribeBackInStock(input: { sku: "24-MB01", email: "jane@example.com" }) {
    id
    sku
    product_name
    status
    created_at
  }
}
```

### Subscribe (customer)

Send the customer token in the `Authorization: Bearer <token>` header. The account email is used, so `email` can be omitted.

```graphql
mutation {
  subscribeBackInStock(input: { sku: "24-MB01" }) {
    id
    email
    status
  }
}
```

### Customer subscriptions

```graphql
query {
  customerBackInStockSubscriptions(pageSize: 10, currentPage: 1) {
    total_count
    items {
      id
      sku
      product_name
      status
      notified_at
    }
    page_info {
      current_page
      total_pages
    }
  }
}
```

### Unsubscribe

```graphql
# Customer (requires token)
mutation {
  unsubscribeBackInStock(input: { id: 12 })
}

# Guest, by subscription token (reserved for a future confirmation email)
mutation {
  unsubscribeBackInStock(input: { token: "a1b2c3..." })
}
```

### Subscription status for products

Returns whether the logged-in customer already has an alert for each SKU (always `false` for guests). Max 50 SKUs.

```graphql
query {
  backInStockStatus(skus: ["24-MB01", "24-MB02"]) {
    sku
    subscribed
  }
}
```

This is a separate, non-cacheable query on purpose. A field on `ProductInterface` would end up in cached product responses that are shared between customers of the same group, so one customer could see another customer's status.

### Errors

| Case | Error category |
|---|---|
| Invalid email, unknown SKU, product already in stock | `graphql-input` |
| Guest subscribe when guests are disabled | `graphql-authorization` |
| Unsubscribe by id without customer token | `graphql-authorization` |
| Subscription not found / belongs to another customer | `graphql-no-such-entity` |

## reCAPTCHA (optional)

Uses Magento's native reCAPTCHA, on both entry points: the Luma "Notify Me" form and the GraphQL mutation. One setting controls both. Off by default, guests only.

Enable it in **Stores → Configuration → Security → Google reCAPTCHA Storefront → Storefront → Enable for Back In Stock Subscription (Guests)** and pick a type. GraphQL supports invisible types only (v2 invisible or v3), so use one of those if you have a headless storefront.

GraphQL clients send the token in a header:

```
X-ReCaptcha: <token>
```

Headless storefronts can read the site key and type with the native query:

```graphql
query {
  recaptchaFormConfig(formType: BACK_IN_STOCK_SUBSCRIBE) {
    is_enabled
    configurations { website_key re_captcha_type }
  }
}
```

## Security

- **Bots:** optional native reCAPTCHA for guests, on both the Luma form and GraphQL, so neither can be used to bypass the other
- **Spam / email bombing:** guest rate limit per IP (hashed, never stored raw) and a cap of pending alerts per email
- **SKU enumeration:** missing, disabled and other-website products return the same generic error
- **IDOR:** customers can only remove their own subscriptions; foreign ids return "not found"
- **Subscription token:** random 32-char token, unique per subscription
- **Injection:** all queries use bound parameters; email template variables are escaped by Magento

### Client IP behind a proxy or CDN

The guest rate limit uses Magento's `RemoteAddress`. Behind Cloudflare, Varnish or a load balancer, Magento sees the proxy IP unless told which header holds the real one, and then all guests would share one limit. Configure it in `app/etc/di.xml`:

```xml
<type name="Magento\Framework\HTTP\PhpEnvironment\RemoteAddress">
    <arguments>
        <argument name="alternativeHeaders" xsi:type="array">
            <item name="cloudflare" xsi:type="string">HTTP_CF_CONNECTING_IP</item>
        </argument>
    </arguments>
</type>
```

Use the header your proxy actually sets (for example `HTTP_X_FORWARDED_FOR`), and only one that clients cannot spoof directly.

## Luma storefront

On product pages of out-of-stock simple and virtual products, a "Notify Me" form is added to the `alert.urls` container (the same place Magento puts its own product alerts).

- Guests enter an email; logged-in customers only click the button.
- The page HTML is the same for everyone because product pages are full-page cached. The login state comes from `customer-data` in JS.
- Submits to `backinstock/subscription/subscribe` via AJAX, with form key, guest rate limit and the same validation as GraphQL.
- If "Enable Back In Stock for Guests" is off, guests see a sign-in link instead of the email field.
- If reCAPTCHA is enabled, the widget is added to the form and checked on the server for guests.

Configurable products are not covered on Luma yet: stock is tracked per child, so the form would need to react to the selected option.

## Running the cron manually

```bash
bin/magento cron:run --group=mirjana_back_in_stock
```

## Tests

### Unit

```bash
cd dev/tests/unit
../../../vendor/bin/phpunit ../../../app/code/Mirjana/BackInStock/Test/Unit
```

Covers subscription rules, the rate limiter, the GraphQL subscribe resolver and the reCAPTCHA hook.

Standalone (as in CI), from the module folder:

```bash
composer config repositories.mage-os composer https://mirror.mage-os.org/
composer install
vendor/bin/phpunit
```

GitHub Actions runs the unit tests on PHP 8.2 and 8.3 and the Magento Coding Standard on every push.

### GraphQL API-functional

`Test/Api/BackInStockGraphQlTest.php` runs real GraphQL requests against an installed store, using Magento's data fixtures (products, customer) and config fixtures.

Covers: guest subscribe, duplicates, invalid email / unknown SKU / in-stock errors, guests disabled, guest rate limit, max alerts per email, customer subscribe + list + status + unsubscribe, and authorization checks.

Requires a configured `dev/tests/api-functional/phpunit_graphql.xml` (see Magento's [API functional testing docs](https://developer.adobe.com/commerce/testing/guide/api-functional/)):

```bash
cd dev/tests/api-functional
../../../vendor/bin/phpunit -c phpunit_graphql.xml ../../../app/code/Mirjana/BackInStock/Test/Api
```

## Notes

Stock is checked with `StockRegistryInterface` (default stock). For multi-source inventory (MSI) with several stocks, replace `Model/StockChecker` with an implementation based on `IsProductSalableInterface`.

## Roadmap

- Luma form for configurable product options
- Confirmation email for guests with a cancel link (also acts as a light double opt-in)

## License

MIT
