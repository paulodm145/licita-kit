<?php

use App\Modules\Edital\Providers\EditalServiceProvider;
use App\Modules\Notifications\Providers\NotificationsServiceProvider;
use App\Modules\Radar\Providers\RadarServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    EditalServiceProvider::class,
    NotificationsServiceProvider::class,
    RadarServiceProvider::class,
];
