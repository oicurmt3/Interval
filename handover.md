# Handover

Interval is a single-page PWA in `index.html`. Vanilla HTML, CSS, and JavaScript. No framework, no build step, no server save.

## Decisions

- Deploy target is cPanel: `https://sandgroper.net/interval`, files in `/home/perthrel/sandgroper.net/interval`.
- Source of truth is GitHub `oicurmt3/Interval`, branch `main`.
- Workout settings, theme, and saved timers live in `localStorage` on the device.
- Example timers are hardcoded in `PRESET_TIMERS`. Ids start with `preset:`. User timers use `user:`.
- One **Timers** dropdown on the timer page and on Settings. Saved timers are listed first, then example categories.
- Choosing a dropdown row loads that timer. An empty Choose row restores the previous pick.
- **Save timer** updates a loaded user timer in place, including rename. **Save as new** stores another copy.
- If nothing is loaded, or an example is loaded, Save / Save timer / Save as new creates a user copy. Examples are never overwritten.
- Names clash if the trimmed lowercase text matches another saved timer or an example.
- The Settings delete icon removes only a selected saved timer. After delete, the current workout fields stay, and the loaded timer id is cleared.
- Speech moments have no On checkbox. Saving Settings writes each moment as on. Delete a moment to stop it. Countdown still stays silent when its number is 0.
- Built-in speech chips use an eye toggle. Hidden chips can still be typed as `{name}`.
- `interval-timer.html` only redirects to `./`.

## Storage keys

- `intervalTimer.settings.v4` — current workout and speech
- `intervalTimer.settings.v3` — migrated on load if v4 is missing
- `intervalTimer.theme` — `light` or `dark`
- `intervalTimer.userTimers.v1` — saved timers on this device
- `intervalTimer.activeTimer.v1` — loaded timer id

## Do not break

- Keep the app usable at 360px width.
- Bump `CACHE_NAME` in `sw.js` whenever `index.html` or other cached files change.
- Settings must stay locked from Start until Reset.
- Exercise and rest seconds clamp to 600. Ready seconds clamp to 600. Sets max out at 20.
- Do not put secrets in HTML, JS, or committed files.
- Do not upload `config.php`, `config.example.php` is optional, and never upload `data/*.json` or `.cursor/`.
- `.htaccess` must keep denying `config*.php`. `data/.htaccess` must keep denying `data/`.

## Leftovers

An earlier version saved named timers on the server. `api.php` was removed locally and on live. Live may still have unused `config.php` and `data/`; both return 403. The current app does not read them.

Local `config.php` is gitignored. It is not used by the timer. Do not copy its contents into docs or commits.

## Local check

```bash
php -S 127.0.0.1:8777
```

Then open Settings, load an example, save a uniquely named copy, confirm it appears at the top of Timers, and delete that test copy. Do not change a real user’s live browser storage while testing the public site.
