<?php

return [
    'timezone' => 'Asia/Karachi',

    // Accept standalone source separators: \###, ###, ---, or ---------- (never split hyphens inside plot IDs).
    'message_separator_regex' => '/^[\t ]*(?:\\\\?###|-{3,})[\t ]*$/m',

    'under_development_phases' => ['10', '13'],

    // Keep aliases explicit; never infer a phase from a bare number without DHA context.
    'phase_aliases' => [
        '1' => ['phase 1', 'phase-1', 'p1', 'dha 1'],
        '2' => ['phase 2', 'phase-2', 'p2', 'dha 2'],
        '3' => ['phase 3', 'phase-3', 'p3', 'dha 3'],
        '4' => ['phase 4', 'phase-4', 'p4', 'dha 4'],
        '5' => ['phase 5', 'phase-5', 'p5', 'dha 5'],
        '6' => ['phase 6', 'phase-6', 'p6', 'dha 6'],
        '7' => ['phase 7', 'phase-7', 'p7', 'dha 7'],
        '8' => ['phase 8', 'phase-8', 'p8', 'dha 8'],
        '9' => ['phase 9', 'phase-9', 'p9', 'dha 9'],
        '11' => ['phase 11', 'phase-11', 'p11', 'rahbar', 'dha rahbar'],
        '12' => ['phase 12', 'phase-12', 'p12', 'eme', 'dha eme'],
        '10' => ['phase 10', 'phase-10', 'p10'],
        '13' => ['phase 13', 'phase-13', 'p13'],
    ],

    // Working reference list accepted for this parser iteration.
    // Preserve identifiers exactly; these are not all interchangeable between phases.
    'blocks_by_phase' => [
        '1' => ['A','B','C','D','E','J','K','L','M','N','P'],
        '2' => ['Q','R','S','T','U','V'],
        '3' => ['W','X','XX','Y','Z'],
        '4' => ['AA','BB','CC','DD','EE','FF','GG','HH','JJ','KK'],
        '5' => ['A','AA','B','C','D','E','F','G','H','J','JJ','K','L','M'],
        '6' => ['A','B','C','D','E','F','G','H','J','K','L','M','N'],
        '7' => ['P','Q','R','S','T','U','V','W','X','Y','Z'],
        '8' => ['A','B','C','CEX','D','E','F','G','H','J','K','L','M','N','P','Q','R','S','T','U','V','W','X','Y','Z1','Z2','Z3','Z4','Z5','Z6'],
        '9_town' => ['A','B','C','D','E'],
        '9_prism' => ['A','B','C','CZ1','CZ2','CZ3','D','E','F','G','H','J','K','L','M','N','OC','P','Q','R'],
        '11' => ['1A','1B','1C','1D','1E','2F','2G','2H','2J','2K','2L','2M','2N','2P','3A','3B','4Q','4R','4S','5T','5U','5V','5W','5X'],
        '12' => ['A','B','C','D','E','F','G','H','J'],
    ],

    'phase_8_sub_projects' => [
        'ivy green' => 'Ivy Green',
        'ivy' => 'Ivy Green',
        'cbw' => 'CBW',
        'central business ward' => 'CBW',
        'air avenue' => 'Air Avenue',
        'ex park view' => 'Ex Park View',
        'park view' => 'Ex Park View',
        'broadway' => 'Broadway',
    ],

    'phase_9_sub_projects' => [
        'prism' => 'Prism',
        '9 prism' => 'Prism',
        'phase 9 prism' => 'Prism',
        'town' => 'Town',
        '9 town' => 'Town',
        'phase 9 town' => 'Town',
    ],

    'default_size_units' => ['marla', 'kanal'],
];
