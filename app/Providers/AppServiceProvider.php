<?php

namespace App\Providers;

use App\Models\Task;
use App\Models\TimeBlock;
use App\Observers\TaskObserver;
use App\Observers\TimeBlockObserver;
use App\Services\Push\FcmClient;
use App\Services\Push\FcmPushGateway;
use App\Services\Push\LogPushGateway;
use App\Services\Push\NullPushGateway;
use App\Services\Push\PushGateway;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PushGateway::class, function ($app) {
            return match (config('services.fcm.driver', 'log')) {
                'fcm' => new FcmPushGateway(new FcmClient(
                    config('services.fcm.credentials'),
                    config('services.fcm.project_id'),
                )),
                'null' => new NullPushGateway(),
                default => new LogPushGateway(),
            };
        });
    }

    public function boot(): void
    {
        TimeBlock::observe(TimeBlockObserver::class);
        Task::observe(TaskObserver::class);

        Date::use(\Carbon\CarbonImmutable::class);
    }
}
