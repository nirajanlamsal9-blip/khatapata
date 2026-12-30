# Khatapataapp

Double-entry accounting for businesses in Nepal. **Laravel 13** on the server, **Vue 3** on the screen, joined by **Inertia.js**.

It is the Node.js and React version, rebuilt. The screens, books, reports and rules are the same.

## Run it

You need PHP 8.3 or newer (with `pdo_sqlite`, `mbstring`, `openssl`, `curl` and `fileinfo`), [Composer](https://getcomposer.org) and [Node.js](https://nodejs.org) 22.12 or newer. In a terminal, inside this folder:

```
composer setup
php artisan serve
```

Open http://localhost:8000 and create your business account. Tick "Fill with sample data" to explore first.

**The 6-digit code:** until email is set up, nothing is sent. Every email, codes included, is written to `storage/logs/mail.log`. Open that file to read your code.

XAMPP or Windows: if `composer setup` says that `pdo_sqlite` is missing, open `php.ini`, remove the `;` in front of `extension=pdo_sqlite` (and `sqlite3`, `mbstring`, `openssl`, `curl`, `fileinfo`), then run it again.

| Command | What it does |
|---|---|
| `npm run dev` | Live-reloading screens, beside `php artisan serve` |
| `npm run build` | Rebuild the screens after changing them |
| `composer test` | Tests |
| `php artisan khata:demo` | A login with sample books |
| `php artisan khata:backup` | Safe copy of the database, newest 30 kept |
| `php artisan khata:make-admin you@example.com` | Makes that account a super admin |
| `php artisan khata:reset-password you@example.com` | One-time link that sets a new password |
| `php artisan khata:test-email you@example.com` | Checks the email settings |
| `php artisan khata:import-old path/to/data` | Brings in the books of the Node.js version |

## Update from an earlier zip

1. Stop the app and make a copy of the old `khatapataapp` folder.
2. In a terminal, go to the folder that **contains** `khatapataapp` and run `unzip -o path/to/khatapataapp-laravel-vue.zip`. Your books, files and `.env` are not in the zip, so they stay. Do not drag the new folder over the old one in Finder: that deletes your books.
3. Inside `khatapataapp`, run `composer install`, `php artisan migrate --force` and `php artisan optimize:clear`, then start it again.

## Imports and exports

Tick "Is Import" on a purchase bill or "Is Export" on an invoice to add the country, the document date and the document number. They show on the paper, in print, and in the purchase and sales registers. The VAT of an import goes to "Import VAT payable to customs", not to the supplier. An export turns its lines to 0 VAT. The country list is in `resources/js/lib/countries.js`.

**Additional cost** on a purchase bill (freight, customs duty, insurance) is shared over the items by value or quantity and becomes part of their stock cost. For each cost, say who charges it: this supplier (added to what you owe them), cash or bank (paid now), customs, or an expense account. Use the expense account when the transporter's own bill is already entered there, so that it is not counted twice. A cost that carries its own VAT belongs in a bill of its own.

## Bring your books from the Node.js version

1. Stop the old app.
2. In this folder, before adding anything: `php artisan khata:import-old "C:\path\to\old\app\data"`. It replaces what is in the new database and only reads the old folder.
3. Passwords cannot be carried over. Each person uses "Forgot your password?", or you print a link with `khata:reset-password`.
4. Compare the trial balance in both, and keep the old folder until you are sure.

## Email

In `.env`, for Gmail: turn on 2-Step Verification, make an App password at https://myaccount.google.com/apppasswords, fill in `MAIL_USERNAME` and `MAIL_PASSWORD`, and set `MAIL_MAILER=smtp`. Then run `php artisan khata:test-email you@gmail.com`.

## Where things are

| Folder | What it holds |
|---|---|
| `routes/web.php` | Every page |
| `routes/actions.php` | Everything that saves, and data that a screen asks for later |
| `app/Http/Controllers` | One controller for each module |
| `app/Services` | The rules: `Ledger`, `Documents`, `Payments`, `Stock`, `Production`, `Payroll`, `Pos`, `Reports` |
| `resources/js/pages` | One Vue file for each page |
| `resources/js/components`, `layouts` | Parts of pages, the menu and the top bar |
| `resources/css/styles.css` | Colours and styles |

**Inertia:** a controller answers `Inertia::render('papers/PaperEdit', [...])` and Vue shows that page with those props. Saving is an Inertia visit; the server sends the person back with a message.

Prices, plans, tax rates and salary bands are in two places, because the screen shows what the server later checks: `resources/data/*.json` with `app/Support` for the server, and `resources/js/shared` for the screen. Change both.

## How the books work

- Every bill, payment and voucher goes through `Ledger`. The database itself refuses an entry whose debits and credits differ, and refuses to change or delete a posted entry.
- Mistakes are cancelled with an opposite entry. Bill numbers are never reused.
- Money is whole paisa and quantities are thousandths, so decimals do not drift.
- Stock is valued at moving average cost.
- Dates are stored in AD and shown in BS or AD.

The database is SQLite, one file: `database/database.sqlite`. These protections are SQLite triggers, so changing `DB_CONNECTION` to MySQL is not enough; the triggers and several queries would have to be rewritten.

## Put it online

**cPanel:** follow [CPANEL.md](CPANEL.md). Any other server:

1. Upload the folder. The website address should point to the `public` folder, not to the project folder: the database and `.env` are in the project folder.
2. Run `composer install --no-dev --optimize-autoloader`. The built screens are in `public/build` (run `npm run build` after changes and upload it again).
3. In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-address`, `SESSION_SECURE_COOKIE=true` and the email lines. Behind a proxy, set `TRUSTED_PROXIES`.
4. The web server must be able to write to `database`, `storage` and `bootstrap/cache`.
5. Run `php artisan migrate --force`, then `php artisan optimize`. Run `optimize` again whenever `.env` changes.
6. For the daily backup, add this cron job: `15 2 * * * cd /path/to/app && php artisan khata:backup`

SQLite 3.26 or newer is enough. Before 3.37 the tables are made without `STRICT`, so a database made on a newer computer may not open on an older server: let the server make its own with `migrate`.

Keep copies of the database backups, `storage/app/private/files` and `.env` on another computer. `APP_KEY` in `.env` unlocks two-step logins and saved keys, so do not lose or change it.

## What it does not do

- **IRD approval.** It is not on the IRD list of approved billing software and does not send bills to CBMS. Before you issue tax invoices from it, ask your tax office or accountant what applies to you.
- SMS, fixed-asset registers, online payment collection, an online shop, automatic bank feeds, more than one currency.
- BS month lengths from 2085 are predictions until the official patro is published. Check the salary tax bands after every budget.



## TO CREATE ADMIN USERIN LOCAL AND CPANEL
- first create a normal user  "user@gmail.com" from app itself
- assgin that user to make admin
-php artisan khata:make-admin "user@gmail.com"
