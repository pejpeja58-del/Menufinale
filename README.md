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
3. Hap `http://localhost/phpmyadmin`, zgjidh **Import**, zgjidh skedarin `database.sql` dhe kliko **Go**.
   Kjo krijon bazën `menu_db` me tabelat dhe të dhëna shembull.
4. Hap `http://localhost/menufinale/` për të parë menunë.
5. Paneli i adminit: `http://localhost/menufinale/admin/`
   - përdoruesi: `admin`
   - fjalëkalimi: `admin123`

   **Ndryshoje fjalëkalimin menjëherë** te faqja "Fjalëkalimi".

Kërkesat: PHP 7.4 ose më i ri me `pdo_mysql`, `mbstring` dhe `fileinfo` (të gjitha janë të ndezura në XAMPP), dhe MySQL 5.7+ ose MariaDB 10.3+.

## Konfigurimi (`config.php`)

| Çfarë | Ku |
|---|---|
| Përdoruesi dhe fjalëkalimi i MySQL | `DB_USER`, `DB_PASS` (XAMPP: `root` dhe bosh) |
| Emri i bazës | `DB_NAME` (`menu_db`) |
| Emri, adresa, telefoni, orari i restorantit | `SITE_NAME`, `SITE_ADDRESS`, `SITE_PHONE`, `SITE_HOURS` |
| Monedha | `CURRENCY` |
| Madhësia maksimale e fotos | `UPLOAD_MAX_SIZE` |
| Shfaqja e gabimeve | `DEBUG` (vendose `false` kur e publikon) |

## Struktura e projektit

```
menufinale/
├── index.php              faqja publike e menusë
├── config.php             konfigurimi (baza, emri i restorantit)
├── database.sql           tabelat + të dhëna shembull
├── includes/
│   ├── db.php             lidhja me MySQL (PDO)
│   ├── functions.php      sesioni, CSRF, flash, validim, ngarkim fotosh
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
└── uploads/               fotot e ngarkuara nga admini
```

## Baza e të dhënave

```
categories (id, name, sort_order)
      1
      └──< menu_items (id, category_id, name, description, price, image, is_available)

admins (id, username, password_hash)
```

Një kategori ka shumë artikuj. Kategoria me artikuj brenda nuk fshihet (`ON DELETE RESTRICT`), që të mos humbasin artikuj pa dashur.

## Siguria (çfarë është bërë)

- **SQL injection**: të gjitha pyetjet përdorin PDO me *prepared statements*.
- **XSS**: çdo tekst që printohet kalon nga `e()` (`htmlspecialchars`).
- **Fjalëkalimet**: ruhen me `password_hash`, kontrollohen me `password_verify`.
- **CSRF**: çdo formular POST ka token të fshehur që kontrollohet në server.
- **Sesioni**: ID e re e sesionit pas hyrjes; dalja bëhet vetëm me POST.
- **Fotot**: kontrollohet përmbajtja e vërtetë e skedarit (jo vetëm prapashtesa), madhësia, dhe ruhen me emër të rastësishëm.

## Në hosting (internet)

1. Krijo bazën në panelin e hostingut dhe importo `database.sql` në të (fshi para se ta importosh dy rreshtat `CREATE DATABASE` dhe `USE` në fillim të skedarit).
2. Ndrysho `config.php` me të dhënat e bazës që të dha hostingu dhe vendos `DEBUG` në `false`.
3. Ngarko gjithë dosjen. Në Linux dosja `uploads/` duhet të ketë leje shkrimi (`chmod 775 uploads`).
4. Ndrysho fjalëkalimin e adminit.

## Probleme të zakonshme

- **"Nuk u lidh dot me bazën e të dhënave"**: MySQL është i fikur, `database.sql` nuk është importuar, ose të dhënat në `config.php` janë të gabuara.
- **Fotoja nuk ngarkohet**: dosja `uploads/` nuk ka leje shkrimi, ose fotoja është mbi 2 MB. PHP vetë lejon 2 MB si parazgjedhje (`upload_max_filesize` në `php.ini`).
- **Shkronjat ë dhe ç dalin gabim**: importo `database.sql` pa e ndryshuar (përdor `utf8mb4`) dhe ruaji skedarët PHP si UTF-8.

## Ide për ta zgjeruar

- Menu në dy gjuhë (shqip / anglisht)
- Renditje e artikujve me tërheq-dhe-lësho
- Kod QR që çon te menuja për tavolinat
- Porosi online me shportë
