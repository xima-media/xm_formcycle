<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Information\Typo3Version;

$tca = [
    'ctrl' => [
        'title' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'default_sortby' => 'id',
        'iconfile' => 'EXT:xm_formcycle/Resources/Public/Icons/Form.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
            'ignoreRootLevelRestriction' => true,
            'ignoreWebMountRestriction' => true,
        ],
    ],
    'types' => [
        '1' => [
            'showitem' =>
                '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general, form_id, client_name, title, categories, online',
        ],
    ],
    'columns' => [
        'id' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.id',
            'config' => [
                'type' => 'number',
                'format' => 'integer',
                'required' => true,
            ],
        ],
        'form_id' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.form_id',
            'config' => [
                'type' => 'number',
                'format' => 'integer',
                'required' => true,
                'readOnly' => true,
            ],
        ],
        'client_name' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.client_name',
            'config' => [
                'searchable' => false,
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
                'readOnly' => true,
            ],
        ],
        'title' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
                'required' => true,
                'readOnly' => true,
            ],
        ],
        'thumbnail' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.thumbnail',
            'config' => [
                'searchable' => false,
                'type' => 'text',
                'cols' => 20,
                'rows' => 1,
            ],
        ],
        'url' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.url',
            'config' => [
                'searchable' => false,
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
            ],
        ],
        'change_date' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.change_date',
            'config' => [
                'searchable' => false,
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
            ],
        ],
        'fc_date' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.fc_date',
            'config' => [
                'searchable' => false,
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
            ],
        ],
        'online' => [
            'label' => 'LLL:EXT:xm_formcycle/Resources/Private/Language/locallang_db.xlf:tx_xmformcycle_domain_model_form.online',
            'config' => [
                'type' => 'check',
                'readOnly' => true,
            ],
        ],
        'categories' => [
            'config' => [
                'type' => 'category',
            ],
        ],
    ],
];

// TYPO3 13 searches only ctrl.searchFields, TYPO3 14 every text column without 'searchable' => false
if ((new Typo3Version())->getMajorVersion() < 14) {
    $tca['ctrl']['searchFields'] = 'title';
}

return $tca;
