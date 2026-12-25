<?php

/** Router for PHP's built-in web server; used by PinnedHttpTest on 127.0.0.1 only. */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

match ($path) {
    '/redirect' => header('Location: http://127.0.0.1:1/secret', true, 302),
    '/large' => print str_repeat('a', 5000),
    '/large-without-length' => (function (): void {
        for ($part = 0; $part < 50; $part++) {
            echo str_repeat('a', 100);
            flush();
        }
    })(),
    '/zipped' => (function (): void {
        header('Content-Encoding: gzip');
        echo gzencode('small page');
    })(),
    '/zip-bomb' => (function (): void {
        header('Content-Encoding: gzip');
        echo gzencode(str_repeat('a', 100000));
    })(),
    '/slow' => sleep(3),
    default => print 'host='.$_SERVER['HTTP_HOST'].' agent='.$_SERVER['HTTP_USER_AGENT'],
};
