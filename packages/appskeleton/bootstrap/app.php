<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use SmileCore\Api\ApiServiceProvider;
use SmileCore\Audit\AuditServiceProvider;
use SmileCore\Cache\CacheServiceProvider;
use SmileCore\Database\DatabaseServiceProvider;
use SmileCore\Event\EventServiceProvider;
use SmileCore\Foundation\Application;
use SmileCore\Http\HttpServiceProvider;
use SmileCore\Notification\NotificationServiceProvider;
use SmileCore\Queue\QueueServiceProvider;
use SmileCore\Storage\StorageServiceProvider;

$app = new Application(dirname(__DIR__));

$app->register(new AppServiceProvider($app));
$app->register(new DatabaseServiceProvider($app));
$app->register(new CacheServiceProvider($app));
$app->register(new StorageServiceProvider($app));
$app->register(new AuditServiceProvider($app));
$app->register(new EventServiceProvider($app));
$app->register(new QueueServiceProvider($app));
$app->register(new NotificationServiceProvider($app));
$app->register(new HttpServiceProvider($app));
// Harus setelah HttpServiceProvider agar route web terdaftar lebih dulu.
$app->register(new ApiServiceProvider($app));

return $app;
