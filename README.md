# Interval timer

Phone-friendly interval timer for exercise and rest, with beeps, spoken cues, and a library of example and saved workouts.

Live: [https://sandgroper.net/interval](https://sandgroper.net/interval)

## Run locally

From this folder:

```bash
php -S 127.0.0.1:8777
```

Open `http://127.0.0.1:8777/`. There is no build step.

## What it does

- Timer page: start, pause, next, back, reset, theme, and a **Timers** dropdown.
- Settings page: choose a timer, edit the current workout, beeps, screen, voice, speech variables, and speech moments.
- Choosing a timer in the dropdown loads it immediately.
- **Save** keeps Settings changes on this device. Back without Save discards them.
- **Save timer** updates a loaded saved timer, including a rename. **Save as new** keeps the original and stores another copy.
- Editing an example and pressing Save, Save timer, or Save as new stores your own copy. The example stays unchanged.
- Timer names must be unique, including names that differ only by capitals.
- Saved timers stay in this browser only. Nothing is stored on the server.
- Settings lock while a workout is running. Press Reset to change them.

Each set can run for X minutes, a number of cycles, or until you tap Next. Up to 20 sets.

Speech phrases can use chips such as `{set}`, `{setName}`, and `{seconds}`. Help beside Speech moments explains the pills and When rules. Delete a speech moment to stop it speaking.

## Folder layout

| Path | Purpose |
|---|---|
| `index.html` | The whole app: page, styles, and script |
| `interval-timer.html` | Redirect to `./` |
| `sw.js` | Offline cache. Bump `CACHE_NAME` when app files change |
| `manifest.webmanifest` | Install metadata |
| `icon-*.png`, `apple-touch-icon.png` | App icons |
| `.htaccess` | Directory index, no listing, blocks `config*.php` |
| `data/.htaccess` | Blocks leftover `data/` files |
| `config.example.php` | Unused leftover from an earlier server-save plan |
| `README.md` | This file |
| `handover.md` | Notes for the next developer |

`config.php` and runtime files under `data/` are gitignored and are not part of the current app.

## Deploy

Shared cPanel over HTTPS.

- GitHub: `oicurmt3/Interval`
- Live path: `/home/perthrel/sandgroper.net/interval`
- Upload changed public files only. Do not upload `config.php`, secrets, or `data/*.json`.
