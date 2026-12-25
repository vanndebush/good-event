<?php

namespace App\Providers;

use App\Models\TicketTransfer;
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
        View::composer(['layouts.navigation', 'home'], function (ViewInstance $view): void {
            $user = auth()->user();
            $role = $user?->role;
            $role = $role instanceof \BackedEnum ? $role->value : $role;

            $pendingIncomingTransfersCount = 0;
            if ($role === 'holder' && class_exists(TicketTransfer::class)) {
                $pendingIncomingTransfersCount = TicketTransfer::query()
                    ->where('recipient_id', $user->getAuthIdentifier())
                    ->where('status', 'pending')
                    ->where('expires_at', '>', now())
                    ->count();
            }

            $view->with('pendingIncomingTransfersCount', $pendingIncomingTransfersCount);
        });
    }
}
