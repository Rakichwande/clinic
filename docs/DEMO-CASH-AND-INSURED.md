# Demo: cash and insured patients

Made-up data for a Juba outpatient clinic, priced in SSP. All prices are placeholders.

```
php artisan migrate
php artisan db:seed
```

Password for every demo user: `1234`. Facility `DEMO-SS-01`, branch `MAIN`.
Set `TRIAGE_DEMO_RANGES=true` in `.env` to see red flags. These ranges are not clinically approved.

## Expected flow

| Step | Cash patient | Insured patient | Emergency |
| --- | --- | --- | --- |
| Reception picks payer, fee and triage room | Fee required | Fee optional | Fee optional |
| Cashier before triage | Pays in full | Skipped | Skipped |
| Triage room queue | Appears after payment | Appears at once | Appears at once, top |
| Procedures at triage | Added to bill | Added to insurer bill | Added to bill |

## Try it

| Patient | Check in as | What should happen |
| --- | --- | --- |
| DEMO-0020 Martha Abuk Aluel | Walk-in cash, Triage | Waits at Cashier, then Triage after payment |
| DEMO-0021 Daniel Riek Gatwech | Demo Health Insurance, Triage Room 2 | Straight to Triage Room 2 |
| DEMO-0022 Esther Kiden Poni | Community Health Programme, Triage | Straight to Triage |
| DEMO-0023 Samuel Wani Modi | Walk-in cash, emergency | Straight to triage, listed first |

As `demo.cashier`: open Billing, create the invoice for DEMO-0020 and record payment
(open a cash shift first for cash, or use mobile money with any reference).
As `demo.nurse`: choose the triage room, record vitals, add a procedure, send to a doctor.

## Not built yet

Insurance member and claim numbers, billing for drugs, voiding a billed test,
pharmacy dispensing and closing visits.
