<?php

namespace App\Providers;

use App\Services\SettingService;
use App\Support\Rupiah;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Satu instance per request agar pengaturan hanya dibaca sekali.
        $this->app->scoped(SettingService::class);
    }

    public function boot(): void
    {
        // URL resource berbahasa Indonesia: /admin/kamar/tambah, /admin/kamar/K01/ubah
        Route::resourceVerbs([
            'create' => 'tambah',
            'edit' => 'ubah',
        ]);

        // Batas pengiriman formulir publik untuk mencegah spam.
        RateLimiter::for('booking', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('booking-check', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // REST API: batas umum per pengguna/IP, dan batas ketat untuk percobaan login.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Saat pengembangan: tangkap query N+1 dan kolom yang diam-diam tidak tersimpan.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Blade::directive('rupiah', fn (string $expression) => '<?php echo e(\\'.Rupiah::class."::format({$expression})); ?>");
    }
}
