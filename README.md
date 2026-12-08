# Menu e Restorantit (PHP + MySQL)

Aplikacion web për menunë e një restoranti: një faqe publike për klientët dhe një panel admini për ta menaxhuar menunë.

## Çfarë bën

**Faqja publike** (`index.php`)
- Menuja e grupuar sipas kategorive, me çmime dhe përshkrime
- Kërkim dhe filtër sipas kategorisë
- Artikujt që nuk janë në dispozicion shënohen me "Nuk është i disponueshëm tani"
- Duket mirë në telefon dhe printohet pastër

**Paneli i adminit** (`/admin`)
- Hyrje me përdorues dhe fjalëkalim
- Kategoritë: shto, edito, fshij, renditje
- Artikujt: shto, edito, fshij, foto, çmim, ndërrim i disponueshmërisë me një klik
- Ndryshim i fjalëkalimit

## Instalimi (XAMPP / WAMP / MAMP)

1. Merr projektin nga GitHub (**Code → Download ZIP**, ose `git clone https://github.com/pejpeja58-del/Menufinale.git`) dhe vendose te `htdocs` me emrin `menufinale` (në XAMPP: `C:\xampp\htdocs\menufinale`). Nëse e shkarkon si ZIP, riemërtoje dosjen e çpaketuar në `menufinale`.
2. Hap XAMPP Control Panel dhe ndiz **Apache** dhe **MySQL**.
3. Hap `http://localhost/menufinale/install.php`. Faqja krijon vetë bazën `menu_db` (nëse mungon), tabelat dhe të dhënat shembull.
   Zgjidh emrin dhe fjalëkalimin e adminit (min. 8 karaktere) dhe kliko **Instalo**.
4. Hap `http://localhost/menufinale/` për të parë menunë.
5. Paneli i adminit: `http://localhost/menufinale/admin/` (me përdoruesin që krijove te instalimi).

Pasi të ketë një admin, `install.php` bllokohet vetë.

Kërkesat: PHP 7.4 ose më i ri me `pdo_mysql` dhe `mbstring` (të ndezura në XAMPP), dhe MySQL 5.7+ ose MariaDB 10.3+.

## Konfigurimi (`config.php`)

Çdo vlerë mund të ndryshohet direkt në `config.php`, ose me *environment variable* në hosting (kjo ka përparësi).

| Çfarë | Variabla / konstante |
|---|---|
| Server, port, emri i bazës | `DB_HOST`, `DB_PORT`, `DB_NAME` (`menu_db`) |
| Përdoruesi dhe fjalëkalimi i MySQL | `DB_USERNAME`, `DB_PASSWORD` (XAMPP: `root` dhe bosh) |
| Lidhje e koduar (TLS) me MySQL | `DB_SSL` (`1` / `0`) |
| Emri, adresa, telefoni, orari i restorantit | `SITE_NAME`, `SITE_TAGLINE`, `SITE_ADDRESS`, `SITE_PHONE`, `SITE_HOURS` |
| Monedha | `CURRENCY` |
| Ku ruhen fotot dhe sesionet | `STORAGE_DRIVER`: `local` (dosja `uploads/` + skedarë) ose `db` (MySQL) |
| Shfaqja e gabimeve | `DEBUG` (`1` / `0`) |
| Kod që mbron `/install.php` para krijimit të adminit | `INSTALL_TOKEN` (opsionale) |

Kur ekziston `DB_HOST` (siç e vendos Wasmer), `DB_SSL` ndizet, `STORAGE_DRIVER` bëhet `db` dhe `DEBUG` fiket vetë.

## Struktura e projektit

```
menufinale/
├── index.php              faqja publike e menusë
├── config.php             konfigurimi (baza, emri i restorantit)
├── install.php            instalimi i parë (tabelat + admini)
├── image.php              shërben fotot e ruajtura në MySQL
├── database/
│   ├── schema.sql         tabelat
│   └── sample.sql         të dhëna shembull
├── app.yaml, wasmer.toml  konfigurimi për Wasmer
├── includes/
│   ├── db.php             lidhja me MySQL (PDO)
│   ├── functions.php      sesioni (skedar ose MySQL), CSRF, flash, validim, fotot
│   └── auth.php           hyrja / dalja e adminit
├── admin/
│   ├── login.php, logout.php
│   ├── index.php          paneli me statistika
│   ├── categories.php     lista + fshirja e kategorive
│   ├── category_form.php  shto / edito kategori
│   ├── items.php          lista + fshirja + disponueshmëria e artikujve
│   ├── item_form.php      shto / edito artikull (me foto)
│   ├── password.php       ndrysho fjalëkalimin
│   └── partials/          koka dhe fundi i përbashkët i faqeve
├── assets/
│   ├── css/style.css      stili i faqes publike
│   ├── css/admin.css      stili i adminit
│   └── js/admin.js        konfirmim fshirjeje, parapamje e fotos
└── uploads/               fotot e ngarkuara (vetëm kur STORAGE_DRIVER=local)
```

