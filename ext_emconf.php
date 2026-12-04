<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'formcycle',
    'description' => 'Embed formcycle forms into your TYPO3 website',
    'category' => 'plugin',
    'version' => '10.1.1',
    'state' => 'stable',
    'author' => 'Maik Schneider',
    'author_email' => 'maik.schneider@xima.de',
    'author_company' => 'XIMA Media GmbH',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-13.4.99',
            'php' => '8.2.0-8.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
