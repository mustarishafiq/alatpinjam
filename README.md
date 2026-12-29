# AlatPinjam

Know who has each tool, where it is, and when it is due back. For workshops, building sites and any team that shares tools.

![A hammer is borrowed for a site, then shows on the map and in the activity feed](docs/images/demo.gif)

<p>
  <a href="https://ko-fi.com/mustarishafiq"><img src="docs/images/ko-fi.png" alt="Support me on Ko-fi" width="160"></a>
</p>

## See it work

<table>
<tr>
<td width="300"><img src="docs/images/borrow.gif" alt="Animation: borrowing a hammer on a phone, then seeing it on the map and in the activity feed" width="280"></td>
<td>

**Borrow a tool in a few taps.** Say where it is going and when it is due back. The map and the activity feed update at once.

- See at a glance what is out, who has it and what is late
- Scan a QR code, NFC tag or barcode, or type the code engraved on the tool
- Hand a tool straight to someone else, with a photo and GPS location if you want
- Book tools ahead on a weekly calendar
- Borrow or book a whole tool kit at once
- Reminders in the app, by e-mail and on WhatsApp
- Service schedules by date or by hours of use
- Stock audits, damage reports and a monthly report
- Import your tool list from Excel
- One tablet in the store works as a kiosk for everyone
- Many companies in one installation, each with its own data
- English and Bahasa Melayu

</td>
</tr>
</table>

### On a phone

