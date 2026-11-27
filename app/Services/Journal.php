<?php

namespace App\Services;

use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Enregistre les actions dans l'historique (journal d'audit).
 * Une erreur d'écriture du journal ne doit jamais bloquer l'action elle-même.
 */
class Journal
{
    public static function enregistrer(
        string $action,
        string $description,
        ?Model $sujet = null,
        array $details = [],
        ?User $auteur = null,
    ): void {
        try {
            $auteur ??= auth()->user();

            JournalAction::create([
                'user_id' => $auteur?->id,
                'user_nom' => $auteur?->name,
                'action' => $action,
                'description' => mb_substr($description, 0, 500),
                'sujet_type' => $sujet ? class_basename($sujet) : null,
                'sujet_id' => $sujet?->getKey(),
                'details' => $details ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Historique des actions : écriture impossible', ['action' => $action, 'erreur' => $e->getMessage()]);
        }
    }

    /**
     * Champs réellement modifiés, sous la forme [libellé => [avant, après]].
     *
     * @param array $avant     attributs bruts avant la modification
     * @param array $libelles  nom de champ => libellé lisible (les champs absents sont ignorés)
     */
    public static function differences(array $avant, Model $apres, array $libelles): array
    {
        $diff = [];
        foreach ($apres->getChanges() as $champ => $nouveau) {
            if (! isset($libelles[$champ])) {
                continue;
            }
            $diff[$libelles[$champ]] = [self::valeur($avant[$champ] ?? null), self::valeur($nouveau)];
        }

        return $diff;
    }

    private static function valeur($v): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (is_numeric($v) && str_contains((string) $v, '.')) {
            $v = rtrim(rtrim((string) $v, '0'), '.');
        }

        return mb_substr((string) $v, 0, 200);
    }
}
