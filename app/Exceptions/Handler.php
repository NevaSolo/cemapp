<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Envoi plus gros que post_max_size (php.ini) : retour au formulaire avec un message clair
        $this->renderable(function (PostTooLargeException $e, $request) {
            return redirect()->back()->with('error', 'Les fichiers envoyés sont trop volumineux pour le serveur (limite : '
                . ini_get('post_max_size') . ' au total). Réduisez leur nombre ou leur taille, puis réessayez.');
        });
    }
}
