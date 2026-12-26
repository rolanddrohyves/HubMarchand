<?php

namespace App\Providers;

use App\Models\Store;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        RateLimiter::for('login', function (Request $request): Limit {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        View::composer('*', function ($view): void {
            $settings = Schema::hasTable('system_settings') ? SystemSetting::current() : new SystemSetting([
                'name' => config('app.name', 'HubMarchand'),
                'primary_color' => '#0891B2',
                'secondary_color' => '#0F172A',
                'accent_color' => '#F59E0B',
            ]);

            $view->with([
                'systemSettings' => $settings,
                'brandStyles' => sprintf(
                    '--brand-primary: %s; --brand-secondary: %s; --brand-accent: %s;',
                    $settings->primary_color,
                    $settings->secondary_color,
                    $settings->accent_color,
                ),
            ]);
        });

        View::composer('super-admin.partials.nav', function (ViewInstance $view): void {
            $currentUser = auth()->user();

            $view->with(
                'unreadNotificationsCount',
                $currentUser instanceof User ? $currentUser->unreadNotifications()->count() : 0,
            );
        });

        View::composer('partials.module-navbar', function (ViewInstance $view): void {
            $currentUser = auth()->user();

            $view->with([
                'unreadNotificationsCount' => $currentUser instanceof User
                    ? $currentUser->unreadNotifications()->count()
                    : 0,
                'recentNotifications' => $currentUser instanceof User
                    ? $currentUser->notifications()->latest()->limit(5)->get()
                    : collect(),
            ]);
        });

        View::composer('messages.widget', function (ViewInstance $view): void {
            $currentUser = auth()->user();

            if (! $currentUser instanceof User || (! $currentUser->isSuperAdmin() && $currentUser->isPlatformAdmin())) {
                $view->with('chatWidget', null);

                return;
            }

            if ($currentUser->isSuperAdmin()) {
                $selectedStoreId = request()->integer('chat_store');
                $selectedStore = $selectedStoreId > 0
                    ? Store::with('user')->find($selectedStoreId)
                    : null;
                $hasErrors = ($view->getData()['errors'] ?? null)?->any() ?? false;

                if ($selectedStore !== null && request()->boolean('chat_open')) {
                    $selectedStore->messages()
                        ->whereNull('read_at')
                        ->where(function ($query) use ($currentUser): void {
                            $query->whereNull('sender_id')
                                ->orWhere('sender_id', '!=', $currentUser->id);
                        })
                        ->update(['read_at' => now()]);
                }

                $storeQuery = Store::query()
                    ->with('user')
                    ->with(['messages' => fn ($query) => $query->latest('id')->limit(1)])
                    ->withCount([
                        'messages as unread_messages_count' => fn ($query) => $query
                            ->whereNull('read_at')
                            ->where(fn ($query) => $query->whereNull('sender_id')->orWhere('sender_id', '!=', $currentUser->id)),
                    ])
                    ->withMax('messages', 'created_at');

                if (request()->routeIs('super-admin.merchants') && request()->filled('search')) {
                    $search = request()->string('search')->trim()->toString();
                    $storeQuery->where(function ($query) use ($search): void {
                        $query->where('name', 'like', '%'.$search.'%')
                            ->orWhereHas('user', function ($query) use ($search): void {
                                $query->where('name', 'like', '%'.$search.'%')
                                    ->orWhere('email', 'like', '%'.$search.'%');
                            });
                    });
                }

                $stores = $storeQuery
                    ->orderByDesc('messages_max_created_at')
                    ->orderByDesc('stores.id')
                    ->limit(20)
                    ->get();

                $view->with('chatWidget', [
                    'currentUser' => $currentUser,
                    'messages' => $selectedStore?->messages()
                        ->with('sender')
                        ->latest('id')
                        ->limit(50)
                        ->get()
                        ->reverse()
                        ->values() ?? collect(),
                    'selectedStore' => $selectedStore,
                    'stores' => $stores,
                    'unreadMessagesCount' => $stores->sum('unread_messages_count'),
                    'formAction' => $selectedStore ? route('super-admin.messages.store', $selectedStore) : null,
                    'shouldOpen' => request()->boolean('chat_open') || session()->has('chat_open') || $hasErrors,
                ]);

                return;
            }

            $store = $currentUser->currentStore();
            $hasErrors = ($view->getData()['errors'] ?? null)?->any() ?? false;
            $view->with('chatWidget', [
                'currentUser' => $currentUser,
                'messages' => $store->messages()
                    ->with('sender')
                    ->latest('id')
                    ->limit(50)
                    ->get()
                    ->reverse()
                    ->values(),
                'selectedStore' => $store,
                'stores' => collect(),
                'unreadMessagesCount' => $store->messages()
                    ->whereNull('read_at')
                    ->where(function ($query) use ($currentUser): void {
                        $query->whereNull('sender_id')
                            ->orWhere('sender_id', '!=', $currentUser->id);
                    })
                    ->count(),
                'formAction' => route('merchant-messages.store'),
                'shouldOpen' => session()->has('chat_open') || $hasErrors,
            ]);
        });
    }
}
