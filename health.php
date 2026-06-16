<?php
/* Railway healthcheck — always returns 200 and NEVER touches the database, so the
   service comes up green even before DB env/import is configured. Diagnose real
   pages separately once the service is responding. */
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo 'ok';