| Home | Tools | One tool | People |
| --- | --- | --- | --- |
| ![Home: six tools out, one late, with a button to remind the person](docs/images/home-phone.webp) | ![Tools as picture cards, coloured by status, with the face of whoever has each one](docs/images/tools-phone.webp) | ![A tool's page: who has it, when it is due back and where it is on the map](docs/images/tool-phone.webp) | ![People and the tools they are holding](docs/images/people-phone.webp) |

| Tool kit | Activity | Bahasa Melayu |
| --- | --- | --- |
| ![Tool kit](docs/images/kit-phone.webp) | ![Activity feed](docs/images/activity-phone.webp) | ![Home in Malay](docs/images/malay-phone.webp) |

### On a computer or tablet

| Bookings | Monthly report | Store kiosk |
| --- | --- | --- |
| ![Weekly booking calendar](docs/images/bookings-desktop.webp) | ![Monthly report](docs/images/report-desktop.webp) | ![Tablet kiosk](docs/images/kiosk-desktop.webp) |

The people, places and companies in these pictures are demo data.

## Try it on your computer

You need PHP 8.3 or newer and Composer. It is built with Laravel 13, and there is no `npm` step.

With Laravel Herd: put this folder inside your Herd folder, open a terminal in it, then run:

```
composer setup
php artisan db:seed
```

Open `http://alatpinjam.test`. Without Herd, run `php artisan serve` and open `http://localhost:8000`.
Set `APP_URL` in `.env` to the same address, because QR codes and invitation links use it.

`db:seed` adds the demo data. Every password is `password`.

| E-mail | Role |
| --- | --- |
| farid@example.test | Admin |
| ali@example.test, abu@example.test, siti@example.test | Member |

To start empty, run `php artisan migrate:fresh`, then register at `/register`.

## Languages

The system starts in English. Each person can switch to Bahasa Melayu on the login page or in Account, and the kiosk has its own switch. Reminders, notices and e-mails use the language of the person who receives them. New people start with the language of the admin who added them.

To make Malay the default, set `APP_LOCALE=ms` in `.env`.

English text is in the code, and the Malay text is in `lang/ms.json`. The text in `public/js/app.js` has its own short list at the top of that file.

## Install on a server

1. Run `composer install --no-dev --optimize-autoloader`, and point the domain at the `public` folder.
2. In `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, the database and the e-mail settings (`MAIL_*`).
3. Run `php artisan key:generate`, `php artisan migrate --force` and `php artisan optimize`.
4. Add this cron job for the 8 am reminders: `* * * * * cd /path/alatpinjam && php artisan schedule:run >/dev/null 2>&1`
5. Behind a proxy or Cloudflare, fill in `TRUSTED_PROXIES`.
6. Back up the database and the `storage/app/private` folder. Photos are kept there.

**HTTPS is required** for the camera, NFC and GPS on phones. NFC tags can only be written from Chrome on Android. An iPhone can read tags that are already written.

SQLite is enough for one company. For many companies, use MySQL/MariaDB or PostgreSQL.

The map uses free OpenStreetMap tiles, which are for light traffic only. With many users, set `MAP_TILES` and `MAP_CREDIT` to a paid provider.

## Import from Excel

Tools > Add > Import from Excel. It accepts `.xlsx` and `.csv` files up to 5 MB, 5,000 rows and 2,000 units. Only the **Tool name** column is required. Headings in English or Malay are recognised, such as Item, Qty, Location, Nama alat and Bilangan. You check the list before anything is saved. Codes that already exist are skipped, so you can upload the same file again if every row has a code.

On the server, set PHP's `upload_max_filesize` to at least `5M` (photos need `15M`), and turn on the `zip` and `xmlreader` extensions.

## E-mail and WhatsApp reminders

Reminders go out at 8 am: the day before a tool is due, on the due date, after 1, 3 and 7 days late, then every week. Press **Remind** to send one right away. The status of every message is in Account > Reminders. The cron job above must be running. Message records are deleted after 90 days.

**E-mail:** fill in `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`. No e-mail is sent while `MAIL_MAILER=log`.

**WhatsApp, through Meta's official API:** one number serves every company in the app.

1. At developers.facebook.com, create a Business app and add WhatsApp. Register a number and a payment method.
2. In Business Settings, create a System User, give it access to the app and the WhatsApp account, then generate a token with the `whatsapp_business_messaging` and `whatsapp_business_management` permissions.
3. Fill in `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_ID`, `WHATSAPP_ACCOUNT_ID` (the WABA ID), `WHATSAPP_APP_SECRET` and `WHATSAPP_VERIFY_TOKEN` (any random word you choose). Then run `php artisan optimize`.
4. `php artisan alat:wa-templat` sends 10 templates, 5 in each language, to Meta for approval. Add `--semak` to only see their status. Reminders can go out once their template is APPROVED.
5. Webhook: use the URL `https://domain/webhook/whatsapp`, the same verify token, and subscribe to the `messages` field. Without the webhook, the Delivered and Read statuses and STOP replies are not recorded.

WhatsApp is off for everyone at first, because Meta requires consent. People turn it on in Account, or an admin ticks it after the person agrees. Someone who replies STOP (or BERHENTI) can only be turned back on by themselves. If Meta retires the API version, change `WHATSAPP_VERSION`.

## Service schedules

Open a tool > **Add schedule**. A schedule can follow time (every 6 months), an hour meter (every 100 hours), or whichever comes first. One schedule can be applied to every unit with the same name.

- Tools that follow hours ask for a meter reading when they are returned. It is optional, but the count is only as good as the last reading.
- **Block loans when service is overdue** stops a tool from being borrowed until the service is recorded. Tools already on loan are not affected.
- Admins are reminded when service is close (7 days, or 10% of the hours left), when it is due, then every week.
- Only admins see costs and receipts. All records can be downloaded as CSV.

## Tool kits

Tools > **Tool kits**. Admins group tools that always travel together, such as a wiring kit, and anyone can borrow them all at once. Tools that are not available are shown and left out. On return, tick only what really came back; anything left behind stays with the borrower. Each tool still has its own record, and a tool can be in several kits. A kit's QR code can be printed for its box.

To plan ahead, press **Book kit** and choose the dates. Tools that are taken on those dates are left out, with the reason shown. A kit booking can be cancelled as a whole, or one tool at a time from the calendar. When the last tool that is still out comes back, the person who booked gets one message for the whole kit.

Kits work on the tablet kiosk too: scan the kit's QR code, or choose the kit on the screen.

## Stock audit

Account > **Stock audit**. Choose a place and scan tools one by one; the camera stays open. Several admins can count the same place together, and an unfinished count can be continued later.

When you finish, tools that were not found can be marked **Lost** (they cannot be borrowed), and tools in the wrong place can be moved in the records. Tools on loan, or borrowed during the audit, are not counted as missing. When a lost tool turns up, press **Found it**. Every scan needs an internet connection.

## Monthly report

Reports > **Monthly report**. Press Print, and choose "Save as PDF" to keep a file. A loan counts as late in the month the tool was due. A tool is suggested for replacement when 12 months of service cost half its purchase price, or when it broke 3 times. Fill in **Purchase price** on the tool, or the Unit price column in Excel, to make that comparison possible.

## When a tag is lost

Every tool has a permanent code, such as `HMR-001`. Engrave or paint it on the tool. QR, NFC and factory barcodes are only quick ways to open the same record. When a tag is lost, press **Replace tag**, and the old tag stops working at once.

## Tablet kiosk

Account > Places and kiosks > **Turn on tablet kiosk**, then open its link on the tablet in the store. The link itself is the key, so do not share it. People with a PIN must enter it to borrow. Tools and whole kits can be borrowed and returned there. USB and Bluetooth barcode scanners work without setup.

## Not included yet

- Subscription payments for SaaS customers.
- Live GPS, RFID or Bluetooth tracking. The map shows the last recorded location.

## For developers

The rules for borrowing, returning, handing over and booking are in `app/Support/ToolDesk.php`. Company data is kept apart by `BelongsToTeam` and `SetTenant`. Run the tests with `composer test`; they check Malay text, and `LanguageTest` checks English and that every text has a translation.

## License

[MIT](LICENSE). The files that come with it keep their own licenses: Leaflet (BSD 2-Clause), jsQR (Apache 2.0) and the Plus Jakarta Sans font (SIL Open Font License 1.1).
