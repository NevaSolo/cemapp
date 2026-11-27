<?php

// Messages de validation en français (utilisés notamment par les écrans de compte Fortify).
return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'string' => 'Le champ « :attribute » doit être un texte.',
    'email' => 'L\'adresse e-mail n\'est pas valide.',
    'confirmed' => 'La confirmation du champ « :attribute » ne correspond pas.',
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'unique' => 'Cette valeur de « :attribute » est déjà utilisée.',
    'min' => [
        'string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
        'numeric' => 'Le champ « :attribute » doit être au moins :min.',
    ],
    'max' => [
        'string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
        'numeric' => 'Le champ « :attribute » ne doit pas dépasser :max.',
        'file' => 'Le fichier « :attribute » ne doit pas dépasser :max Ko.',
    ],
    'password' => [
        'letters' => 'Le mot de passe doit contenir au moins une lettre.',
        'mixed' => 'Le mot de passe doit contenir des majuscules et des minuscules.',
        'numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
        'symbols' => 'Le mot de passe doit contenir au moins un symbole.',
        'uncompromised' => 'Ce mot de passe est apparu dans une fuite de données : choisissez-en un autre.',
    ],

    'attributes' => [
        'name' => 'nom',
        'email' => 'e-mail',
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'password_confirmation' => 'confirmation du mot de passe',
    ],
];
