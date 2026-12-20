# Deploying AI Beauty (pretend-production guide)

## What this kit adds
| File | Purpose |
|---|---|
| `Dockerfile` | Builds one container: PHP 8.4 + Apache + Python/MediaPipe (for the face analysis) |
| `docker/` | Apache config, PHP settings, start-up script (migrates DB, seeds demo data, caches config) |
| `docker-compose.yml` | Run the production build on your own computer |
| `render.yaml` | One-click blueprint for the free Render hosting service |
| `.env.production.example` | The production settings, explained |
| `.dockerignore` | Keeps junk and secrets out of the image |
| `resources/views/beauty-bar/scanner-script.blade.php` | Updated: hides the "Live" (server webcam) mode on a deployed server |

Nothing in your app logic changes. Copy all of these into your project folder (the one with `artisan`).
Replace `scanner-script.blade.php` when asked (back it up first).

## Architecture (good for your presentation)
Phone/laptop browser -> HTTPS (hosting platform) -> Apache + Laravel (PHP) -> SQLite/MySQL database
                                                              \-> Python + MediaPipe (skin tone / undertone from a photo)
The AR lipstick try-on and 3D viewer run entirely in the visitor's browser (nothing is sent to the server).

## Option A - Free public link on Render (recommended)
You get a real `https://something.onrender.com` address that works on any phone, no ngrok.
1. Put the project on GitHub (GitHub Desktop: File -> Add local repository -> Publish repository, private is fine).
   Make sure `Dockerfile`, `docker/`, `render.yaml` are included.
2. Go to https://render.com -> sign up -> New + -> **Blueprint** -> pick your repository -> Apply.
3. Wait for the first build (10-15 minutes; the Python AI libraries are big).
4. When it says Live, copy your address (https://ai-beauty-xxxx.onrender.com).
   Render -> your service -> Environment -> set `APP_URL` to that address -> Save (it redeploys).
5. Open it on your phone, install it as an app, and try the AR page.

Free-plan behaviour to know about:
- It falls asleep after ~15 minutes without visitors; the first visit then takes ~1 minute. Open it 5 minutes before your meeting.
- The database resets whenever it redeploys/restarts: accounts you registered are lost, demo products come back automatically.
- Memory is limited (512 MB). If a face scan fails with a crash, upgrading the plan fixes it.

## Option B - Run the production build on your own computer (needs Docker Desktop)
    docker compose up --build
Open http://localhost:8080. Data is kept in a Docker volume between runs.
(The phone camera only works on https or localhost, so use Option A or an ngrok tunnel for phone tests.)

## Option C - A real server (VPS)
1. Rent a small Linux server (2 GB RAM), install Docker.
2. Copy the project, run `docker compose up -d --build`.
3. Point your domain at the server and put HTTPS in front (Caddy or Nginx + Let's Encrypt), forwarding to port 8080.
4. Set `APP_URL` to your https address and `SESSION_SECURE_COOKIE=true`.

## Production checklist (say you did these)
- [x] `APP_DEBUG=false`, `APP_ENV=production` (no error details shown to visitors)
- [x] Secrets live in environment variables, never in the code or Git
- [x] HTTPS everywhere; proxy headers trusted so links are https
- [x] Python/model files are not downloadable from the web
- [x] Uploaded face photos are deleted after one day (on every start)
- [x] Config and views are cached for speed
- [ ] Before a REAL launch: delete the seeded demo accounts (demo@example.com and others use the password "password"), switch to MySQL, add a privacy policy, and replace the Tailwind CDN script with a built stylesheet.

## Troubleshooting
- Build fails at the Python step: copy the last 20 lines of the build log and send them to me.
- Site shows "500": in Render open Logs; with `APP_DEBUG=false` the reason is only in the logs.
- Images/links point to http:// or a wrong address: `APP_URL` is not set to your https address.
- Face scan says it could not complete: use a clear, front-facing, well-lit photo; check Logs for Python errors.
