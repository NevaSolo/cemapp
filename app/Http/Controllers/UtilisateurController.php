<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Gestion des comptes, réservée aux administrateurs. */
class UtilisateurController extends Controller
{
    use PasswordValidationRules;

    public function index()
    {
        $utilisateurs = User::orderByDesc('is_admin')->orderBy('name')->get();

        return view('utilisateurs.index', compact('utilisateurs'));
    }

    public function create()
    {
        return view('utilisateurs.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'is_admin' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ], ['name' => 'nom', 'email' => 'e-mail', 'password' => 'mot de passe']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->forceFill(['is_admin' => $request->boolean('is_admin')])->save();
        Journal::enregistrer('utilisateur.creation', sprintf(
            'Création du compte %s <%s> (%s).', $user->name, $user->email, $user->is_admin ? 'administrateur' : 'agent'
        ), $user);

        return redirect()->route('utilisateurs.index')->with('success', "Compte créé pour {$user->name}.");
    }

    public function basculerAdmin(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas retirer vos propres droits d\'administrateur.');
        }

        $user->forceFill(['is_admin' => ! $user->is_admin])->save();
        Journal::enregistrer('utilisateur.role', $user->is_admin
            ? "{$user->name} <{$user->email}> est devenu administrateur."
            : "{$user->name} <{$user->email}> n'est plus administrateur.", $user);

        return back()->with('success', $user->is_admin
            ? "{$user->name} est maintenant administrateur."
            : "{$user->name} n'est plus administrateur.");
    }

    /** Mot de passe oublié : l'administrateur attribue un mot de passe provisoire, affiché une seule fois. */
    public function reinitialiserMotDePasse(Request $request, User $user)
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $provisoire = '';
        for ($i = 0; $i < 12; $i++) {
            $provisoire .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $user->forceFill(['password' => Hash::make($provisoire), 'remember_token' => null])->save();
        $user->tokens()->delete();
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete(); // déconnecte ses sessions ouvertes

        Journal::enregistrer('utilisateur.motdepasse', "Nouveau mot de passe provisoire attribué à {$user->name} <{$user->email}>.", $user);

        return back()->with('mot_de_passe', ['nom' => $user->name, 'email' => $user->email, 'valeur' => $provisoire]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte ici.');
        }

        $nom = $user->name;
        $user->tokens()->delete();
        $user->delete();
        Journal::enregistrer('utilisateur.suppression', "Suppression du compte {$nom} <{$user->email}>.", $user);

        return back()->with('success', "Compte de {$nom} supprimé.");
    }
}
