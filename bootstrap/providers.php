<?php

use App\Providers\AppServiceProvider;
use App\Providers\VoltServiceProvider;
use SocialiteProviders\Manager\ServiceProvider;

return [
    AppServiceProvider::class,
    VoltServiceProvider::class,
    ServiceProvider::class,
];
