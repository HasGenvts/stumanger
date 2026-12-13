<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 使用与玻璃拟态风格一致的自定义分页模板
        Paginator::defaultView('vendor.pagination.glass');
        Paginator::defaultSimpleView('vendor.pagination.glass');
    }
}
