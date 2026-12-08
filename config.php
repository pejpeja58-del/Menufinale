<?php
/**
 * KONFIGURIMI - ndrysho vetëm këtu.
 *
 * Me XAMPP lëri DB_USER = 'root' dhe DB_PASS = '' (bosh).
 * Në hosting, vendos të dhënat që të jep ofruesi i hostingut.
 */

// --- Baza e të dhënave --------------------------------------------------
const DB_HOST    = 'localhost';
const DB_NAME    = 'menu_db';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

// --- Të dhënat e restorantit (shfaqen në faqen publike) -----------------
const SITE_NAME    = 'Restorant Bella';
const SITE_TAGLINE = 'Shije autentike, çdo ditë';
const SITE_ADDRESS = 'Rruga Shembull 1, Prishtinë';
const SITE_PHONE   = '+383 44 123 456';
const SITE_HOURS   = 'E hënë - E diel: 08:00 - 23:00';
const CURRENCY     = '€';

// --- Ngarkimi i fotove --------------------------------------------------
const UPLOAD_DIR      = __DIR__ . '/uploads/';
const UPLOAD_MAX_SIZE = 2 * 1024 * 1024;   // 2 MB

// --- Zhvillim ---------------------------------------------------------------
// true  = shfaq gabimet (për zhvillim në localhost)
// false = fshihi gabimet (kur ta vendosësh në internet)
const DEBUG = true;
