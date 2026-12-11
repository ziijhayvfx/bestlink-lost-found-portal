# Hosting Guide — InfinityFree

I-deploy ang Bestlink Lost & Found Portal sa InfinityFree (libre).

## Ano ang kailangan

- InfinityFree account (libre sa infinityfree.com)
- FileZilla (FTP client, libre) — o kaya ang File Manager sa control panel
- Ang `Bestlink_LostFound_Portal.zip` (i-extract mo muna sa PC)

## Step 1 — Gumawa ng hosting account

1. Mag-sign up sa infinityfree.com at mag-login.
2. Sa dashboard, i-click **Create Account**.
3. Pumili ng **Free Subdomain**, hal. `bestlink-lostfound.infinityfreeapp.com`.
4. Hintayin ma-activate (mga ilang minuto).

## Step 2 — Gumawa ng MySQL database

1. Sa control panel, pumunta sa **MySQL Databases**.
2. Mag-create ng database. Isulat ang mga detalye:
   - **MySQL Hostname** — hal. `sql123.infinityfree.com` (HINDI ito `localhost`)
   - **Database Name** — hal. `if0_12345678_lostfound`
   - **Username** — hal. `if0_12345678`
   - **Password** — ang hosting account password mo

## Step 3 — I-upload ang files

1. Buksan ang FTP details sa control panel (FTP Hostname, Username, Password).
2. Sa FileZilla, kumonekta gamit ang FTP details.
3. Pumasok sa **`htdocs/`** folder — dito dapat ilagay ang website.
4. I-upload ang **lahat ng laman** ng `lost_found/` folder (hindi ang folder mismo)
   papunta sa `htdocs/`. Dapat ang `index.php` ay nasa `htdocs/index.php`.

## Step 4 — I-import ang database

> **Bakit nag-error ang `CREATE DATABASE`?** Sa InfinityFree, hindi pwedeng
> gumawa ng database gamit ang SQL/phpMyAdmin — sa **control panel lang**
> (MySQL Databases). Kaya ang database mo ay may prefix, hal.
> `if0_43131807_lostfound`, hindi `bestlink_lost_found`.

1. Sa control panel, pumunta sa **MySQL Databases** at gumawa ng database
   kung hindi mo pa nagagawa. Isulat ang database name.
2. Sa control panel, buksan ang **phpMyAdmin**.
3. Sa kaliwang panel, **i-click ang database name mo** para ma-select ito.
4. **Import** tab → i-import ang **`database_hosting.sql`**
   (ito ang version na walang `CREATE DATABASE` — ginawa para sa hosting).
5. Sunod-sunod na i-import ang **`database_update_v2_hosting.sql`**,
   **`database_update_v3_hosting.sql`**, **`database_update_v4_hosting.sql`**,
   tapos ang `database_update_v5.sql` hanggang `database_update_v11.sql`
   (walang `USE` line ang v5–v11, kaya diretso lang).
6. Kung may error sa isang file, i-send ang exact error message.

## Step 5 — I-update ang config.php

1. Sa FileZilla (o File Manager), buksan ang `htdocs/config.php`.
2. Palitan ang 4 linya sa taas gamit ang detalye mula sa Step 2:

```php
define('DB_HOST', 'sql123.infinityfree.com');
define('DB_NAME', 'if0_12345678_lostfound');
define('DB_USER', 'if0_12345678');
define('DB_PASS', 'iyong-hosting-password');
```

3. I-save at i-upload ulit kung sa PC mo in-edit.

## Step 6 — Subukan

1. Buksan ang `https://bestlink-lostfound.infinityfreeapp.com`
   (o anumang subdomain na pinili mo).
2. Mag-login gamit ang default admin account mula sa seed data,
   tapos **palitan agad ang password** sa Profile page.
3. Subukan: mag-register ng test student → i-approve → mag-report ng
   item → mag-claim → i-verify at i-release ang claim.

## Pagkatapos mag-deploy (checklist)

- [ ] Palitan ang default admin/OSAS passwords
- [ ] OSAS Panel → Settings → **Email Provider**: piliin ang **Resend API**
      (recommended sa InfinityFree free — walang PHP mail() support, at
      posibleng blocked din ang Gmail SMTP, kaya API ang siguradong paraan)
- [ ] Gumawa ng libreng account:
      - **Resend** (recommended): mag-sign up sa resend.com → API Keys →
        Create API Key → i-copy ang key (nagsisimula sa `re_`) →
        i-paste sa "Resend API Key"
      - **Brevo** (alternative): mag-sign up sa brevo.com → SMTP & API →
        API Keys → i-copy ang key (nagsisimula sa `xkeysib-`) →
        i-paste sa "Brevo API Key"
- [ ] I-click ang **Send Test Email** — dapat may message kung aling
      provider ang gumana (hal. "via Resend")
- [ ] Tandaan: sa Resend free plan, kailangang i-verify ang domain o
      gamitin ang test sender address nila sa unang subok
- [ ] I-test ang Forgot Password email flow
- [ ] I-test ang photo upload (Report Found)
- [ ] I-test ang QR ticket: My Claims → ticket QR dapat naglo-load
      (local na ang QR, hindi na kailangan ng internet para dito)
- [ ] Para sa defense demo: i-import ang `demo_seed.sql` via phpMyAdmin

## Kung may problema

| Problema | Solusyon |
|---|---|
| "Database connection failed" | Mali ang DB_HOST/NAME/USER/PASS sa config.php. Tandaan: ang host ay `sqlXXX.infinityfree.com`, hindi `localhost`. |
| Blank page / 500 error | Tignan ang PHP version sa control panel (gamitin ang PHP 8.1+). |
| Hindi nagse-send ng email | I-click ang Test Email sa Settings. Kung ayaw pa rin, i-check ang Gmail App Password. |
| Hindi nag-a-upload ang photo | Siguraduhing may `uploads/` folder at writable ito. |
| QR hindi naglo-load | Kailangan ng PHP GD extension (naka-enable by default sa InfinityFree). |

## Tandaan

- Ang `uploads/` folder ay hindi kasama sa ZIP — auto-create ito pag may
  nag-upload ng unang photo.
- Huwag i-upload ang `docs/` folder kung ayaw mong makita ito ng publiko
  (opsyonal lang ito; ligtas namang iwan).
- Para sa totoong OSAS deployment, gumamit ng custom domain at palitan ang
  lahat ng default credentials.
