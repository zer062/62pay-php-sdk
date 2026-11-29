# Changelog

## Unreleased

### Added

- `pole` on customers and invoices (PAY-522). Requests: `CustomerCreateInput::make()`, `CustomerUpdateInput::fromArray()`,
  `InvoiceCreateInput` (new trailing constructor argument `pole` and the `pole` key in `fromArray()`) and
  `InvoiceUpdateInput::fromArray()` accept the exact name of a pole of the account. An unknown name is ignored by the API.
  Invoice creation without `pole` inherits the customer's pole.
- Update inputs send `pole` only when the key is given: omitted keeps the current pole, `null` or `''` unlinks, a name
  relinks. `pole` is the only field whose `null` is sent; other `null` fields are still dropped.
- `PoleResponse` (`id()`, `name()`) and `CustomerResponse::pole()` / `InvoiceResponse::pole()`, returning `null` when the
  API sends `pole: null` or no `pole` key (older API versions). The property has a default value, so objects serialized
  with 0.0.25 or earlier still unserialize and return `null` from `pole()`.

## 0.0.25

### Breaking

- `InvoiceCreditCardInput` requires `client_ip`: the constructor argument `clientIp`, placed before
  `installments`, and the `client_ip` key in `fromArray()`. It must be the buyer's IP (IPv4 or IPv6),
  captured from the original browser request. A missing or malformed value throws `InvalidArgumentException`
  before any HTTP call.
- `InvoiceService::payWithCreditCard()` sends `client_ip` in the JSON body of
  `POST /invoices/{invoice}/pay/credit-card`. When the API rejects the field with a 422 (for example, a
  non-public IP in production), the error is returned in `InvoiceCreditCardPaymentResponse::raw()` under
  `errors[].meta.fields`.

### Deploy order

1. Publish this SDK version.
2. Update the WooCommerce plugin to capture the buyer's IP and pass it to the SDK.
3. Deploy the 62Pay API version that requires `client_ip` (zer062/62pay#1051).

The SDK sends no ClearSale SessionID, app key or credentials. 62Pay generates the session on the server.

### Added

- PHPUnit test suite (`composer test`).
