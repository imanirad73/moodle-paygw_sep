# SEP payment gateway (`paygw_sep`)

> [!WARNING]
> **Under development (MATURITY_ALPHA).** Do not install this plugin on a live site yet. The database
> schema may still change between versions. Watch the
> [Releases](https://github.com/imanirad73/moodle-paygw_sep/releases) page for the first beta release.

A Moodle payment gateway for SEP (Saman Electronic Payment, پرداخت الکترونیک سامان, «سپ»), the internet
payment gateway of Saman. Users pay in Iranian Rial with any Shetab bank card, for everything that uses
Moodle payments, such as *Enrolment on payment* (`enrol_fee`).

## Features

- Works with every Moodle feature that uses the core payment subsystem (course fees and other plugins).
- Uses the current token-based SEP gateway (technical document version 3.6) with its JSON web services.
- The amount is always calculated on the server; the browser cannot change it.
- Every payment is confirmed directly with SEP (VerifyTransaction) before the purchase is delivered, and
  the amount, terminal and digital receipt confirmed by SEP are checked against the payment.
- Each SEP digital receipt (RefNum) can pay for one purchase only; repeated or forged returns from the
  payment page cannot deliver a purchase twice or make another user's payment fail. A receipt that was
  already verified elsewhere (for example by another system using the same terminal) is never delivered.
- If a purchase cannot be delivered after SEP took the money, or SEP confirms a different amount, the
  payment is reversed automatically (ReverseTransaction) so the money goes back to the payer's card.
- A scheduled task reverses uncertain payments and expires abandoned ones. Managers get a notification
  when a payment could not be reversed automatically.
- Every status change is logged as a Moodle event.
- Transactions page for administrators and finance staff, with status filter and SEP response codes.
- The SEP logo is shown in Moodle's payment dialog.
- Optional: send the user's mobile number to SEP so the payer's saved cards are offered.
- Optional surcharge, like other Moodle payment gateways.

## Requirements

- Moodle 4.5 or later (tested up to 5.3)
- PHP 8.1 or later
- A merchant contract with SEP (Saman Electronic Payment), which gives you a **terminal ID**
- The public IP address of your Moodle server registered with SEP for your terminal (otherwise SEP answers
  with "invalid merchant server address", code 8)
- The Moodle server must be able to reach `https://sep.shaparak.ir` (port 443)
- Your site should use HTTPS

## Installation

### Manual installation from a ZIP file

1. Download the latest release ZIP from the
   [Releases](https://github.com/imanirad73/moodle-paygw_sep/releases) page.
2. Extract it into `<moodle dirroot>/payment/gateway/sep`
   (for Moodle 5.1 and later: `<moodle dirroot>/public/payment/gateway/sep`).
3. Log in as an administrator and visit *Site administration → Notifications* to finish the installation.

### Installation with Git

```bash
cd <moodle dirroot>          # add /public for Moodle 5.1+
git clone https://github.com/imanirad73/moodle-paygw_sep.git payment/gateway/sep
```
Then visit *Site administration → Notifications*.

## Configuration

1. Enable the gateway in *Site administration → Plugins → Payment gateways → Manage payment gateways*.
2. Go to *Site administration → Payments → Payment accounts*, create an account (or use an existing
   one) and click **SEP (Saman Electronic Payment)** in its row. Fill in:
   - **Terminal ID** — the terminal number (MID) given by SEP;
   - **Send the mobile number to SEP** — off by default; when on, the mobile phone from the user's
     profile is sent so SEP can offer the payer's saved cards;
   - tick **Enable** and save.

   The form also shows the **return address** of your site, to which SEP sends the payer back.
3. Use the account where payments are set up. For course fees: enable *Enrolment on payment* in
   *Site administration → Plugins → Enrolments*, then add it to a course, choose the payment account and
   the currency **Iranian Rial**.

> [!IMPORTANT]
> SEP only accepts **Iranian Rial (IRR)**. Enter prices in Rial, not in Toman
> (1 Toman = 10 Rial). The gateway is only offered for items priced in IRR.

Site-wide settings are in *Site administration → Plugins → Payment gateways → SEP (Saman Electronic Payment)*:
- **Surcharge** — percentage added to the price when paying with this gateway;
- **SEP addresses** — the payment page and web service addresses (https only; empty means the default).
  Keep the defaults unless SEP gives you different addresses.

## Usage

1. The user clicks the payment button (for example *Select payment type* on a course), chooses
   **SEP (Saman)** and continues.
2. The user is sent to the SEP payment page, enters the card details there, and is sent back to Moodle.
3. Moodle confirms the payment with SEP and completes the purchase (for example, enrols the user in
   the course). The user sees the reference number of the payment.

If the payment fails or is cancelled, the user sees the reason given by SEP and can try again.
Money taken from a card for a payment that could not be completed is returned: SEP reverses payments
that the merchant did not confirm within 30 minutes by itself.

### Transactions

*Site administration → Plugins → Payment gateways → SEP transactions* lists all payments with their
order number, digital receipt, reference number, tracking number, masked card number, status and the
last SEP response. Users with the right capability can click **Check now** to resolve an unfinished
transaction immediately instead of waiting for the scheduled task. Managers who are not site
administrators open the page at `<your site>/payment/gateway/sep/transactions.php`.

SEP accepts reversals only within 50 minutes of a payment. If a payment could not be reversed
automatically, users with the capability `paygw/sep:managetransactions` and site administrators receive
a notification (*SEP payments that need attention*) with the order number, reference number and digital
receipt, so the case can be resolved with SEP or the payer can be refunded manually.

| Status | Meaning |
|---|---|
| New | Created, no payment token from SEP yet |
| Waiting for payment | The user was sent to the SEP payment page |
| Failed | SEP refused the request or the payment |
| Completed | Confirmed by SEP and delivered |
| To be reversed | SEP may hold the money but the purchase was not delivered; it is reversed automatically |
| Reversed | Reversed; the money goes back to the card |
| Expired | The user never came back from the payment page |

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `paygw/sep:viewtransactions` | View the SEP transactions page | Manager |
| `paygw/sep:managetransactions` | Use *Check now* on unfinished transactions and receive notifications about payments that need attention | Manager |

## Scheduled tasks

| Task | Default schedule | Purpose |
|---|---|---|
| Complete SEP transactions (`\paygw_sep\task\process_transactions`) | Every 10 minutes | Reverses uncertain payments, expires abandoned ones |

Make sure Moodle cron runs regularly; because of the 50-minute reversal window, do not run this task
less often than every 10 minutes.

## Privacy

The plugin stores, for each payment: the user, what was paid for, the amount, the terminal, the order
number, the SEP payment token, digital receipt, reference and tracking numbers, the masked card number
reported by SEP and the status. To process a payment it sends the order number and the amount (and, only
if enabled, the user's mobile number) to SEP; the card details are entered on the SEP payment page and
never reach Moodle.
It implements the Moodle Privacy API, so data can be exported and deleted through the standard
data-privacy tools. When the data of a user is deleted while one of their payments is still to be
reversed, that payment is kept without the user and card number, so the reversal can finish.

## Languages

English and Persian (فارسی) are included, with full right-to-left support.
Further translations are welcome via [AMOS](https://lang.moodle.org/).

## Upgrading

Replace the plugin folder with the new version (or `git pull`) and visit
*Site administration → Notifications*. See [CHANGES.md](CHANGES.md) for what changed.

## Uninstalling

*Site administration → Plugins → Plugins overview → Uninstall*. The transaction records of this gateway
are deleted; the payment records kept by Moodle itself remain.

## Support and bug reports

Please report bugs and request features in the
[issue tracker](https://github.com/imanirad73/moodle-paygw_sep/issues).
For security issues, do not open a public issue — email airid73@gmail.com instead.

Questions about your merchant contract, terminal or registered IP address must be addressed to SEP.

## Moodle release support

| Plugin version | Moodle versions |
|---|---|
| 0.1 | 4.5 – 5.3 |

## Author

Ali Imanirad — [imanirad.ir](https://imanirad.ir)

## License

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).

© 2026 Ali Imanirad

SEP, Saman Electronic Payment and Saman are names of their respective owners. The SEP logo
(`pix/img.png`, shown in the payment dialog) is a trademark of Saman Electronic Payment, taken from its
official website, and is not covered by the GPL licence of this plugin. This plugin is an independent
project and is not affiliated with or endorsed by them.

## راهنمای فارسی

<div dir="rtl">

> [!WARNING]
> **در حال توسعه (Alpha):** این افزونه را هنوز روی سایت اصلی نصب نکنید. ساختار پایگاه داده ممکن است
> در نسخه‌های بعدی تغییر کند. برای نخستین نسخه آزمایشی (Beta)، صفحه
> [Releases](https://github.com/imanirad73/moodle-paygw_sep/releases) را دنبال کنید.

### معرفی

درگاه پرداخت اینترنتی سپ (پرداخت الکترونیک سامان) برای Moodle. کاربران با همه کارت‌های عضو شبکه شتاب و
به ریال پرداخت می‌کنند؛ برای همه بخش‌هایی که از سامانه پرداخت Moodle استفاده می‌کنند، مانند «ثبت‌نام با پرداخت» (`enrol_fee`).

### امکانات

- استفاده از درگاه توکنی سپ (مستند فنی نسخه ۳٫۶) و وب‌سرویس‌های JSON آن.
- مبلغ همیشه در سرور محاسبه می‌شود و مرورگر نمی‌تواند آن را تغییر دهد.
- هر پرداخت پیش از تحویل خرید، مستقیماً از سپ تأیید (VerifyTransaction) می‌شود و مبلغ، ترمینال و رسید
  دیجیتالی تأییدشده با پرداخت مقایسه می‌شود.
- هر رسید دیجیتالی (RefNum) فقط برای یک خرید پذیرفته می‌شود؛ بازگشت تکراری یا جعلی از صفحه پرداخت
  نمی‌تواند خریدی را دو بار تحویل دهد.
- اگر پس از کسر مبلغ، تحویل خرید ممکن نباشد یا سپ مبلغ دیگری را تأیید کند، پرداخت به‌طور خودکار برگشت
  (ReverseTransaction) داده می‌شود.
- یک وظیفه زمان‌بندی‌شده پرداخت‌های نامعلوم را برگشت می‌دهد و پرداخت‌های رهاشده را منقضی می‌کند. اگر برگشت
  خودکار ممکن نشود، به مدیران اعلان فرستاده می‌شود.
- صفحه فهرست تراکنش‌ها برای مدیران و کارشناسان مالی.
- نمایش نشان (لوگوی) سپ در پنجره انتخاب روش پرداخت Moodle.
- امکان فرستادن شماره همراه کاربر به سپ برای نمایش کارت‌های ذخیره‌شده (اختیاری).

### پیش‌نیازها

- Moodle نسخه ۴٫۵ یا بالاتر (آزموده‌شده تا ۵٫۳) و PHP نسخه ۸٫۱ یا بالاتر
- قرارداد پذیرندگی با سپ (پرداخت الکترونیک سامان) و داشتن **شماره ترمینال**
- ثبت نشانی IP عمومی سرور Moodle برای ترمینال نزد سپ (در غیر این صورت سپ خطای «آدرس سرور پذیرنده نامعتبر است»، کد ۸ را می‌دهد)
- دسترسی سرور Moodle به `https://sep.shaparak.ir` (درگاه ۴۴۳)

### نصب

1. فایل ZIP آخرین نسخه را از صفحه [Releases](https://github.com/imanirad73/moodle-paygw_sep/releases) دریافت کنید.
2. آن را در مسیر `payment/gateway/sep` در پوشه Moodle باز کنید
   (در Moodle نسخه ۵٫۱ به بعد: `public/payment/gateway/sep`).
3. با حساب مدیر وارد شوید و به *مدیریت سایت ← اعلان‌ها* بروید تا نصب کامل شود.

یا با Git:

<div dir="ltr">

```bash
git clone https://github.com/imanirad73/moodle-paygw_sep.git payment/gateway/sep
```

</div>

### پیکربندی

1. در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← مدیریت درگاه‌های پرداخت*، درگاه «سپ» را فعال کنید.
2. در *مدیریت سایت ← پرداخت‌ها ← حساب‌های پرداخت* یک حساب بسازید و در ردیف آن روی «سپ (پرداخت الکترونیک سامان)» کلیک کنید.
   شماره ترمینال را وارد کنید، گزینه «فعال» را بزنید و ذخیره کنید.
3. برای فروش درس: «ثبت‌نام با پرداخت» را در *مدیریت سایت ← افزونه‌ها ← ثبت‌نام‌ها* فعال کنید، سپس آن را به درس
   اضافه کنید و حساب پرداخت و واحد پول **ریال ایران** را انتخاب کنید.

> [!IMPORTANT]
> سپ فقط **ریال (IRR)** را می‌پذیرد. قیمت‌ها را به ریال وارد کنید، نه تومان (هر تومان = ۱۰ ریال).

تنظیمات کلی (کارمزد اضافه و نشانی‌های سپ) در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← سپ* است.
نشانی‌های سپ را تا زمانی که سپ نشانی دیگری اعلام نکرده است تغییر ندهید.

### فهرست تراکنش‌ها

در *مدیریت سایت ← افزونه‌ها ← درگاه‌های پرداخت ← تراکنش‌های سپ* همه پرداخت‌ها با شماره سفارش، رسید دیجیتالی،
شماره مرجع، شماره پیگیری، شماره کارت پوشیده، وضعیت و آخرین پاسخ سپ دیده می‌شوند. با دکمه «بررسی اکنون»
می‌توان تراکنش ناتمام را بی‌درنگ بررسی کرد. سپ درخواست برگشت را فقط تا ۵۰ دقیقه پس از پرداخت می‌پذیرد؛
بنابراین اجرای منظم cron در Moodle (دست‌کم هر ۱۰ دقیقه) لازم است.

### حریم خصوصی

برای هر پرداخت، کاربر، مبلغ، شماره سفارش، رسید دیجیتالی، شماره مرجع و پیگیری، شماره کارت پوشیده و وضعیت
ذخیره می‌شود. اطلاعات کارت در صفحه پرداخت سپ وارد می‌شود و هرگز به Moodle نمی‌رسد.

### پشتیبانی

اشکال‌ها و پیشنهادها را در [بخش Issues](https://github.com/imanirad73/moodle-paygw_sep/issues) ثبت کنید.
مشکلات امنیتی را به‌صورت عمومی ثبت نکنید و به airid73@gmail.com ایمیل بزنید.
پرسش‌های مربوط به قرارداد پذیرندگی، ترمینال یا IP ثبت‌شده را باید از سپ بپرسید.

نام و نشان سپ و پرداخت الکترونیک سامان متعلق به صاحبان آن‌هاست. نشان سپ (`pix/img.png`) از وب‌سایت رسمی
سپ گرفته شده و مشمول مجوز GPL این افزونه نیست. این افزونه پروژه‌ای مستقل است و وابستگی یا تأییدی از سوی
آن‌ها ندارد.

</div>
