<?php
/**
 * Shërben fotot e ruajtura në MySQL (kur STORAGE_DRIVER = 'db').
 * Përdorim:  image.php?f=<emri>.jpg
 * Nuk hap sesion, kështu që përgjigjja mund të ruhet në cache nga shfletuesi.
 */

require_once __DIR__ . '/includes/functions.php';

$name = $_GET['f'] ?? '';
if (!is_string($name) || !preg_match(IMAGE_NAME_REGEX, $name)) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare('SELECT mime, data FROM images WHERE name = :n');
$stmt->execute([':n' => $name]);
$img = $stmt->fetch();

if (!$img || !isset(IMAGE_TYPES[$img['mime']])) {
    http_response_code(404);
    exit;
}

$etag = '"' . $name . '"';                      // emri është i rastësishëm dhe nuk ripërdoret
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

header('Content-Type: ' . $img['mime']);
header('Content-Length: ' . strlen($img['data']));
echo $img['data'];
