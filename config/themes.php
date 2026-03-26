<?php

return [
    'default' => 'bluehour-atlas',
    'legacy_aliases' => [
        'bluehour-archive' => 'bluehour-atlas',
        'the-federation-blue' => 'the-final-frontier',
    ],
    'editor_conditional_tokens' => [
        'widget-glow' => [
            'bluehour-atlas',
            'the-final-frontier',
            'dark',
            'assimilated',
            'qonos',
            'borg',
            'romulus',
        ],
    ],
    'custom_menu_stripe_presets' => [
        'assimilated' => [
            'label' => 'Assimilated',
        ],
    ],
    'custom_menu_stripe_theme_defaults' => [
        'assimilated' => 'assimilated',
        'borg' => 'assimilated',
    ],
    'custom_menu_stripe_label_defaults' => [
        'assimilated' => 'assimilated',
    ],
];
