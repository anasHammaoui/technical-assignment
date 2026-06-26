<?php

namespace App\Providers;

use App\Support\ArabicGlyphShaper;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ArabicGlyphShaper::class);
    }

    public function boot(): void
    {
        // `@ar(...)` shapes + visually reorders Arabic text for the DomPDF view
        // (DomPDF cannot shape Arabic itself). See App\Support\ArabicGlyphShaper.
        Blade::directive('ar', function (string $expression): string {
            return "<?php echo e(app(\App\Support\ArabicGlyphShaper::class)->shape({$expression})); ?>";
        });
    }
}
