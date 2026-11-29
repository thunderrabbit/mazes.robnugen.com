<?php

// The config of the local Docker copy only (docker/start.sh copies it into
// the container). The database is the throwaway one docker-compose.yml
// starts, so these credentials guard nothing.
return [
    'dbHost' => 'db',
    'dbName' => 'mazes',
    'dbUser' => 'mazes',
    'dbPass' => 'local-try-out-only',
    // Must equal the HTTP_HOST the browser sends, port included.
    'domain_name' => 'localhost:8443',
    'cookie_name' => 'maze_local_auth',
    'site_title' => "Barefoot Rob's Maze Site",
    'allow_registration' => true,
];
