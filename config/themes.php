<?php

$bluehourAtlas = require __DIR__.'/theme-presets/bluehour-atlas.php';
$theFederation = require __DIR__.'/theme-presets/the-federation.php';
$theFederationBlue = require __DIR__.'/theme-presets/the-federation-blue.php';
$enterpriseD = require __DIR__.'/theme-presets/enterprise-d.php';

return [
    'default' => 'bluehour-atlas',
    'presets' => [
        'bluehour-atlas' => $bluehourAtlas,
        'the-federation' => $theFederation,
        'the-federation-blue' => $theFederationBlue,
        'enterprise-d' => $enterpriseD,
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
                'header-line-top' => '#ffffff',
                'header-line-mid' => '#ced5d2',
                'header-line-bottom' => '#84938e',
                'shadow-rgb' => '55 69 73',
                'overlay-rgb' => '18 28 34',
                'overlay-ink' => '#f7f9fb',
                'lightbox-rgb' => '24 36 42',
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
                'header-line-top' => '#cfe7dd',
                'header-line-mid' => '#5b8578',
                'header-line-bottom' => '#15231f',
                'shadow-rgb' => '3 8 7',
                'overlay-rgb' => '7 10 12',
                'overlay-ink' => '#eef6f2',
                'lightbox-rgb' => '6 10 11',
            ],
        ],
    ],
];
