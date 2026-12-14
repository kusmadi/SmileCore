<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use SmileCore\Audit\AuditServiceProvider;
use SmileCore\Cache\CacheServiceProvider;
use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Storage\StorageServiceProvider;

$app = new Application(dirname(__DIR__));

$app->register(new AppServiceProvider($app));
$app->register(new DatabaseServiceProvider($app));
$app->register(new CacheServiceProvider($app));
$app->register(new StorageServiceProvider($app));
$app->register(new AuditServiceProvider($app));
$app->register(new HttpServiceProvider($app));

return $app;
