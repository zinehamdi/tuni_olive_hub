<?php

return [
    'page_title' => 'Réglages du calculateur du baz',
    'page_description' => 'Contrôlez ici l’affichage du calculateur agricole et ses valeurs par défaut. Chaque agriculteur peut modifier les chiffres pendant son calcul.',
    'settings_nav' => 'Réglages du calculateur du baz',
    'back_dashboard' => 'Administration',
    'enabled_label' => 'Afficher le calculateur sur la page des prix',
    'enabled_help' => 'Désactivez cette option pour masquer entièrement le calculateur des prix du baz.',
    'baz_help' => 'Un prix du baz égal à 0 utilise la moyenne actuelle de l’huile tunisienne. Saisissez un montant supérieur à 0 pour imposer un prix indicatif.',
    'save' => 'Enregistrer les réglages',
    'fix_errors' => 'Vérifiez les champs requis et les limites de chaque valeur.',
    'saved' => 'Les réglages du calculateur du baz ont été enregistrés.',
    'calculator_title' => 'Estimer la valeur des olives à la galba et au kilo selon le prix du baz',
    'calculator_description' => 'Estimez le rendement, la récolte et le coût de trituration, puis voyez le revenu net au prix du baz.',
    'open_calculator' => 'Ouvrir le calculateur',
    'close_calculator' => 'Fermer le calculateur',
    'galba_conversion' => 'Une galba = :kg kg d’olives',
    'galba_unit_button' => 'Par galba (:kg kg)',
    'net_galba_description' => 'Valeur nette de :kg kg d’olives comparée au prix du baz',
    'fields' => [
        'galba_kg' => 'Poids d’une galba en kg',
        'crop_galba' => 'Récolte par défaut en galbas',
        'baz_price' => 'Prix du baz par défaut (TND/kg d’huile)',
        'yield_galba' => 'Rendement d’huile par défaut (kg/galba)',
        'harvest_galba' => 'Coût de récolte par défaut (TND/galba)',
        'millimes_per_kg' => 'Coût de trituration par défaut (millimes/kg d’olives)',
    ],
];
