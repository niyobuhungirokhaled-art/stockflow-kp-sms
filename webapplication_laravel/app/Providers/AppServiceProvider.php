<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        \App\Models\User::observe(\App\Observers\UserSmsObserver::class);

        \Illuminate\Pagination\Paginator::useBootstrapFive();

        if (!class_exists('Livewire\Mechanisms\ComponentRegistry')) {
            $this->app->singleton('Livewire\Mechanisms\ComponentRegistry', function () {
                return new class {
                    public function getClass($name) {
                        return null;
                    }
                };
            });
        }

        $this->app->make(\Illuminate\Broadcasting\BroadcastManager::class)->extend('reverb', function ($app, array $config) {
            $options = $config['options'] ?? [];
            if (!isset($options['host']) && isset($config['host'])) {
                $options['host'] = $config['host'];
            }
            if (!isset($options['port']) && isset($config['port'])) {
                $options['port'] = $config['port'];
            }
            if (!isset($options['scheme']) && isset($config['scheme'])) {
                $options['scheme'] = $config['scheme'];
            }
            if (!isset($options['useTLS']) && isset($config['scheme'])) {
                $options['useTLS'] = $config['scheme'] === 'https';
            }

            $pusher = new \Pusher\Pusher(
                $config['key'],
                $config['secret'],
                $config['app_id'],
                $options
            );

            return new \App\Broadcasting\SafePusherBroadcaster($pusher);
        });

        $this->app->make(\Illuminate\Broadcasting\BroadcastManager::class)->extend('pusher', function ($app, array $config) {
            $options = $config['options'] ?? [];
            if (!isset($options['host']) && isset($config['host'])) {
                $options['host'] = $config['host'];
            }
            if (!isset($options['port']) && isset($config['port'])) {
                $options['port'] = $config['port'];
            }
            if (!isset($options['scheme']) && isset($config['scheme'])) {
                $options['scheme'] = $config['scheme'];
            }
            if (!isset($options['useTLS']) && isset($config['scheme'])) {
                $options['useTLS'] = $config['scheme'] === 'https';
            }

            $pusher = new \Pusher\Pusher(
                $config['key'],
                $config['secret'],
                $config['app_id'],
                $options
            );

            return new \App\Broadcasting\SafePusherBroadcaster($pusher);
        });
    }
}
