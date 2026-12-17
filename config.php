<?php
// Local development defaults; do not commit real production secrets.
$DB_CONFIG = [
    // Switch driver to 'sqlite' for a standalone desktop app
    'driver' => 'sqlite',
    // Allow Electron to override DB path via environment for writable userData dir
    'sqlite_path' => getenv('STOCKTRACKER_DB_PATH') ?: (__DIR__ . '/data/stocktracker.sqlite'),

    // MySQL settings kept for backward compatibility (unused when driver=sqlite)
    'host' => '127.0.0.1',
    'name' => 'stocktracker',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
];

$LICENSE_CONFIG = [
    'client_id'   => 'godsway-nkawkaw',
    'gist_url'    => 'https://gist.githubusercontent.com/shadow-hunter24/1fd75b1595996b2413cf3ff21552be43/raw/license.json',
    'cache_hours' => 1,
    'grace_hours' => 72,
];