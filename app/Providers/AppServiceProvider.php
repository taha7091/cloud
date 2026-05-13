<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Group;
use App\Observers\GroupObserver;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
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
        Group::observe(GroupObserver::class);

        View::composer('layouts.admin', function ($view) {
            $user = Auth::user();

            if (!$user) {
                $view->with('headerNotifications', collect());
                $view->with('headerUnreadNotificationsCount', 0);
                return;
            }

            $view->with(
                'headerNotifications',
                Notification::query()
                    ->forUser($user->id)
                    ->latestFirst()
                    ->limit(8)
                    ->get()
            );

            $view->with(
                'headerUnreadNotificationsCount',
                Notification::query()
                    ->forUser($user->id)
                    ->unread()
                    ->count()
            );
        });
    }
}