## Baza e të dhënave

```
categories (id, name, sort_order)
      1
      └──< menu_items (id, category_id, name, description, price, image, is_available)

admins (id, username, password_hash)
images (name, mime, data)         -- vetëm kur fotot ruhen në MySQL
sessions (id, data, updated_at)   -- vetëm kur sesionet ruhen në MySQL
```

Një kategori ka shumë artikuj. Kategoria me artikuj brenda nuk fshihet (`ON DELETE RESTRICT`), që të mos humbasin artikuj pa dashur.

## Siguria (çfarë është bërë)

- **SQL injection**: të gjitha pyetjet përdorin PDO me *prepared statements*.
- **XSS**: çdo tekst që printohet kalon nga `e()` (`htmlspecialchars`).
- **Fjalëkalimet**: ruhen me `password_hash`, kontrollohen me `password_verify`.
- **CSRF**: çdo formular POST ka token të fshehur që kontrollohet në server.
- **Sesioni**: ID e re e sesionit pas hyrjes; dalja bëhet vetëm me POST.
- **Fotot**: kontrollohet përmbajtja e vërtetë e skedarit (nënshkrimi i bajteve, jo vetëm prapashtesa), madhësia, dhe ruhen me emër të rastësishëm.
- **Instalimi**: `install.php` punon vetëm derisa nuk ka asnjë admin; opsionalisht mbrohet me `INSTALL_TOKEN`.

## Në Wasmer (Wasmer Edge)

Projekti është përgatitur për [Wasmer Edge](https://wasmer.io): `app.yaml` kërkon bazë MySQL të menaxhuar, fotot dhe sesionet ruhen në MySQL (disku i Wasmer është i përkohshëm), dhe lidhja me bazën është e koduar (TLS).

1. Hyr në wasmer.io, zgjidh **New app → Import from GitHub** dhe zgjidh repon `Menufinale` (ose nga terminali, në dosjen e projektit: `wasmer deploy`).
2. Nëse të pyet, ndize **Database → MySQL**. Wasmer vendos vetë `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`.
3. Kur të përfundojë deploy-i, hap `https://aplikacioni-yt.wasmer.app/install.php`, krijo adminin dhe kliko **Instalo**. Bëje menjëherë (ose vendos `INSTALL_TOKEN` te `app.yaml` para deploy-it), që të mos e bëjë dikush tjetër.
4. Ndrysho tekstet e restorantit te `app.yaml` (`env:`) dhe bëj deploy sërish.

Shënime:
- Bazat MySQL te Wasmer janë aktualisht vetëm në rajonin `fr-roub1`, prandaj `app.yaml` e fiksoi këtë rajon.
- Fotot ruhen në MySQL, prandaj mbaji të vogla (maksimumi 2 MB secila).
- Nëse deploy-i ankohet për `wasmer.toml` ose `app.yaml`, fshi atë skedar dhe provo sërish; Wasmer e njeh vetë projektin PHP.

## Në hosting klasik (cPanel etj.)

1. Krijo bazën në panelin e hostingut dhe vendos te `config.php` (ose te variablat) server, bazë, përdorues dhe fjalëkalim. Vendos `DEBUG` në `false`.
2. Ngarko gjithë dosjen. Në Linux dosja `uploads/` duhet të ketë leje shkrimi (`chmod 775 uploads`).
3. Hap `/install.php` dhe krijo adminin.

## Probleme të zakonshme

- **"Nuk u lidh dot me bazën e të dhënave"**: MySQL është i fikur, ose të dhënat e bazës (`config.php` / variablat `DB_*`) janë të gabuara. Nëse tabelat mungojnë, hap `install.php`.
- **Fotoja nuk ngarkohet**: dosja `uploads/` nuk ka leje shkrimi, ose fotoja është mbi 2 MB. PHP vetë lejon 2 MB si parazgjedhje (`upload_max_filesize` në `php.ini`).
- **Shkronjat ë dhe ç dalin gabim**: përdor `install.php` (baza krijohet me `utf8mb4`) dhe ruaji skedarët PHP si UTF-8.

## Ide për ta zgjeruar

- Menu në dy gjuhë (shqip / anglisht)
- Renditje e artikujve me tërheq-dhe-lësho
- Kod QR që çon te menuja për tavolinat
- Porosi online me shportë
