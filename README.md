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
| GET | `/health` | server check; `separation` says whether songs can be split here |
| GET | `/capabilities` | audio tools on this server (Demucs, ffmpeg, queue worker) and why separation is off |
| POST | `/auth/register`, `/auth/login` | returns `token` and `user` |
| POST | `/auth/forgot-password`, `/auth/reset-password` | 6-digit code by e-mail |
| GET / PATCH | `/auth/me` | profile |
| PUT | `/auth/password` | change password |
| POST | `/auth/logout`, `/auth/logout-all` | |
| POST / DELETE | `/devices` | push token for this device |
| GET / POST | `/notifications…` | inbox |
| GET | `/jobs`, `/jobs/{job_id}` | background job progress |
| POST | `/sync/patterns` | two-way sync of the user's patterns (`since`, `changes` → `server_time`, `changes`) |
| GET | `/grooves`, `/grooves/{slug}` | groove library (filters: `genre`, `difficulty`, `q`, `updated_since`) |
| GET / POST / PUT / DELETE | `/admin/grooves…` | manage the library (admin role) |
| GET / POST | `/separations` | list, or upload a song (`file`, `stems` = 2, 4 or 6) to split into stems; or send the raw audio as the body (`Content-Type: audio/*`, `?stems=&title=`, file name in `X-Filename`) |
| GET / DELETE | `/separations/{id}` | progress, tempo, key, stems with waveform points; delete |
| GET | `/separations/{id}/stems/{name}` | download one stem (MP3) |
| POST | `/separations/device` | a song split on the player's computer, to keep in the cloud (`title`, `stems`, `bpm`, `key`, `chords`, `duration_ms`) |
| PUT | `/separations/{id}/stems/{name}` | upload one stem of a device song (`file` + `peaks`, or raw body + `X-Peaks`); `name`: Vocals, Drums, Bass, Other, Guitar, Piano, Instrumental |
| POST | `/separations/{id}/finish` | all stems uploaded: the song is ready on every device |

When the server can't split songs, `POST /separations` answers **503** with `code: separation_unavailable`, and the apps
split the song on the device instead. `QSOUNDS_SERVER_SEPARATION` (`auto`, `on`, `off`) decides; `auto` needs Demucs,
ffmpeg and a permanent queue worker. Check with `php artisan qsounds:audio-check`.

## Admin dashboard

`/admin` on the website, for accounts with the admin role: stats, players (disable, temporary password, sign out,
make admin), the groove library (add, edit, hide, delete) and stem separation (retry failed songs, delete).
Make an existing account an admin with `php artisan qsounds:admin you@example.com` (`--remove` to undo).

## Groove library

`php artisan db:seed` loads the starter grooves from `database/seeders/data/grooves.json`, the same list the app
ships with (`lib/data/grooves.dart`), so the library works offline from the first start and grows online.

## Production notes

- A permanent queue worker (Supervisor) is needed for stem separation: jobs can run for minutes.
- Cron: `* * * * * cd /path/to/qsounds && php artisan schedule:run`.
- Firebase service-account JSON goes in `storage/app/fcm-service-account.json` (git-ignored).
- Audio tools on the server: `pip install demucs librosa` and `ffmpeg` (see `DEMUCS_BIN`, `FFMPEG_BIN`, `PYTHON_BIN`).
  librosa is optional: without it, songs get no tempo or key.
- PHP uploads: set `upload_max_filesize` and `post_max_size` to at least 64M (songs up to 60 MB).
- Some hosts' firewalls (ModSecurity / Imunify360) refuse every multipart file upload with an nginx "403 Forbidden"
  page before PHP runs. Turn that rule off for the domain, or have the apps send the raw body (see `/separations`).
- `DB_QUEUE_RETRY_AFTER` must stay above the separation timeout (1800 s); the default is 1900.
- A separation runs up to 30 minutes on a CPU: run the worker with `php artisan queue:work --timeout=1800`.
