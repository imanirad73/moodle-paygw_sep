# Changes

## 0.1.0 (2026-12-25) — alpha

First development version.

- Payments in Iranian Rial through the SEP (Saman Electronic Payment) token-based gateway, for every
  Moodle feature that uses the core payment subsystem.
- Server-side amount, verification with SEP before delivery with a check of the confirmed amount,
  terminal and digital receipt, one purchase per digital receipt, automatic reversal when delivery fails.
- Scheduled task to reverse uncertain transactions and expire abandoned ones.
- Transactions page with status filter and "Check now" action.
- Optional mobile number, surcharge, configurable SEP addresses, payment page address given by SEP
  (neo-pg) accepted for SEP domains only.
- Manager notifications for payments that could not be reversed; events for status changes.
- SEP logo in the payment dialog.
- Privacy API provider. English and Persian language packs.
