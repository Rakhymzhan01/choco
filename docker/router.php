<?php
// Router for PHP's built-in server: hide everything that is not part of the website.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$blocked = '#^/(sql|tests|docker|includes)(/|$)|/\.|^/(Dockerfile|README\.md)$|\.(sh|md|sql)$#i';
if (preg_match($blocked, $path)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}
return false;   // let the built-in server handle the file (or run the .php script)
