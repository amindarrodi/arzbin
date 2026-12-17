<?php
declare(strict_types=1);

// Entry point when the server does not have mod_rewrite enabled.
header('Location: public/', true, 302);
exit;
