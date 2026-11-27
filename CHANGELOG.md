# Changelog

## 1.0.0

- Back in stock email alerts for guests and logged-in customers, one alert per product, email and website.
- GraphQL API: `subscribeBackInStock`, `unsubscribeBackInStock`, `customerBackInStockSubscriptions` and the non-cacheable `backInStockStatus` query.
- Luma "Notify Me" form on out-of-stock product pages, full-page-cache safe.
- Cron in its own group and process: one stock query per 1000 products, max 1000 emails per run, one store emulation per store, up to 5 attempts before an alert is marked failed, nightly cleanup of sent and of never-sent alerts.
- One-time email with product image and a "Shop now" button.
- Admin grid with filters, mass delete and CSV/XML export, behind its own ACL resource.
- Protection: guest rate limit per hashed IP, max pending alerts per email, generic errors for hidden or disabled products, customers can only remove their own alerts, optional native reCAPTCHA for guests on both the Luma form and GraphQL.
- Unit tests and GraphQL API-functional tests.
