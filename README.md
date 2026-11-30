# Korali Isezerano — ADEPR Paroisse ya Nyarugenge

Choir management website (PHP 8 + MySQL). All screens are in Kinyarwanda.

## 1. Put it online (cPanel hosting)

1. **Create the database**: cPanel → *MySQL® Databases* → create a database (e.g. `isezerano`), create a user with a strong password, and add the user to the database with **ALL PRIVILEGES**. Note the full names cPanel gives them (often `cpanelname_isezerano`).
2. **Upload the files**: cPanel → *File Manager* → open `public_html` → upload `isezerano.zip` → right-click → *Extract*. Move the contents of the `isezerano` folder into `public_html` so that `index.php` sits directly in `public_html`.
3. **PHP version**: cPanel → *Select PHP Version* (or *MultiPHP Manager*) → choose **PHP 8.1 or newer**. Make sure the extensions `pdo_mysql`, `zip`, `mbstring` and `iconv` are enabled.
4. **Run the installer**: open `https://yourdomain/install.php`, fill in the database details, create the super admin account, add the WhatsApp group link and the MoMo number, keep “Injiza abaririmbyi 98” ticked, then click **Shyiraho sisitemu**.
5. **SSL**: cPanel → *SSL/TLS Status* → run AutoSSL. Then remove the `#` in front of the three HTTPS lines at the bottom of `.htaccess`.
6. **ADEPR logo**: upload the official ADEPR logo as `assets/img/adepr-logo.png`. It then appears in the sidebar and on every PDF report.

## 2. First steps after installing

1. Log in as super admin → **Igenamiterere** → download the member accounts file (usernames + temporary passwords). Send each member their own line privately (WhatsApp direct message), then delete the file from the site.
2. Go to **Abaririmbyi**, open each committee member and set their role: Umubitsi (Finance), Umunyamabanga (Secretary), Ushinzwe imyitwarire (Discipline), Dirigeant.
3. Finance: **Imisanzu (Dashboard)** → *Fungura ukwezi* for any month between Gashyantare and now that you want to track, then record past payments with **Kwandika ubwishyu → Benshi icyarimwe**.
4. Each member logs in, is asked to choose a new password, and can set their voice (Soprano/Alto/Tenor/Bass) and phone under *Umwirondoro wanjye*.

## 3. Who can do what

| Role | Can do |
|---|---|
| Umuyobozi mukuru (Super admin) | Everything, including roles and settings |
| Umubitsi (Finance) | Change monthly amounts, record payments, approve payment claims, special contributions, expenses, reports |
| Umunyamabanga (Secretary) | Attendance, members, activities, documents, announcements, reports |
| Ushinzwe imyitwarire (Discipline) | Attendance, discipline watch-list and cases, documents, reports |
| Dirigeant | Songs: lyrics, key, recordings per voice, sheet music; announcements |
| Umuririmbyi (Member) | Own contributions and claims, songs and recordings, announcements, activities, rules |

## 4. Main features

- **Imisanzu**: expected / paid / remaining / overpaid, collection rate, monthly and yearly estimates, paid–partial–pending counts, tiers, month chart, cash in hand. Bulk entry after rehearsals.
- **Payment claims**: a member sends a MoMo screenshot; finance chats, approves (payment recorded, member notified) or rejects with a reason.
- **Imisanzu idasanzwe**: special contributions with target, equal / custom / free shares and a deadline.
- **Ubwitabire**: one-tap start for the routine rehearsals (Kuwa kabiri 17:30, Kuwa kane 17:30, Kuwa gatandatu 15:00 — editable in settings).
- **Raporo**: contributions (any month range, with a column per month), payments log, attendance summary, absentees per session, special contributions, member list. Excel (.xlsx) and PDF.
- **Indirimbo**, **Amatangazo**, **Ibikorwa**, **Amategeko n'inyandiko**, **Imenyesha**, birthdays.

## 5. WhatsApp

WhatsApp does not allow websites to post automatically into a group. The site therefore offers: a link to join the choir group (sidebar), and a **Sangiza kuri WhatsApp** button on every announcement that opens WhatsApp with the message ready to send to the group.

## 6. Backups

cPanel → *Backup* → download a **MySQL database backup** every month, and back up the `uploads/` folder (song recordings, proofs, documents).

## 7. Troubleshooting

- *Large recordings fail to upload*: cPanel → *MultiPHP INI Editor* → set `upload_max_filesize = 40M` and `post_max_size = 45M`.
- *Someone forgot their password*: Abaririmbyi → open the person → **Subiza ijambo ry'ibanga**. A new temporary password is shown once.
- *Reinstall from scratch*: delete `config.php` and `data/install.lock`, empty the database, open `install.php` again.
