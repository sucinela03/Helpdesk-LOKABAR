<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Livewire\Volt\VoltServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    VoltServiceProvider::class,
];