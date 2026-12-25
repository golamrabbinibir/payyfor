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
        \App\Support\Setting::applyMail();

        // Money recorded anywhere, by Payment In, Payment Send or an approved screenshot.
        \App\Models\Payment::created(function (\App\Models\Payment $payment) {
            $user = \App\Models\User::find($payment->user_id);
            if ($user) {
                $amount = \App\Support\Money::in($user->currency(), $payment->amount);
                \App\Support\Push::send($user, $user->role === 'vendor' ? 'Payment sent to you' : 'Payment received', $amount, route('portal.payments'));
            }
        });
    }
}
