<?php

// The website (public pages and accounts) lives in routes/site.php. The apps use /api/v1.
require __DIR__ . '/site.php';

// The admin dashboard (/admin), admins only.
require __DIR__ . '/admin.php';
