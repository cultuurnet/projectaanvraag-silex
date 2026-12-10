<?php
use CultuurNet\ProjectAanvraag\WebApplication;

// Routes that are already ported to Symfony are handled by the Symfony app (see docs/symfony-migration.md).
// This check runs before any autoloader is loaded, so the two apps never share a process.
require_once __DIR__ . '/../symfony/src/Strangler/SymfonyRoutes.php';
if (\App\Strangler\SymfonyRoutes::matches(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
    $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'] ?? null
)) {
    require __DIR__ . '/../symfony/public/index.php';
    return;
}

//tideways_enable(TIDEWAYS_FLAGS_NO_SPANS);

require_once __DIR__.'/../vendor/autoload.php';

global $app;
$app = new WebApplication();
//$app['http_cache']->run();
$app->run();

/*$data = tideways_disable();
file_put_contents(
    sys_get_temp_dir() . "/" . uniqid() . ".projectaanvraag.xhprof",
    serialize($data)
);*/

// Detach running DBAL KeepAlive instances.
$app['db.keep_alive']->detach();
