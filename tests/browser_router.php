<?php
/* Local browser-test router. The production image does not copy tests/. */
putenv('ADMIN_OPERATORS_JSON=[{"id":"browser-admin","email":"browser-admin@example.test","password_hash":"$2y$12$mtYMkAwlnbux.a4axbpMCeRZXa9ia7EqRPl2Hqpdckq0kphHA8OGS","role":"admin"}]');
return false;
