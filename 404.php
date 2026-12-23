<?php

// Apache shows this page for every unknown URL (ErrorDocument in .htaccess)
http_response_code(404);

$title = 'Page not found – Gender Names';

include_once(__DIR__ . '/resources/header.html');
include_once(__DIR__ . '/resources/404.html');
include_once(__DIR__ . '/resources/footer.html');
