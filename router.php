<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (strpos($uri, '/autonova') === 0) {
    $new_url = substr($uri, 9);
    if ($new_url === '') $new_url = '/';
    header("Location: " . $new_url, true, 301);
    exit;
}

return false;
