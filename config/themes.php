<?php

$bluehourArchive = require __DIR__.'/theme-presets/bluehour-archive.php';

return [
    'default' => 'bluehour-archive',
    'presets' => [
        'bluehour-archive' => $bluehourArchive,
        'light' => [
            'label' => 'Light',
            'tokens' => [
                'bg' => '#f1f2ef',
                'page-bg' => '#f1f2ef',
                'card' => '#ffffff',
                'ink' => '#192522',
                'muted' => '#4f625e',
                'accent' => '#13684f',
                'border' => '#ced8d4',
                'header-bg' => '#fcfcfc',
                'bg-glow' => '#e7efeb',
                'button-ink' => '#ffffff',
                'link' => '#1a4aa8',
                'link-visited' => '#9b5ea8',
            ],
        ],
        'dark' => [
            'label' => 'Dark',
            'tokens' => [
                'bg' => '#101614',
                'page-bg' => '#101614',
                'card' => '#16201d',
                'ink' => '#e8f3ef',
                'muted' => '#a8c1ba',
                'accent' => '#4fc4a0',
                'border' => '#2b413b',
                'header-bg' => '#121a18',
                'bg-glow' => '#1b2b27',
                'button-ink' => '#07100d',
                'link' => '#8ddbc3',
                'link-visited' => '#c8dd9f',
            ],
        ],
    ],
];
