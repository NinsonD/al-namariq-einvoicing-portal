# Al Namariq e-invoicing collector

The application is designed for `einvoice.namariqgroup.ae`. It uses PHP 8.1 or newer, MySQL or MariaDB with InnoDB, and local Bootstrap 5.3.8 styles in English and Arabic. The supplied Al Namariq logo and interface assets are included. Installation uses cPanel File Manager and phpMyAdmin. Composer, npm, cron, and a web installer are unnecessary.

## Install on cPanel

1. **Create the subdomain.** In **Domains → Create a New Domain**, enter `einvoice.namariqgroup.ae` and give it a dedicated document root. Clear **Share document root** if it is offered. If DNS is managed elsewhere, add the subdomain record with that DNS provider. Wait for a valid TLS certificate through AutoSSL or your host. Keep the application configuration’s `https_only` setting enabled on cPanel.
2. **Place the files.** Extract the ZIP somewhere private first. The folder layout below works on hosts that restrict subdomains to `public_html`. Use the actual account home path shown in File Manager.

   | Package item | Example cPanel location |
   | --- | --- |
   | Contents of `public/`, including `.htaccess` | `/home/CPANELUSER/public_html/einvoice/` |
   | Contents of `private/`, including `.htaccess` | `/home/CPANELUSER/einvoice-private/` |

   Set the domain document root to `/home/CPANELUSER/public_html/einvoice`. In the document root, edit `location.php` so it returns the exact absolute private path.

   ```php
   return '/home/CPANELUSER/einvoice-private';
   ```

   If the host supports a document root outside `public_html`, you can keep the extracted `public/` and `private/` side by side and point the domain to `public/`. In that layout `location.php` already resolves the private path. Keep the private directory, database schema, credentials, and uploaded documents outside every domain’s document root. In File Manager, turn on **Show Hidden Files** so the packaged `.htaccess` files are copied. If the host restricts `Options` in `.htaccess`, disable directory indexing through cPanel’s **Indexes** interface and remove the `Options -Indexes` line.
3. **Set the PHP version and limits.** Select an available supported PHP 8.x release for this subdomain in **MultiPHP Manager**, preferably 8.3 or later. Confirm the `pdo_mysql`, `mbstring`, `fileinfo`, and `zip` extensions are enabled. In **MultiPHP INI Editor**, set `file_uploads=On`, `upload_max_filesize=8M`, `post_max_size=28M`, `max_file_uploads=6` or more, and `display_errors=Off`. If a host-level request body limit is present, it must allow 28 MB so the three supported files can be sent together.
4. **Create the database.** Use **Database Wizard** to create a database and database user for the new subdomain. In **phpMyAdmin**, select the database and import `private/schema.sql` once. The application database user needs SELECT, INSERT, UPDATE, and DELETE on these tables. Copy `config.example.php` to `config.php` inside the private directory and fill in the database host, port, full cPanel-prefixed database and user names, and password. Leave `origin` set to `https://einvoice.namariqgroup.ae`. Leave `upload_dir` at its default or use another writable directory outside every web root. The PHP account must be able to read the private code and write to the storage directory. On an account-owned PHP handler, use 0700 for the upload directory and 0600 for the configuration file.
5. **Create an Accounts administrator.** From a machine with PHP CLI, run the following inside the extracted package. Replace the example email with the Accounts administrator’s email.

   ```sh
   php tools/admin.php accounts@example.com > admin-account.sql
   ```

   The script prints a unique random password to the terminal and writes only the password hash to the SQL file. Save the password in your password manager. Import the SQL file into the application database with phpMyAdmin, then remove the temporary SQL file. The same command with the same email generates a replacement password and invalidates that user’s active Accounts sessions after import. The CLI tool stays outside the document root.
6. **Test the subdomain before collecting real records.** Open `https://einvoice.namariqgroup.ae` and `/admin/`. Submit fictional customer and supplier records in a staging database. Verify the receipt, search and filters, document downloads, review status, and Excel export. Verify that visiting an admin download URL while signed out returns to sign-in. Switch the production configuration to a fresh database and upload directory before collecting real records. Back up the production database and private uploads together.

Official cPanel references [Domain creation](https://docs.cpanel.net/cpanel/domains/domains/create-a-new-domain/) · [MultiPHP Manager](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/) · [Database Wizard](https://docs.cpanel.net/cpanel/databases/mysql-database-wizard/)

## Run locally

1. Create a fresh MySQL or MariaDB database and import `private/schema.sql`. Create an Accounts administrator with the command above, using an address such as `accounts@example.test`.
2. Copy `private/config.example.php` to `private/config.php` and use your local database credentials. Set `https_only` to `false` and `origin` to `http://127.0.0.1:8078` for the loopback development server.
3. Run this command from the package directory.

   ```sh
   php -d upload_max_filesize=8M -d post_max_size=28M -S 127.0.0.1:8078 -t public
   ```

   Open `http://127.0.0.1:8078/` for the forms or `http://127.0.0.1:8078/admin/` for Accounts. Use only fictional records and documents with this local setup.

## Form rules and Accounts workflow

- The Customer form offers two companies. AL NAMARIQ BLDG. MAT. TR. CO. LTD. covers Sharjah, Ajman, Al Ain, Jurf and Abu Dhabi. AL NAMARIQ BUILDING MATERIAL TRADING L.L.C. covers Al Quoz and Rashidiya. The Supplier form uses the Sharjah main branch of AL NAMARIQ BLDG. MAT. TR. CO. LTD. The portal displays the registered addresses, identifiers, and dates from the source PDFs.
- The registration document follows the selected ID type. A VAT-registered partner supplies the 15-digit TRN and VAT certificate. A partner with an issued TIN supplies it and may provide the applicable Peppol identifier and FTA document. Beneficiary TRN and expected go-live date are optional. The mandatory date field offers both dates from the PDFs plus an option for partners for whom a date is not yet applicable or determined.
- The reference appears after the database and document writes succeed. Accounts staff set the review status manually. Review time and the last reviewer are recorded. Dates and submission filters use UAE time. The Excel export uses the active filters and saves identifiers as text to preserve leading zeros and long numbers.
- Keep the database and private document directory together when backing up or restoring. Documents are served as attachments through the authenticated Accounts endpoint. Failed submissions and login attempts are rate-limited using the database. The login and the public forms use separate session cookies. A logged-out visitor cannot open records, export, or download documents.

## Project layout

| Directory | Contents |
| --- | --- |
| `public/` | Public pages, Accounts entry point, Bootstrap assets, logo |
| `private/` | Form logic, translations, review screens, storage configuration, SQL schema |
| `tools/` | CLI administrator account generator |
