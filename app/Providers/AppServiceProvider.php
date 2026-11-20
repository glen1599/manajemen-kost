<?php

namespace App\Providers;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // URL resource berbahasa Indonesia: /admin/kamar/tambah, /admin/kamar/K01/ubah
        Route::resourceVerbs([
            'create' => 'tambah',
            'edit' => 'ubah',
        ]);

        // Tangkap query N+1 saat pengembangan.
        Model::preventLazyLoading(! $this->app->isProduction());

        Blade::directive('rupiah', fn (string $expression) => '<?php echo e(\\'.Rupiah::class."::format({$expression})); ?>");
    }
}
