<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\User;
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

        return redirect()->route('utilisateurs.index')->with('success', "Compte créé pour {$user->name}.");
    }

    public function basculerAdmin(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas retirer vos propres droits d\'administrateur.');
        }

        $user->forceFill(['is_admin' => ! $user->is_admin])->save();

        return back()->with('success', $user->is_admin
            ? "{$user->name} est maintenant administrateur."
            : "{$user->name} n'est plus administrateur.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte ici.');
        }

        $nom = $user->name;
        $user->tokens()->delete();
        $user->delete();

        return back()->with('success', "Compte de {$nom} supprimé.");
    }
}
