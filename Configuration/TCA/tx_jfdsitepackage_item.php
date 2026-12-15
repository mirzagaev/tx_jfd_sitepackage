<?php

/**
 * Listeneinträge der JFD-Inhaltselemente (Buttons, Werte, Karten, Kennzahlen).
 * Welche Felder sichtbar sind und wie sie heißen, legt das jeweilige Inhaltselement
 * über overrideChildTca fest (siehe Overrides/tt_content.php).
 */
return [
    'ctrl' => [
        'title' => 'JFD Listeneintrag',
        'label' => 'title',
        'label_alt' => 'label',
        'label_alt_force' => false,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'hideTable' => true,
        // Einträge liegen auf derselben Seite wie das Inhaltselement → auf normalen Seiten erlauben
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'typeicon_classes' => [
            'default' => 'jfd-ce-item',
        ],
    ],
    'columns' => [
        'hidden' => [
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.visible',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    ['label' => '', 'invertStateDisplay' => true],
                ],
            ],
        ],
        'sys_language_uid' => [
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.language',
            'config' => ['type' => 'language'],
        ],
        'l10n_parent' => [
            'displayCond' => 'FIELD:sys_language_uid:>:0',
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.l18n_parent',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_jfdsitepackage_item',
                'foreign_table_where' => 'AND {#tx_jfdsitepackage_item}.{#pid}=###CURRENT_PID### AND {#tx_jfdsitepackage_item}.{#sys_language_uid} IN (-1,0)',
                'default' => 0,
            ],
        ],
        'l10n_diffsource' => [
            'config' => ['type' => 'passthrough'],
        ],
        'l10n_source' => [
            'config' => ['type' => 'passthrough'],
        ],
        'parentid' => [
            'config' => ['type' => 'passthrough'],
        ],
        'parenttable' => [
            'config' => ['type' => 'passthrough'],
        ],
        'fieldname' => [
            'config' => ['type' => 'passthrough'],
        ],
        'icon' => [
            'label' => 'Symbol',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '– kein –', 'value' => ''],
                    ['label' => 'E-Mail', 'value' => 'mail'],
                    ['label' => 'Ort / Standort', 'value' => 'location'],
                    ['label' => 'Post / Brief', 'value' => 'post'],
                    ['label' => 'Telefon', 'value' => 'phone'],
                    ['label' => 'Download', 'value' => 'download'],
                ],
                'default' => '',
            ],
        ],
        'label' => [
            'label' => 'Label',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 255,
            ],
        ],
        'title' => [
            'label' => 'Titel',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 255,
            ],
        ],
        'text' => [
            'label' => 'Text',
            'config' => [
                'type' => 'text',
                'rows' => 3,
                'cols' => 40,
            ],
        ],
        'link' => [
            'label' => 'Link',
            'config' => [
                'type' => 'link',
                'allowedTypes' => ['page', 'url', 'email', 'file', 'record'],
            ],
        ],
        'style' => [
            'label' => 'Darstellung',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Primär (dunkel)', 'value' => 'primary'],
                    ['label' => 'Sekundär (Rahmen)', 'value' => 'secondary'],
                    ['label' => 'Spenden (rot)', 'value' => 'cta'],
                    ['label' => 'Gelb (auf dunklem Kasten)', 'value' => 'accent'],
                ],
                'default' => 'primary',
            ],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'icon, label, title, text, link, style, --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, hidden',
        ],
    ],
];
