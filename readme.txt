=== SentriLog - Limit Login Attempts, 2FA & Magic Login ===
Contributors:      rayetun
Donate link:       https://wise.com/pay/me/mdrayhanu2
Tags:              limit login attempts, login security, brute force, two factor authentication, cloudflare turnstile
Requires at least: 6.0
Tested up to:      7.2
Requires PHP:      8.0
Stable tag:        1.3.2
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Limit login attempts, add 2FA, Cloudflare Turnstile or reCAPTCHA, hide your login URL, and log every login. One light, privacy-first plugin.

== Description ==

🛡️ **SentriLog** is the free way to **stop brute-force attacks** on your WordPress login and **see exactly what is happening** at your front door. Install, activate, and you're protected — smart per-IP lockouts, a full authentication activity log, login hardening, and instant email alerts, all with **zero configuration required**.

Most attacks on WordPress start at `wp-login.php`: bots hammer it with thousands of username and password guesses. SentriLog counts every failed attempt, locks out offenders automatically, records the whole story, and lets you move the login page somewhere bots can't find it.

👉 **[Try SentriLog in your browser](https://playground.wordpress.net/?blueprint-url=https://wordpress.org/plugins/wp-json/plugins/v1/plugin/sentrilog/blueprint.json)**: a live demo site with sample lockouts and log entries, no install needed. Or see it in action on **[sentrilog.rayetun.com](https://sentrilog.rayetun.com/)**, with guides to login security.

**Everything runs on your own site by default.** SentriLog makes **no external HTTP requests** out of the box — every lockout, log entry, and setting stays in your own WordPress database. No account, no tracking. The one optional exception is the CAPTCHA integration (Google reCAPTCHA or Cloudflare Turnstile), which stays off until you add your own keys (fully disclosed under External Services below).

= How SentriLog is built =

* ⚡ **Zero-config**: protection and logging start the moment you activate — sensible defaults, nothing to set up
* 🔒 **Privacy-first**: no data collection and no phone-home; no external calls at all unless you switch on the optional CAPTCHA (reCAPTCHA or Turnstile)
* 🪶 **Lightweight**: bot detection runs only on login/authentication events, so normal visitors are never slowed down
* 🧩 **Works with any login form**: hooks WordPress core auth (`authenticate`, `wp_login_failed`, `wp_login`), so WooCommerce, membership, and custom login forms are all covered
* 🌐 **Multisite compatible**: activate per-site or network-wide, each site with its own settings and log

= ⚡ Smart Brute-Force Protection =

Lock out attackers automatically, without locking out your real users.

* 🔢 **Limit login attempts** — lock an IP after a configurable number of failed tries within a rolling time window
* 📈 **Progressive lockout escalation** — repeat offenders are locked out for longer, automatically
* 👥 **Per-IP tracking** — failed attempts from one IP are counted across every username it tries, so a bot that rotates usernames is still locked out, and only the offending IP is blocked, never your users
* 🧮 **Remaining-attempts hint** — optionally tell users how many tries remain before a lockout
* 🧷 **XML-RPC protection** — detects and blocks `system.multicall` brute-force patterns
* 🗂️ **Lockout manager** — view every active lockout with a live countdown, and clear one or all in a click

= 📋 Full Activity Log & Audit Trail =

Know who tried to get in, from where, and when.

* 📝 **Every event recorded** — login successes, failures, logouts, lockouts, and password events, each with IP address, username, user-agent, and timestamp
* 🔍 **Filter and search** — narrow the log by event type, username, IP, or date range
* ⬇️ **CSV export** — download the activity log (respecting your current filters) for audits or spreadsheets
* 🧹 **Retention & auto-cleanup** — set how long logs are kept (90 days by default); old records are pruned automatically via WP-Cron

= 🔑 Access Control =

**🚪 Change Login URL**
Move `wp-login.php` to a secret slug of your choice and block the default endpoint, so automated attacks never even find the login form. A built-in emergency recovery link means you can never be permanently locked out.

**🪄 Magic Login**
Generate temporary, single-use, passwordless login links for support staff or clients. The temporary user is created on demand and removed automatically the moment the link expires or is revoked — no lingering accounts.

**⏲️ Idle Session Timeout**
Automatically sign out inactive users after a period you choose, so an unattended browser doesn't become an open door.

= 🔐 Two-Factor Authentication =

Add a second layer to any account — no external service, no account required.

* 📱 **Authenticator app (TOTP)** — works with Google Authenticator, Authy, Microsoft Authenticator, 1Password, and any standard TOTP app
* 🔳 **Local QR code** — the setup QR is drawn in your browser, so the shared secret never leaves your site
* 🔑 **Backup codes** — single-use recovery codes for when you don't have your device
* 🔒 **Encrypted at rest** — the 2FA secret is encrypted in the database, so a stray database dump can't expose it
* 👤 **Opt-in per user** — each user turns it on from their own profile screen

= 🧱 Login Hardening =

* 🙈 **Username enumeration protection** — normalize login error messages, block `?author=N` and author-archive scans (real and unknown authors get the same answer), keep author slugs out of bylines, oEmbed data, the users sitemap and comment classes, and lock down the REST API users endpoint so attackers can't harvest valid usernames
* 🌐 **Configurable IP source** — choose exactly how visitor IPs are detected (direct connection, Cloudflare, reverse proxy, or load balancer) so a spoofed header can't defeat your lockouts
* 🧷 **XML-RPC multicall blocking** — shut down a common amplification vector for password guessing

= 🤖 CAPTCHA (optional) =

Add a CAPTCHA to your login, lost-password, and registration forms to stop bots before they ever reach your credentials. **Off by default** — bring your own free keys to switch it on.

* 🛡️ **Choose your provider** — Google reCAPTCHA or **Cloudflare Turnstile**, a privacy-first challenge that does not track users
* 🧩 **reCAPTCHA v3 (invisible) or v2 (checkbox)** — v3 scores requests silently; v2 shows the classic "I'm not a robot" checkbox
* 🎯 **Adjustable score threshold** for reCAPTCHA v3 — tune how strict the bot filter is
* 🗂️ **Per-form control** — protect the login, lost-password, and/or registration forms independently
* 🔐 **Verified server-side** with your secret key; fails open during a provider outage so you're never locked out

CAPTCHA is the only part of SentriLog that contacts an external service — see the **External Services** section for the full data disclosure.

= 🔔 Alerts & Dashboard =

* ✉️ **Email alerts** — get notified after a configurable number of consecutive failures, and whenever a lockout is triggered
* 📊 **At-a-glance dashboard** — logins, failures, and lockouts over the last 24 hours and 7 days, with a 7-day trend chart (Chart.js, bundled locally — no external requests)
* 🌗 **Light & dark mode** — a clean, modern admin UI with a one-click theme toggle; light by default
* 🧰 **Tabbed settings** — Lockout, Security, Logging, and Notifications, each with sensible defaults

= 🔒 Privacy First =

SentriLog is built to protect your users' privacy as well as your site:

* Makes **no external HTTP requests by default** — the only feature that contacts an outside service is the optional CAPTCHA (Google reCAPTCHA or Cloudflare Turnstile), which stays off until you enable it (see External Services)
* Stores data **only in your own database** to enforce lockouts and provide an audit trail
* Cleans up completely on uninstall — drops its tables, deletes its options, removes any temporary Magic Login users, and clears its scheduled events
* A `rayetun_lsn_anonymise_ip` filter is available if you want to anonymize stored IP addresses

= 👩‍💻 For Developers =

SentriLog is built on WordPress standards and exposes hooks so you can extend it:

* `rayetun_login_sentinel_event_logged( $event_type, $user_id, $username, $ip, $extra_data )` — fires after every logged event
* `rayetun_login_sentinel_lockout_triggered( $ip, $username, $duration, $attempt_count )` — fires when an IP is locked out
* `rayetun_login_sentinel_should_lockout( $should_check, $ip, $username )` — short-circuit the lockout check (e.g. for an allowlist)
* `rayetun_lsn_anonymise_ip` — filter stored IP addresses for anonymization
* `rayetun_login_sentinel_2fa_verified( $user_id )` — fires after a user passes two-factor verification

== Upgrade to SentriLog Pro ==

SentriLog is fully functional on its own — Pro is an optional upgrade for teams and agencies that want more. It adds, among other things:

* Advanced two-factor authentication — passkeys / WebAuthn (Face ID, Touch ID, security keys), email OTP, trusted-device bypass, and per-role enforcement
* IP allowlist & blocklist with CIDR ranges, plus country blocking with separate block and allow lists
* Breached-password protection (Have I Been Pwned) and login anomaly detection (impossible travel + new device)
* File integrity monitoring, threat-intelligence IP reputation, and business-hours admin access
* Slack, Discord & webhook alert routing, self-service lockout recovery, and a weekly security digest
* Agency tools — a multisite network dashboard, settings export/import & sync, and white-labeled client PDF reports

Every plan includes a 14-day free trial. Open **SentriLog → Go Pro** in your dashboard for the full list and pricing.

== Installation ==

1. Upload the `sentrilog` folder to `/wp-content/plugins/`, or install directly through **Plugins → Add New**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **SentriLog → Dashboard** to watch your login activity in real time.

No configuration is required to get started — SentriLog begins limiting login attempts and logging events immediately after activation. Fine-tune attempt limits, hardening, and email alerts any time under **SentriLog → Settings**.

== Frequently Asked Questions ==

= ❓ Will this plugin lock me out of my own site? =

It can, if you enter the wrong credentials too many times. If it happens, you have three easy ways back in: use the **Change Login URL** emergency recovery link, temporarily deactivate the plugin by renaming its folder over FTP/SSH, or remove the lockout in your database with `DELETE FROM wp_rayetun_lsn_lockouts WHERE ip_address = 'YOUR_IP';`.

= 🌐 Does it make any external requests or send my data anywhere? =

By default, no — SentriLog makes **zero external HTTP requests** and stores everything in your own WordPress database. The dashboard chart uses **Chart.js**, bundled locally (MIT licensed) — no CDN. The one exception is the **optional CAPTCHA** integration: it stays off until you add your own Google reCAPTCHA or Cloudflare Turnstile keys, and when enabled it verifies protected form submissions with your chosen provider. See the External Services section below for exactly what is sent.

= 🔌 Does it work with WooCommerce, membership plugins, or custom login forms? =

Yes. SentriLog hooks WordPress core authentication filters (`authenticate`, `wp_login_failed`, `wp_login`), which fire no matter which login form is used — WooCommerce, BuddyPress, membership plugins, and custom forms are all protected.

= 🕵️ Can I hide my login page? =

Yes. The **Change Login URL** feature moves `wp-login.php` to a secret slug you choose and blocks the default endpoint, so bots can't find the form. An emergency recovery link makes sure you can always get back in.

= 🪄 What is Magic Login? =

Magic Login creates a temporary, single-use, passwordless login link you can hand to support staff or a client. The temporary user is removed automatically when the link expires or you revoke it — no leftover accounts.

= 🔐 How do I turn on two-factor authentication? =

Go to **Users → Profile** and scroll to the **Two-Factor Authentication** section. Scan the QR code with any authenticator app, enter the 6-digit code to confirm, and save your profile. You'll be shown a set of backup codes once — store them somewhere safe. From then on, you'll enter a code from your app each time you log in. To turn it off, tick "Disable two-factor authentication" on the same screen and save. (Trusted devices, email codes, and requiring 2FA for whole roles are available in the Pro add-on.)

= 🛡️ Does it protect XML-RPC? =

Yes. SentriLog detects `system.multicall` brute-force patterns and blocks that request, closing a common password-guessing amplification vector.

= 📜 Is it GDPR-friendly? =

SentriLog stores IP addresses in your own database to enforce lockouts and keep an audit trail — IP addresses can be personal data, so you should disclose this in your site's privacy policy. Nothing is ever transmitted to us, logs are auto-deleted after your chosen retention period, and a `rayetun_lsn_anonymise_ip` filter is available if you want to anonymize stored IPs. If you enable the optional CAPTCHA, visitor IPs are also sent to your chosen provider (Google or Cloudflare) for verification — see External Services below.

= 🤖 How do I enable CAPTCHA, and is it required? =

It's completely optional and off by default. To turn it on, go to **SentriLog → Settings → CAPTCHA**, pick a provider — Google reCAPTCHA ([get keys](https://www.google.com/recaptcha/admin)) or Cloudflare Turnstile ([get keys](https://dash.cloudflare.com/?to=/:account/turnstile)) — paste your Site Key and Secret Key, choose which forms to protect, and save. Until you add your keys, CAPTCHA does nothing and no data is sent anywhere. See the External Services section for exactly what is shared.

= 📤 Can I export the activity log? =

Yes. Export the activity log to CSV directly from the **Activity Log** screen, respecting whatever filters you have applied.

= 🌍 Does it work on WordPress Multisite? =

Yes. When network-activated, SentriLog creates its tables for each sub-site, and each site keeps its own independent settings and log.

= ♻️ What happens when I uninstall? =

Everything is cleaned up: all custom tables are dropped, plugin options are deleted, any temporary Magic Login users are removed, and scheduled events are cleared. Nothing is left behind.

= 💬 Get support =

Post in the [WordPress.org support forum](https://wordpress.org/support/plugin/sentrilog/). We aim to respond within 24 hours on business days.

== External Services ==

SentriLog is self-contained and, by default, makes no external requests. Its optional CAPTCHA feature can use **one** of two third-party providers, both **disabled by default** and used only if you choose to turn one on. You pick the provider and supply your own keys.

= Google reCAPTCHA =

If you select Google reCAPTCHA under **SentriLog → Settings → CAPTCHA** and enter your own keys, SentriLog protects the login, lost-password, and/or registration forms you select with Google reCAPTCHA, a bot-detection service provided by Google.

* **When it runs:** only on the forms you choose to protect, and only while reCAPTCHA is enabled with valid keys. Visitors' browsers load the reCAPTCHA script from Google, and when a protected form is submitted the reCAPTCHA token and the visitor's IP address are sent to Google to confirm the request is human.
* **Data sent:** the reCAPTCHA response token and the visitor's IP address. No other personal data is transmitted, and nothing is sent when reCAPTCHA is disabled.
* **Endpoints:** the script is loaded from `https://www.google.com/recaptcha/api.js` and tokens are verified at `https://www.google.com/recaptcha/api/siteverify`.
* **Terms:** use of Google reCAPTCHA is subject to Google's [Terms of Service](https://policies.google.com/terms) and [Privacy Policy](https://policies.google.com/privacy).

= Cloudflare Turnstile =

If you select Cloudflare Turnstile under **SentriLog → Settings → CAPTCHA** and enter your own keys, SentriLog protects the forms you select with Cloudflare Turnstile, a privacy-first bot-detection service provided by Cloudflare that does not track users or serve interactive image challenges.

* **When it runs:** only on the forms you choose to protect, and only while Turnstile is enabled with valid keys. Visitors' browsers load the Turnstile script from Cloudflare, and when a protected form is submitted the Turnstile token and the visitor's IP address are sent to Cloudflare to confirm the request is human.
* **Data sent:** the Turnstile response token and the visitor's IP address. No other personal data is transmitted, and nothing is sent when Turnstile is disabled.
* **Endpoints:** the script is loaded from `https://challenges.cloudflare.com/turnstile/v0/api.js` and tokens are verified at `https://challenges.cloudflare.com/turnstile/v0/siteverify`.
* **Terms:** use of Cloudflare Turnstile is subject to Cloudflare's [Website Terms of Use](https://www.cloudflare.com/website-terms/) and [Privacy Policy](https://www.cloudflare.com/privacypolicy/).

If you never enable CAPTCHA, SentriLog makes no external requests at all.

== Screenshots ==

1. Dashboard — failed logins, lockouts, top attacking IPs and active lockouts at a glance, with a 7-day trend chart.
2. Activity Log — every login, logout, failure and lockout with IP and user agent; filter by event, user, IP or date, block an IP, export to CSV.
3. Lockouts — brute-force IPs locked out automatically, with live countdowns, permanent bans and one-click clearing.
4. CAPTCHA — Cloudflare Turnstile or Google reCAPTCHA (v3 or v2) on the login, lost-password and registration forms.
5. Two-factor authentication — each user sets up an authenticator app from their profile with a QR code.
6. Magic Login — temporary passwordless login links with a role and an expiry, listed with who they are for.
7. Security — hide wp-login.php behind your own login URL and close the three username-enumeration leaks.
8. Notifications — email alerts on lockouts and repeated failures, with a test-email button.

== Changelog ==

= 1.3.2 =
* Security fix: `/?author=1` still revealed the username. WordPress redirected it to `/author/<username>/` before SentriLog's check ran. SentriLog now acts first, and every author request (`?author=`, `?author_name=`, `/author/<name>/`, its feeds and pages) gets the same redirect to the home page, whether or not the user exists. Before, a real username was redirected but an unknown one returned "not found", which let a bot confirm a guess.
* Security fix: author usernames are no longer printed in theme bylines and author links, oEmbed data, the WordPress users sitemap (`wp-sitemap-users-1.xml`), or comment CSS classes. Administrators still see normal author links.
* Note: a user whose display name is their username still shows it wherever the name is displayed. Change the display name under Users → Profile.

= 1.3.1 =
* Security fix: XML-RPC (and other API) logins no longer skip two-factor authentication. Before, a user with 2FA could be signed in over XML-RPC with the account password alone. Apps and services must now use an application password (Users → Profile → Application Passwords), which is how WordPress expects API access with 2FA to work.
* Fix: failed attempts are now counted per IP across all usernames. Before, they were counted per IP and username pair, so a bot that tried a different username each time was never locked out.
* Fix: the Block button on the dashboard and in the Activity Log now really blocks the IP. Before, the block was saved but never applied.
* Fix: with username enumeration protection on (the default), a locked-out or blocked visitor saw "Incorrect username or password." instead of the lockout message. The lockout message is shown again; it reveals nothing about accounts.
* Fix: Magic Login temporary users are deleted when their link expires, also after the link has been used. Before, a used link's temporary user (possibly an administrator) was never deleted. Temporary users left over from earlier versions are removed by the hourly cleanup.
* Fix: a Magic Login session now ends when the link expires, and a used link stays listed under Active Links (marked as used) so you can still revoke it.
* Fix: a lockout or block now also stops a login with the correct password. Before, WordPress's own password check overrode it.
* Fix: the CAPTCHA (Turnstile or reCAPTCHA) is now enforced even when the password is right. Before, a correct password logged in without a valid CAPTCHA. The CAPTCHA message also shows on the lost-password and registration forms.
* Fix: two-factor codes can be used only once, wrong codes count towards the IP lockout, and a locked-out IP cannot keep guessing codes. Two-factor logins are now recorded in the Activity Log.
* Fix: with a custom login URL, visiting /wp-admin/ or /wp-signup.php while logged out no longer redirects to (and reveals) the secret login address.
* Fix: the idle session timeout now logs out idle users on admin pages. Before, every admin page load counted as activity first, so the timeout never fired there. WordPress's own background heartbeat no longer keeps an idle session alive.
* Fix: the Magic Login cleanup now runs hourly as intended (it was scheduled daily).
* Tweak: attempts made while an IP is already locked out no longer extend the lockout or send another lockout email.

= 1.3.0 =
* New: a Protection status card on the dashboard shows which protections are on (lockouts, two-factor, CAPTCHA, custom login URL, email alerts), with a one-click link to set up each one that is off.
* New: a welcome panel on fresh installs explains what the dashboard will show.
* New: an Unlock button on the dashboard's Active Lockouts card.
* Improved: the 7-day chart shows failed attempts as bars and successful logins as a line on its own axis, so logins no longer flatten to zero during an attack. Days with no events now show as zero instead of being skipped.
* Improved: Recent Activity collapses back-to-back repeats into one row ("×4") and shows times as "5 mins ago", with the full date on hover.
* Improved: the Lockouts (24h) card now has a weekly total and sparkline, and Active Lockouts shows how many are permanent.
* Fix: on WordPress 7.2, navigation icons in the top bar and Settings tabs showed only part of their shape. Icon markup now survives the stricter sanitizer.
* Fix: the dashboard's "Active Lockouts" card listed expired lockouts too; it now shows only lockouts still in force.
* Fix: active-lockout counts, top attackers and Magic Login link cleanup compared UTC times with the database server's local time, which could be off by hours on some hosts.
* Fix: the "Permanent" badge no longer overflows the dashboard's Active Lockouts card.
* Tweak: the 2FA code box on the profile screen shows a 000000 placeholder instead of cut-off text.
* Tweak: new plugin name, "SentriLog - Limit Login Attempts, 2FA & Magic Login", and an updated short description. Nothing changes for existing installs.
* Tested with WordPress 7.2.

= 1.2.1 =
* Fix: settings sub-navigation icons rendered oversized (or missing) on the tabbed Settings pages — the icon markup was over-sanitized, which stripped the SVG's size and viewBox. Icons now render correctly.

= 1.2.0 =
* New: Cloudflare Turnstile is now a CAPTCHA option alongside Google reCAPTCHA — a privacy-first challenge that does not track visitors. Pick your provider under Settings → CAPTCHA and bring your own free keys.
* The reCAPTCHA settings tab is now a unified "CAPTCHA" tab; your existing reCAPTCHA keys and settings are preserved.
* The External Services section now documents Cloudflare Turnstile (endpoints, data sent, terms).

= 1.1.0 =
* New: Optional Google reCAPTCHA (v3 invisible or v2 checkbox) on the login, lost-password, and registration forms, with per-form toggles and an adjustable v3 score threshold. Off by default — bring your own free Google keys.
* reCAPTCHA is the plugin's only external service and is fully disclosed in the new "External Services" section; it sends data to Google only when you enable it.
* New: SentriLog Pro is now available — an optional premium upgrade adding advanced 2FA & passkeys, IP/country rules, anomaly detection, alert routing, and agency tools. The free plugin stays fully functional; see SentriLog → Go Pro.

= 1.0.1 =
* New: Two-Factor Authentication — app-based TOTP (Google Authenticator, Authy, and any standard app) with a locally generated QR code and single-use backup codes, enabled per user from the profile screen.
* The 2FA secret is encrypted at rest (libsodium); the QR is rendered in the browser, so nothing is sent to any third party.

= 🎉 1.0.0 =
* Initial release.
* Limit login attempts with configurable max attempts, rolling time window, and lockout duration.
* Progressive lockout escalation for repeat offenders, tracked per IP + username.
* Full authentication activity log (logins, failures, logouts, lockouts, password events) with filtering and CSV export.
* Change Login URL — hide wp-login.php behind a custom slug with an emergency recovery link.
* Magic Login — temporary, single-use, passwordless login links that clean themselves up.
* Username enumeration protection — login error normalization, author-scan blocking, and REST API users lockdown.
* Idle session timeout with a JavaScript heartbeat.
* Configurable client IP source (direct, Cloudflare, reverse proxy, load balancer) to prevent header spoofing.
* XML-RPC system.multicall brute-force protection.
* Email alerts on repeated failures and on lockout.
* Admin dashboard with stats, a 7-day trend chart (Chart.js, bundled locally), the activity log, and the lockout manager.
* Light and dark admin theme with a one-click toggle.
* Tabbed settings: Lockout, Security, Logging, Notifications.
* WP-Cron–powered log retention and expired-lockout cleanup.
* WordPress Multisite compatible.
* Makes no external requests and collects no data — everything stays in your database.
* Full internationalization support via the bundled `.pot` file.

== Upgrade Notice ==

= 1.3.2 =
Security fix: closes the remaining ways WordPress revealed usernames (the ?author redirect, bylines, oEmbed, the users sitemap and comment classes). Recommended for all sites.

= 1.3.1 =
Important security fixes: lockouts, blocks and the CAPTCHA now stop logins even with the correct password, lockouts count attempts per IP across all usernames, two-factor codes cannot be replayed or skipped over XML-RPC, the custom login URL no longer leaks, and used Magic Login temporary users are deleted when their link expires.

= 1.3.0 =
A clearer dashboard (see which protections are on, unlock IPs in one click), plus fixes for partly drawn icons on WordPress 7.2 and lockout counts that could be off on some hosts.

= 1.2.1 =
Fixes oversized/missing icons in the Settings tab navigation.

= 1.2.0 =
Adds Cloudflare Turnstile as a privacy-first alternative to Google reCAPTCHA. Your existing CAPTCHA settings are kept.

= 1.1.0 =
Adds optional Google reCAPTCHA for your login and related forms (off by default; bring your own keys).

= 1.0.1 =
Adds optional two-factor authentication (authenticator app + backup codes). Enable it under Users → Profile.

= 1.0.0 =
Initial release. No upgrade steps needed.

== Credits ==

SentriLog is built and maintained by [Md Rayhan Uddin](https://rayetun.com/).

This plugin bundles the following open-source library, served locally from the plugin — no external requests are made to load it:

* **Chart.js** v4.5.1 — used to render the dashboard trend chart. Copyright (c) Chart.js Contributors, [MIT License](https://github.com/chartjs/Chart.js/blob/master/LICENSE.md). Project: https://www.chartjs.org

Thank you to the WordPress community and to everyone who reports issues and suggests features on the [support forum](https://wordpress.org/support/plugin/sentrilog/).
