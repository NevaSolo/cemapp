<?php

namespace App\Providers;

use App\Services\Journal;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // Historique des actions : connexions et déconnexions
        Event::listen(Login::class, fn (Login $e) => Journal::enregistrer(
            'connexion', "Connexion de {$e->user->name}.", null, [], $e->user));

        Event::listen(Logout::class, fn (Logout $e) => $e->user && Journal::enregistrer(
            'deconnexion', "Déconnexion de {$e->user->name}.", null, [], $e->user));

        Event::listen(Failed::class, fn (Failed $e) => Journal::enregistrer(
            'connexion_echouee',
            'Tentative de connexion refusée pour « ' . mb_substr((string) ($e->credentials['email'] ?? '?'), 0, 120) . ' » (mot de passe incorrect ou compte inconnu).',
            null, []));  // pas d'auteur : la personne n'est pas authentifiée
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
