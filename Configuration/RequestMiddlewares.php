<?php

declare(strict_types=1);

use Xima\XmFormcycle\Middleware\FormMiddleware;

return [
    'frontend' => [
        'xm-formcycle/form' => [
            'target' => FormMiddleware::class,
            'after' => [
                'typo3/cms-frontend/tsfe',
            ],
        ],
    ],
];
