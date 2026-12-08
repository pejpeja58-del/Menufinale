<?php
/**
 * Lidhja me MySQL përmes PDO.
 * Përdorim:  $pdo = db();
 *
 * Të gjitha pyetjet me të dhëna nga përdoruesi përdorin "prepared statements"
 * (:parametra), kështu që aplikacioni është i mbrojtur nga SQL injection.
 */

require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            $msg = 'Nuk u lidh dot me bazën e të dhënave.';
            if (DEBUG) {
                $msg .= "\n\n" . $e->getMessage()
                      . "\n\nKontrollo: 1) MySQL është ndezur,  2) config.php ka të dhënat e sakta,"
                      . "  3) e ke importuar database.sql në phpMyAdmin.";
            }
            header('Content-Type: text/plain; charset=utf-8');
            exit($msg);
        }
    }

    return $pdo;
}
