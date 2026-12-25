# Clinic staff guides

Short, role-based guides for running the clinic day to day.

| Role | Guide | Main job |
| --- | --- | --- |
| Reception | [reception.md](reception.md) | Find or register patients, start visits, send to queue |
| Cashier | [cashier.md](cashier.md) | Invoices, payments, receipts, voiding, shift cash count |
| Triage / Nurse | [triage.md](triage.md) | Vitals, procedures, triage room assignment |
| Doctor | [doctor.md](doctor.md) | Consultation notes, diagnoses, lab orders, prescriptions |
| Laboratory | [laboratory.md](laboratory.md) | Sample collection, results, report approval |
| Pharmacy | [pharmacy.md](pharmacy.md) | Dispensing, stock checks, return-to-doctor, visit closing |
| Administrator | [admin.md](admin.md) | Users, roles, branch access, backups, ICD-11 codes |

## The patient journey
Reception → [Cashier: consultation fee for cash patients] → Triage → Doctor
→ Cashier: lab / medicine payment → Laboratory → Doctor review
→ Cashier: final payment → Pharmacy dispense → Visit closed



## Key rules staff should know

- **Cash patients** must pay the consultation fee before being sent to triage.
- **Insured / sponsor patients** and **emergencies** bypass the consultation fee gate.
- Only **one non-emergency patient per triage room** at a time, in check-in order.
- Sending a patient out of turn requires a **reason**.
- **Unpaid lab tests** are held at the cashier (except emergencies).
- **Pharmacy cannot dispense** unless the medicine is billed and in stock.
- Never share passwords; each staff member uses their own username.

## Demo / training mode

For local training, load demo data:

```bash
php artisan db:seed --class=InteractiveDemoSeeder