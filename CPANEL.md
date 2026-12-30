# Put Khatapataapp on cPanel

You need PHP 8.3 or newer. No MySQL database, Node.js, Terminal or cron job is needed.

## Install

1. **Upload.** cPanel, File Manager, open the folder of your domain (`public_html` for the main domain). Upload `khatapataapp-cpanel.zip` and choose Extract into that same folder. If an older website is there, move it away first.
2. **PHP version.** cPanel, MultiPHP Manager: choose 8.3 or newer for the domain. Do this **after** extracting, because cPanel writes the choice into `.htaccess`.
3. **Open `https://your-domain`** straight away. The first visit makes the settings, the secret key and the database, and then shows the site. If something is missing on the server, the page says what to turn on.
4. **Sign up** with the email in `SUPER_ADMIN` (see below) and type the emailed code. That account runs the whole site.
5. Delete the zip from the server.

The site takes its address from that first visit, so use the real domain, not a temporary address.

## What sets itself

| Setting | How |
|---|---|
| Address, secret key, database | On the first visit |
| Email | Sent by the server's own mail program from `no-reply@your-domain`, without a password |
| HTTPS | `http://` visits go to `https://` |
| Upload size | 8 MB, from `public/.user.ini` |
| Daily backup | After the first visit of the day, in `storage/app/private/backups`. The newest 30 stay |

## Settings you may change

In File Manager turn on Settings, "Show Hidden Files", and edit `.env`. A change works at once.

- `SUPER_ADMIN`: the email that becomes super admin.
- `SUPPORT_EMAIL`: shown on the landing page.
- `SIGNUPS=closed` stops strangers signing up. `DEMO=off` removes the demo.
- `APP_URL`: if the site was first opened by a wrong address.

Never change `APP_KEY`.

## Email

If the code does not come, look in Spam first. Then cPanel, **Email Deliverability**: SPF and DKIM of the domain should be Valid; press Repair if not. If DNS is somewhere else, such as Cloudflare, copy the records there.

Codes that could not be sent are written to `storage/logs/mail.log`, so you can always get in.

To send from a real mailbox, make it in cPanel, Email Accounts, then in `.env` set `MAIL_MAILER=smtp`, remove the `#` before the five `MAIL_` lines and fill in the password.

## Keep copies

Sometimes download `storage/app/private/backups`, `storage/app/private/files` and `.env` to another computer. Without `.env`, two-step logins and saved keys cannot be opened.

## Update later

1. Download a backup and `.env`.
2. On your computer run `sh cpanel-zip.sh`, upload the new zip and extract it over the old files. Your `.env`, books and uploads are not in the zip, so they stay.
3. Choose the PHP version again (step 2 of Install).
4. If the update changes the database, run this once, in Terminal or as a cron job that you delete afterwards. Replace `USER`:

```
cd /home/USER/public_html && /usr/local/bin/ea-php83 artisan migrate --force
```

## If something is wrong

| You see | Do this |
|---|---|
| "Almost ready" | Do what the page says, then reload |
| "The setup stopped" | Read `storage/logs/setup.log` |
| "Something went wrong on our side" | Read the newest `storage/logs/laravel-….log` |
| Error 500 and no log, or a page of code | Choose PHP 8.3 again in MultiPHP Manager |
| The browser warns about the certificate | cPanel, SSL/TLS Status, Run AutoSSL, wait some minutes |
