<?php
require_once __DIR__ . '/../includes/auth.php';

// Dalja bëhet vetëm me POST + token CSRF (butoni "Dil" në krye të faqes)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout();
}

redirect('login.php');
