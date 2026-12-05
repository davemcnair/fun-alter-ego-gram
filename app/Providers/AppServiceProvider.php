<?php

namespace App\Providers;

use App\Events\TokenWordAdded;
use App\Jobs\BackfillNewWordMatchesJob;
use App\Traits\ScalesJobs;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    use ScalesJobs;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The default pagination views use Tailwind classes, which these pages don't load;
        // use Laravel's plain markup, styled by .pagination in resources/css/app.css.
        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        try {
            Event::listen(TokenWordAdded::class, function ($event) {
                // Use scaledDispatch from ScalesJobs trait to honor queue configuration
                $this->scaledDispatch(BackfillNewWordMatchesJob::class, (int) $event->tokenSignatureWordId);
            });
        } catch (Throwable $e) {
            // In some CLI/test contexts Event may not be bound; ignore
        }
    }
}
