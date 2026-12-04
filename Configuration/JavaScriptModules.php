<?php

declare(strict_types=1);

return [
    'dependencies' => [
        'core',
        'backend',
    ],
    'tags' => [
        'backend.form',
    ],
    'imports' => [
        '@xima/xm-formcycle/' => 'EXT:xm_formcycle/Resources/Public/JavaScript/Backend/',
    ],
];
