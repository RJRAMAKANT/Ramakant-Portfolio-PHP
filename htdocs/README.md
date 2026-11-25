# Dynamic Portfolio (PHP + MySQL) — setup guide

Same design as your portfolio, now with an **admin panel**. Everything you change in the admin
(projects, education, journey/work, text, photo, contact details, map) appears on the website instantly.
Visitor messages are **saved in the dashboard** and **emailed to you**.

Requirements: PHP 7.4 or newer (8.x recommended), MySQL 5.7+ / MariaDB 10.3+, PDO MySQL (standard on every host).

## 1. Create the database
In your hosting panel → *MySQL Databases*: create a database + user, note the **host, database name, user, password**.

## 2. Edit `config.php`
Fill `db_host`, `db_name`, `db_user`, `db_pass`. Replace `secret` with any long random text.
Set the email options (see section 5).

## 3. Upload
Upload **all files and folders** of this project into your domain's web folder (`htdocs` / `public_html`) using
File Manager or FTP. Make sure the `uploads/` and `storage/` folders are writable (permission 755, or 775 if uploads fail).

## 4. Install
Open `https://yourdomain.com/install.php`, create your admin username + password + email, click **Install now**.
This creates the tables and fills them with your current portfolio content.
**Then delete `install.php` from the server.**

Admin panel: `https://yourdomain.com/admin/`

## 5. Contact form emails
Open `config.php` and choose `mail_mode`:
* `'mail'`  — uses the server's mail() function. Works on most paid hosts. `mail_from` must be an address on your own domain.
* `'smtp'`  — recommended. Example for Gmail: `smtp_host smtp.gmail.com`, `smtp_port 587`, `smtp_secure tls`,
  `smtp_user you@gmail.com`, `smtp_pass` = a Google **App password** (Google Account → Security → 2-Step Verification → App passwords).
  Port 465 + `ssl` also works.
* `'log'`   — testing only: writes emails to `storage/mail.log`.

Messages are **always saved** in *Admin → Messages*, even if the email cannot be sent (the list shows “sent / no”).
Many **free** hosts block `mail()` and outgoing SMTP — if the email column says “no”, use Gmail SMTP or check the dashboard; nothing is lost.
Where emails go: *Admin → Site settings → Send contact messages to*.

## 6. What you can manage in the admin
| Page | What it controls |
|---|---|
| Projects | The scrolling “Selected work” row **and** the “View all work” page (title, icon, categories → filter buttons, tags, order, show/hide) |
| Education | Education cards (icon, years, institute, details) |
| Journey / Work | The timeline entries |
| Site settings | Name, headline, intro, typing roles, hero numbers, About text + checklist, **profile photo upload**, email, phone, YouTube, Instagram, GitHub, LinkedIn, location, **map position** |
| Messages | Every contact-form message, unread badge, reply by email, delete |
| Password | Change your admin password |

Tip: project icons are limited to the animated set used by the design (heartbeat, drag cursor, globe, merge, chatbot, dashboard, cloud, game, code, pin).
Project **categories** are free words (e.g. `web data ai java mobile`) and automatically become filter buttons.

## 7. Security built in
Prepared SQL statements, password hashing, CSRF tokens on every admin action, login lockout (5 tries / 15 min),
contact-form spam token + hidden honeypot + rate limit (5 per hour per IP), image-only uploads with PHP execution blocked in `uploads/`,
`inc/`, `storage/` and `config.php` blocked from direct web access (Apache `.htaccess`).
On Nginx hosts, add equivalent `location` deny rules for `/inc`, `/storage` and `/config.php`.

## 8. Backups
Export the database regularly from phpMyAdmin and download the `uploads/` folder.

## Files
```
index.php            the website (same design, now data-driven)
config.php           your database + email settings
install.php          one-time installer (delete after use)
api/contact.php      saves messages + sends email
admin/               admin panel
inc/                 database helpers, mailer, default content
uploads/  storage/   photo uploads / logs
```
