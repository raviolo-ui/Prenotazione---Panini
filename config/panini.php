<?php

return [
    // Solo gli account Google Workspace di questo dominio possono entrare.
    'domain' => env('PANINI_DOMAIN', 'donboscosandona.it'),

    // Le prenotazioni chiudono a quest'ora (HH:MM, ora di Roma).
    'cutoff' => env('PANINI_CUTOFF', '10:00'),

    // Ora della ricreazione in cui si ritira.
    'pickup' => env('PANINI_PICKUP', '11'),

    // Da quando si possono fare le prenotazioni del giorno (HH:MM).
    'opens' => env('PANINI_OPENS', '07:00'),

    // Email che accedono come personale del bar.
    'bar_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('PANINI_BAR_EMAILS', ''))
    ))),

    // Pulsanti "entra come studente / bar" senza Google: mai in produzione.
    'dev_login' => (bool) env('PANINI_DEV_LOGIN', false),

    // Ignora orario e weekend (utile in sviluppo).
    'ignore_cutoff' => (bool) env('PANINI_IGNORE_CUTOFF', false),

    // Quantità massima per riga del carrello.
    'max_quantity' => 10,
];
