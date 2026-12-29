<?php
namespace App\Providers;
class AppServiceProvider extends \Illuminate\Support\ServiceProvider
{
    public function boot(): void { \Illuminate\Pagination\Paginator::useBootstrapFive(); }
}
