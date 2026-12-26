<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'unique' => 'Cette valeur du champ :attribute est déjà utilisée.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'in' => 'La valeur choisie pour :attribute est invalide.',
    'date_format' => 'Le champ :attribute contient une date invalide.',
    'min' => ['string' => 'Le champ :attribute doit contenir au moins :min caractères.'],
    'max' => ['string' => 'Le champ :attribute ne peut pas dépasser :max caractères.', 'array' => 'Le champ :attribute ne peut pas dépasser :max éléments.'],
    'attributes' => [
        'username' => "nom d'utilisateur",
        'password' => 'mot de passe',
        'email' => 'e-mail',
        'phone_number' => 'téléphone',
        'fullname' => 'nom du comptable',
        'company_name' => "nom de l'entreprise",
        'company_address' => "adresse de l'entreprise",
        'libelle' => 'libellé',
        'code_journal' => 'journal',
        'numero_compte' => 'numéro de compte',
        'product_name' => 'nom du produit',
        'product_type' => 'type de produit',
    ],
];
