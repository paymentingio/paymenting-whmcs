# Paymenting for WHMCS

Crypto payments (USDT, TRX, BTC, …) for WHMCS invoices through the [Paymenting](https://paymenting.io) gateway.

**Download:** [paymenting-whmcs.zip](https://account.paymenting.io/downloads/paymenting-whmcs.zip)

## Install

1. Unzip `paymenting-whmcs.zip` into the WHMCS root folder. It adds:
   - `modules/gateways/paymenting.php` and `modules/gateways/paymenting/`
   - `modules/gateways/callback/paymenting.php`
   - `includes/hooks/paymenting.php`
2. WHMCS Admin → **System Settings → Payment Gateways → All Payment Gateways** → *Paymenting (Crypto)*.
3. Enter the **API key** (`pk_…`) and **secret key** (`sk_…`) from the Paymenting panel → My websites → your site (the WHMCS domain must be registered and approved there).
4. Check that the client currency code (Setup → Payments → Currencies) is one Paymenting accepts, for example `USD`, `EUR`, `IRT` or `IRR`.
5. Make sure the WHMCS cron runs every 5 minutes. It re-checks open payments.

You do not need to enter a webhook URL anywhere. The module sends `…/modules/gateways/callback/paymenting.php` with every payment.

## How it works

- **Pay button.** The client clicks *Pay* on the invoice. The module creates a payment for the invoice balance and redirects the client to the Paymenting payment page. Nothing is created until the click, and the button carries a signed token.
- **Signed webhook.** The gateway notifies `callback/paymenting.php`. The `X-Gateway-Signature` header is checked against the secret key.
- **Marking paid.** The module checks the paid amount against the invoice, then records the payment with `addInvoicePayment`. The Paymenting payment id is used as the transaction id, so a payment is never recorded twice.
- **Background re-check (WHMCS cron).** Open payments from the last 7 days are re-checked: every 4 minutes for the first 2 hours, then every 15 minutes, then hourly. This catches payments whose webhook was blocked, and partial or expired payments.
- **Return to the invoice.** When the client comes back to the invoice page, the payment is checked right away.
- **Gateway Log.** Partial, late and repeat payments are written there. The texts are in Persian or English, chosen in the module settings. Late payments and shortfalls are accepted in the Paymenting panel; once accepted, the invoice is marked paid automatically.
- **Expired payments.** The invoice stays *Unpaid*, so the client can pay it again.

Requirements: WHMCS 8.x, PHP 7.2+ with cURL.

---

# پیمنتینگ برای WHMCS

پرداخت فاکتورهای WHMCS با ارز دیجیتال (تتر، ترون، بیت‌کوین و …) از درگاه پیمنتینگ.

## نصب

1. فایل `paymenting-whmcs.zip` را در پوشهٔ اصلی WHMCS باز کنید.
2. در مدیریت WHMCS به **System Settings ← Payment Gateways ← All Payment Gateways** بروید و *Paymenting (Crypto)* را فعال کنید.
3. **کلید API** (`pk_…`) و **کلید محرمانه** (`sk_…`) را از پنل پیمنتینگ ← سایت‌های من ← سایت خودتان وارد کنید. دامنهٔ WHMCS باید در پنل ثبت و تأیید شده باشد.
4. کد واحد پول مشتری‌ها (Setup ← Payments ← Currencies) باید یکی از واحدهای پذیرفتهٔ پیمنتینگ باشد، مثل `USD`، `EUR`، `IRT` یا `IRR`.
5. کران (cron) WHMCS باید هر ۵ دقیقه اجرا شود. پرداخت‌های باز را دوباره بررسی می‌کند.

نشانی وبهوک را جایی وارد نکنید؛ با هر پرداخت فرستاده می‌شود.

## رفتار

- **پرداخت.** مشتری روی «پرداخت» در فاکتور می‌زند و به صفحهٔ پرداخت پیمنتینگ می‌رود.
- **اعلان امضاشده و ثبت پرداخت.** با اعلان امضاشده از درگاه، یا بررسی پس‌زمینه با کران، یا بازگشت مشتری به فاکتور، مبلغ چک می‌شود و فاکتور پرداخت‌شده می‌شود. هیچ پرداختی دو بار ثبت نمی‌شود.
- **Gateway Log.** پرداخت ناقص، دیرهنگام یا تکراری در آن ثبت می‌شود. پذیرش کسری یا پرداخت دیرهنگام در پنل پیمنتینگ انجام می‌شود و پس از پذیرش، فاکتور خودکار پرداخت‌شده می‌شود.
- **فاکتور منقضی‌شده.** «پرداخت‌نشده» می‌ماند تا مشتری بتواند دوباره پرداخت کند.
