# Creator website

The landing page for **Creator**, the desktop app that gives your AI agents (Claude Code, Codex, OpenCode) and your projects one home. People download the app here and can reach us through the contact form.

Design: the "Field Notes" edition (light palette, Manrope + Fraunces, blue accent `#2456d8`, soft panels, pill buttons). It matches the app's redesign.

## Branches

- `development`: all work lands here through pull requests.
- `deploy`: what is live. Merge `development` into `deploy` only to release.
- `main`: the repository's starting point; not used for releases.

## What's here

| Path | What it is |
|---|---|
| `index.html` | The whole page: hero, features, agents, download, privacy, contact |
| `assets/styles.css`, `assets/main.js` | Styles and the small script (download links, contact form) |
| `assets/icon.svg`, `assets/mark.svg` | The Creator app icon (umbrella on a paper square) and the bare umbrella logo |
| `assets/favicon.svg`, `assets/apple-touch-icon.png` | Browser tab icon (switches to the night version in dark mode) and home-screen icon |
| `api/contact.php` | Server-side contact form endpoint |
| `config.example.php` | Template for the server-only contact settings |
| `.htaccess` | Security headers, crawler rules and blocks for repo-only files (Apache/Hostinger) |
| `robots.txt`, `robots-staging.txt` | Crawler rules for production and for every test host |
| `tests/contact-test.sh` | Checks the contact endpoint with a fake mail sender |

No build step: it is plain HTML, CSS and JavaScript plus one PHP file.

## Download buttons

The buttons link to the latest release in [Creator-releases](https://github.com/anthony-developer-FS/Creator-releases/releases/latest). When the page loads, the script asks GitHub's public API for the latest release and points the buttons straight at `Creator-Setup-x.y.z.exe` and the `.dmg`. If that lookup fails, the buttons still go to the release page.

## Contact form

The form posts to `api/contact.php` on our own server, which validates the message, checks for spam (hidden honeypot field, time trap, 5 messages per IP per hour) and emails it with PHP `mail()`. Replies go to the sender via `Reply-To`.

**No secrets in the repo or the browser.** Settings live in `creator-contact-config.php` on the server, one level above the web root (on Hostinger: `domains/<domain>/creator-contact-config.php`, next to `public_html`). Copy `config.example.php` there and fill it in. You can also point `CREATOR_CONTACT_CONFIG` at another path.

Until that file exists, the form answers "not set up yet".

## Search engines

Only `getcreator.studio` may be indexed. `.htaccess` serves `robots-staging.txt` (block everything) and an `X-Robots-Tag: noindex` header on every other host, so test sites stay out of search results without any change at release time.

## Run locally

```sh
php -S 127.0.0.1:8000        # then open http://127.0.0.1:8000
bash tests/contact-test.sh   # contact endpoint checks
```
