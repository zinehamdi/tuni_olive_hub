<?php

return [
    'page_title' => 'Baz calculator settings',
    'page_description' => 'Control whether the farmer calculator appears and set its starting values. Farmers can still adjust the figures while using it.',
    'settings_nav' => 'Baz calculator settings',
    'back_dashboard' => 'Admin dashboard',
    'enabled_label' => 'Show the calculator on the prices page',
    'enabled_help' => 'Turn this off to hide the baz calculator from the prices page.',
    'baz_help' => 'A baz price of 0 uses the current Tunisian olive oil average. Enter a value above 0 to set an admin reference price.',
    'save' => 'Save calculator settings',
    'fix_errors' => 'Check the required fields and the allowed range for each value.',
    'saved' => 'Baz calculator settings saved.',
    'calculator_title' => 'Estimate olive value per galba and kilo using the baz price',
    'calculator_description' => 'Estimate yield, harvesting and milling costs, then see the net return at the baz price.',
    'open_calculator' => 'Open calculator',
    'close_calculator' => 'Close calculator',
    'galba_conversion' => 'One galba = :kg kg of olives',
    'galba_unit_button' => 'By galba (:kg kg)',
    'net_galba_description' => 'Net value of :kg kg of olives compared with the baz price',
    'fields' => [
        'galba_kg' => 'Weight of one galba in kg',
        'crop_galba' => 'Default harvest in galbas',
        'baz_price' => 'Default baz price (TND/kg of oil)',
        'yield_galba' => 'Default oil yield (kg/galba)',
        'harvest_galba' => 'Default harvesting cost (TND/galba)',
        'millimes_per_kg' => 'Default milling cost (millimes/kg of olives)',
    ],
];
