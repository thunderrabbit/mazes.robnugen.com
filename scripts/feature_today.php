<?php

declare(strict_types=1);

/**
 * The hourly job: make the top page today's maze (Maze\DailyJob).
 *
 * Run from the account's crontab, every hour, with the PHP the site uses:
 *
 *     7 * * * * /usr/local/php86/bin/php $HOME/mazes.robnugen.com/scripts/feature_today.php
 *
 * It prints one line and exits 0. If something goes wrong it prints the kind
 * of error, never its message (which could carry a credential), and exits 1.
 *
 * It does not include prepend.php: on the command line there is no session,
 * no headers to send and no host name to check.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);

require_once $root . '/classes/Mlaphp/Autoloader.php';
$autoloader = new \Mlaphp\Autoloader();
spl_autoload_register($autoloader->load(...));

if (!\Version\Php::meetsFloor()) {
    fwrite(STDERR, 'feature_today: this needs PHP ' . \Version\Php::FLOOR . " or later\n");
    exit(1);
}

try {
    $config = \Config\Loader::load($root);
    $job = new \Maze\DailyJob(
        new \Maze\Queue(\Database\Base::getPDO($config), new \DateTimeImmutable('now', new \DateTimeZone('UTC'))),
        new \Maze\StaticSite($root . '/wwwroot'),
    );
    echo $job->run(), "\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'feature_today: failed with ' . $e::class . "\n");
    exit(1);
}
