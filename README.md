# Qsounds (server)

The Laravel server for **QsoundsXpro**, the music practice app for drummers and other musicians.
Developed by **Qudroid Systems**.

It handles accounts, sync, the groove library, push notifications, payments, and the heavy audio work
the apps cannot do on a phone: stem separation (Demucs) and beat detection, run as queued jobs.

## Set up (local, XAMPP)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/Qsounds
composer install
cp .env.example .env
php artisan key:generate
# create the "qsounds" database in phpMyAdmin, then set ADMIN_EMAIL / ADMIN_PASSWORD in .env
php artisan migrate --seed
composer run dev        # server + queue worker
php artisan test
```

## API

Base URL: `/api/v1`. Bearer tokens (Laravel Sanctum). Every response uses one envelope:

```json
{ "success": true,  "message": "…", "data": …, "meta": { … } }
{ "success": false, "message": "…", "code": "…", "errors": { … } }
```

| Method | Path | |
| --- | --- | --- |
| GET | `/health` | server check |
| POST | `/auth/register`, `/auth/login` | returns `token` and `user` |
| POST | `/auth/forgot-password`, `/auth/reset-password` | 6-digit code by e-mail |
| GET / PATCH | `/auth/me` | profile |
| PUT | `/auth/password` | change password |
| POST | `/auth/logout`, `/auth/logout-all` | |
| POST / DELETE | `/devices` | push token for this device |
| GET / POST | `/notifications…` | inbox |
| GET | `/jobs`, `/jobs/{job_id}` | background job progress |

## Production notes

- A permanent queue worker (Supervisor) is needed for stem separation: jobs can run for minutes.
- Cron: `* * * * * cd /path/to/qsounds && php artisan schedule:run`.
- Firebase service-account JSON goes in `storage/app/fcm-service-account.json` (git-ignored).
- Audio tools on the server: `pip install demucs` and `ffmpeg` (see `DEMUCS_BIN`, `FFMPEG_BIN`).
