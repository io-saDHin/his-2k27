# Rahat Anwar HIS — Flutter companion app

Android/iOS companion app consuming the Laravel `/api/v1` endpoints.

## Setup

```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE=https://your-his-host/api/v1
```

For local dev against `php artisan serve` on the same machine/emulator:

```bash
flutter run --dart-define=API_BASE=http://10.0.2.2:8000/api/v1   # Android emulator
flutter run --dart-define=API_BASE=http://127.0.0.1:8000/api/v1   # iOS sim / desktop
```

## Auth

`POST /auth/login` → Bearer token stored in `flutter_secure_storage`.
Accounts with 2FA enabled get `requires_2fa: true` — OTP verification is a
planned follow-up (`POST /auth/otp/verify` already exists server-side).

## Screens (v0.1)

| Screen | Endpoint(s) |
|---|---|
| Login | `POST /auth/login`, `POST /auth/logout` |
| Home (permission-gated tiles) | `GET /auth/me` |
| OPD Queue (call/with-doctor/done) | `GET /queue`, `PATCH /queue/{id}/status` |
| Patients (search) | `GET /patients?q=` |
| Bed Board (wards + occupants) | `GET /ipd/beds` |
| Pharmacy stock (low-stock filter) | `GET /pharmacy/medicines` |
| Lab orders + results | `GET /lab/orders` |

## Roadmap

- [ ] 2FA OTP screen (`/auth/otp/verify`)
- [ ] Visit detail + vitals entry (`GET /visits/{id}`, `PATCH /visits/{id}/vitals`) — offline queue via drift
- [ ] Admission/discharge actions (`POST /ipd/admissions`, `PATCH …/discharge`)
- [ ] Invoices + dues (`GET /billing/invoices`, `/billing/invoices/dues`)
- [ ] Analyzer results live feed (`GET /lab/analyzer-results`)
- [ ] Push notifications for queue calls (FCM)
- [ ] DICOM viewer for PACS studies
