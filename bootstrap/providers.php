<?php

use Module\Inventory\InventoryServiceProvider;

return [
    App\Providers\AppServiceProvider::class,
    InventoryServiceProvider::class,
    App\Providers\FakerServiceProvider::class,
    App\Providers\MacroServiceProvider::class,
    App\Providers\UserServiceProvider::class,
];
