<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

/*
 * JFD-Inhaltselemente
 *
 *  jfd_hero      Seitenkopf / Bühne
 *  jfd_features  Raster (Varianten: Farbbalken, Nummern, Schritte, Liste, Textspalten, Kontaktangaben)
 *  jfd_teasers   Teaser-Karten
 *  jfd_stats     Kennzahlen
 *  jfd_cta       Handlungsaufruf
 *  jfd_infobox   Info-Kasten
 *  jfd_quote     Zitat / Motto
 *
 * Rendering: Configuration/TypoScript/ContentElements.typoscript
 * Templates: Resources/Private/ContentElements/Templates/
 */
(static function (): void {
    $tabs = 'LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf';
    $access = '--div--;' . $tabs . ':access, hidden';

    /*
     * Zusatzfelder
     */
    $inline = static fn (string $field, string $label): array => [
        'exclude' => true,
        'label' => $label,
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tx_jfdsitepackage_item',
            'foreign_field' => 'parentid',
            'foreign_table_field' => 'parenttable',
            'foreign_match_fields' => ['fieldname' => $field],
            'foreign_sortby' => 'sorting',
            'appearance' => [
                'collapseAll' => true,
                'expandSingle' => true,
                'useSortable' => true,
                'showPossibleLocalizationRecords' => true,
                'enabledControls' => ['info' => false],
            ],
            'behaviour' => [
                'allowLanguageSynchronization' => true,
            ],
        ],
    ];

    ExtensionManagementUtility::addTCAcolumns('tt_content', [
        'tx_jfd_eyebrow' => [
            'exclude' => true,
            'label' => 'Kopfzeile (klein, über der Überschrift)',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
            ],
        ],
        'tx_jfd_tags' => [
            'exclude' => true,
            'label' => 'Schlagwörter (eins pro Zeile)',
            'config' => [
                'type' => 'text',
                'rows' => 4,
                'cols' => 30,
            ],
        ],
        'tx_jfd_variant' => [
            'exclude' => true,
            'label' => 'Darstellung',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Farbbalken (Titel + Text, Oberkante in Logo-Farben)', 'value' => 'bars'],
                    ['label' => 'Nummern (große Ziffer, Titel + Text)', 'value' => 'numbers'],
                    ['label' => 'Schritte (Kästen mit Ziffer und Button)', 'value' => 'steps'],
                    ['label' => 'Liste 01, 02, 03 … (nur Titel)', 'value' => 'list'],
                    ['label' => 'Textspalten (Überschrift + Text)', 'value' => 'text'],
                    ['label' => 'Kontaktangaben (Symbol, Titel, Text, Link)', 'value' => 'contact'],
                ],
                'default' => 'bars',
            ],
        ],
        'tx_jfd_columns' => [
            'exclude' => true,
            'label' => 'Spalten',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '1', 'value' => 1],
                    ['label' => '2', 'value' => 2],
                    ['label' => '3', 'value' => 3],
                    ['label' => '4', 'value' => 4],
                ],
                'default' => 3,
            ],
        ],
        'tx_jfd_style' => [
            'exclude' => true,
            'label' => 'Darstellung',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Heller Kasten (weiß)', 'value' => 'light'],
                    ['label' => 'Dunkler Kasten (anthrazit)', 'value' => 'dark'],
                    ['label' => 'Zentriert, ohne Kasten', 'value' => 'plain'],
                ],
                'default' => 'light',
            ],
        ],
        'tx_jfd_imagepos' => [
            'exclude' => true,
            'label' => 'Bildposition',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Bild rechts', 'value' => 'right'],
                    ['label' => 'Bild links', 'value' => 'left'],
                ],
                'default' => 'right',
            ],
        ],
        'tx_jfd_paypal' => [
            'exclude' => true,
            'label' => 'PayPal Hosted-Button-ID (z. B. XT8J5XT77PK7U)',
            'description' => 'Ist eine ID eingetragen, lädt der Spenden-Button nach dem Klick den offiziellen PayPal-Spendenbutton (Zwei-Klick-Lösung). Ohne ID wird der Link des Spenden-Buttons verwendet.',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 64,
                'eval' => 'trim,alphanum',
            ],
        ],
        'tx_jfd_eyebrow2' => [
            'exclude' => true,
            'label' => 'Kopfzeile rechts (z. B. „Online“)',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
            ],
        ],
        'tx_jfd_form' => [
            'exclude' => true,
            'label' => 'Formular',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '– kein Formular –', 'value' => ''],
                    ['label' => 'Kontakt (Resources/Private/Forms/Kontakt.form.yaml)', 'value' => 'kontakt'],
                ],
                'default' => 'kontakt',
            ],
        ],
        'tx_jfd_buttons' => $inline('tx_jfd_buttons', 'Buttons'),
        'tx_jfd_items' => $inline('tx_jfd_items', 'Einträge'),
    ]);

    /*
     * Kindelemente je Kontext: sichtbare Felder + Beschriftungen
     */
    $child = static fn (string $showitem, array $columns = [], array $config = []): array => [
        'config' => array_replace_recursive($config, [
            'overrideChildTca' => [
                'columns' => $columns,
                'types' => ['0' => ['showitem' => $showitem . ', ' . $access]],
            ],
        ]),
    ];

    $buttons = static fn (int $max): array => $child(
        'title, link, style',
        [
            'title' => ['label' => 'Beschriftung', 'config' => ['required' => true]],
            'link' => ['config' => ['required' => true]],
        ],
        ['maxitems' => $max]
    );

    /*
     * Gruppe im Assistenten „Neues Inhaltselement“
     */
    $GLOBALS['TCA']['tt_content']['columns']['CType']['config']['itemGroups']['jfd'] = 'JFD e.V.';

    $commonTabs = '
        --div--;' . $tabs . ':appearance,
            --palette--;;frames,
            --palette--;;appearanceLinks,
        --div--;' . $tabs . ':language,
            --palette--;;language,
        --div--;' . $tabs . ':access,
            --palette--;;hidden,
            --palette--;;access,
        --div--;' . $tabs . ':notes,
            rowDescription,
        --div--;' . $tabs . ':extended';

    $elements = [
        'jfd_hero' => [
            'label' => 'Seitenkopf',
            'description' => 'Seiten-Überschrift (H1) mit Kopfzeile, Einleitung, Schlagwörtern, bis zu zwei Buttons und optionalem Bild daneben.',
            'icon' => 'jfd-ce-hero',
            'showitem' => '--palette--;;general, tx_jfd_eyebrow, header, bodytext, tx_jfd_tags, tx_jfd_buttons, image',
            'columnsOverrides' => [
                'header' => ['config' => ['required' => true]],
                'bodytext' => ['label' => 'Einleitung', 'config' => ['enableRichtext' => true]],
                'tx_jfd_buttons' => $buttons(2),
                'image' => ['label' => 'Bild (optional, erscheint rechts)', 'config' => ['maxitems' => 1]],
            ],
        ],
        'jfd_features' => [
            'label' => 'Raster',
            'description' => 'Überschrift, Einleitung und Einträge im Raster – z. B. Werte, Kurse, Tipps, Schritte, Textspalten oder Kontaktangaben.',
            'icon' => 'jfd-ce-values',
            'showitem' => '--palette--;;general, header, bodytext, --palette--;Darstellung;jfdFeatures, tx_jfd_items',
            'columnsOverrides' => [
                'bodytext' => ['label' => 'Einleitung'],
                'tx_jfd_items' => $child(
                    'icon, title, text, label, link',
                    [
                        'icon' => ['label' => 'Symbol (nur Kontaktangaben / Schritte)'],
                        'title' => ['config' => ['required' => true]],
                        'label' => ['label' => 'Link-Text (z. B. „Mitgliedschaft.pdf“)'],
                    ]
                ),
            ],
        ],
        'jfd_teasers' => [
            'label' => 'Teaser-Karten',
            'description' => 'Überschrift, Einleitung, optionaler „Alle ansehen“-Link und verlinkte Karten.',
            'icon' => 'jfd-ce-teasers',
            'showitem' => '--palette--;;general, header, bodytext, tx_jfd_buttons, tx_jfd_items',
            'columnsOverrides' => [
                'bodytext' => ['label' => 'Einleitung'],
                'tx_jfd_buttons' => array_replace_recursive(
                    $child('title, link', ['title' => ['label' => 'Beschriftung', 'config' => ['required' => true]], 'link' => ['config' => ['required' => true]]], ['maxitems' => 1]),
                    ['label' => 'Link „Alle ansehen“ (optional)']
                ),
                'tx_jfd_items' => array_replace_recursive(
                    $child('label, title, text, link', [
                        'label' => ['label' => 'Zielgruppe (klein, über dem Titel)'],
                        'title' => ['config' => ['required' => true]],
                        'link' => ['config' => ['required' => true]],
                    ]),
                    ['label' => 'Karten']
                ),
            ],
        ],
        'jfd_stats' => [
            'label' => 'Kennzahlen',
            'description' => 'Überschrift links, daneben Kennzahlen mit kurzer Erläuterung (dunkles Band).',
            'icon' => 'jfd-ce-stats',
            'showitem' => '--palette--;;general, header, tx_jfd_items',
            'columnsOverrides' => [
                'frame_class' => ['config' => ['default' => 'band-dark']],
                'tx_jfd_items' => array_replace_recursive(
                    $child('title, text', [
                        'title' => ['label' => 'Kennzahl (z. B. „+1 Note“)', 'config' => ['required' => true]],
                        'text' => ['label' => 'Erläuterung'],
                    ]),
                    ['label' => 'Kennzahlen']
                ),
            ],
        ],
        'jfd_cta' => [
            'label' => 'Handlungsaufruf',
            'description' => 'Kasten (hell oder dunkel) oder zentrierter Abschluss mit Überschrift, Text und Buttons, z. B. „Unterstützen Sie unsere Arbeit“.',
            'icon' => 'jfd-ce-cta',
            'showitem' => '--palette--;;general, tx_jfd_style, header, bodytext, tx_jfd_buttons',
            'columnsOverrides' => [
                'header' => ['config' => ['required' => true]],
                'bodytext' => ['label' => 'Text'],
                'tx_jfd_buttons' => $buttons(3),
            ],
        ],
        'jfd_infobox' => [
            'label' => 'Info-Kasten',
            'description' => 'Kasten mit Kopfzeile, Titel, optionalem Foto, Text, Angaben-Liste und Buttons – z. B. „Auf einen Blick“, Spendenkonto, Ansprechperson.',
            'icon' => 'jfd-ce-item',
            'showitem' => '--palette--;;general, tx_jfd_eyebrow, header, image, subheader, bodytext, tx_jfd_items, tx_jfd_buttons',
            'columnsOverrides' => [
                'image' => ['label' => 'Foto (optional, z. B. Ansprechperson)', 'config' => ['maxitems' => 1]],
                'subheader' => ['label' => 'Unterzeile neben dem Foto (z. B. Funktion)'],
                'bodytext' => ['label' => 'Text', 'config' => ['enableRichtext' => true]],
                'tx_jfd_items' => array_replace_recursive(
                    $child('label, title', [
                        'label' => ['label' => 'Bezeichnung (z. B. „Wann“, „IBAN“)', 'config' => ['required' => true]],
                        'title' => ['label' => 'Angabe'],
                    ]),
                    ['label' => 'Angaben']
                ),
                'tx_jfd_buttons' => $buttons(6),
            ],
        ],
        'jfd_quote' => [
            'label' => 'Zitat / Motto',
            'description' => 'Großes, zentriertes Zitat mit Kopfzeile auf dunklem Band.',
            'icon' => 'jfd-ce-quote',
            'showitem' => '--palette--;;general, tx_jfd_eyebrow, bodytext',
            'columnsOverrides' => [
                'frame_class' => ['config' => ['default' => 'band-dark']],
                'bodytext' => ['label' => 'Zitat', 'config' => ['required' => true, 'rows' => 3]],
            ],
        ],
    ];

    $elements['jfd_donation'] = [
        'label' => 'Spenden-Box',
        'description' => 'Zwei Kästen nebeneinander: links Spendenkonto (Angaben-Liste), rechts Online-Spende mit Betrags-Buttons und Spenden-Button.',
        'icon' => 'jfd-ce-donation',
        'showitem' => '
            --palette--;;general,
            --div--;Spendenkonto, tx_jfd_eyebrow, header, tx_jfd_items,
            --div--;Online spenden, tx_jfd_eyebrow2, subheader, bodytext, tx_jfd_tags, tx_jfd_paypal, tx_jfd_buttons',
        'columnsOverrides' => [
            'tx_jfd_eyebrow' => ['label' => 'Kopfzeile links (z. B. „Überweisung“)'],
            'header' => ['label' => 'Titel links (z. B. „Spendenkonto“)'],
            'tx_jfd_items' => array_replace_recursive(
                $child('label, title', [
                    'label' => ['label' => 'Bezeichnung (z. B. „IBAN“)', 'config' => ['required' => true]],
                    'title' => ['label' => 'Angabe'],
                ]),
                ['label' => 'Kontoangaben']
            ),
            'subheader' => ['label' => 'Titel rechts (z. B. „Sicher online spenden“)'],
            'bodytext' => ['label' => 'Text rechts'],
            'tx_jfd_tags' => ['label' => 'Beträge (einer pro Zeile, z. B. „25 €“)'],
            'tx_jfd_buttons' => array_replace_recursive(
                $child('title, link', [
                    'title' => ['label' => 'Beschriftung (z. B. „Mit PayPal spenden“)', 'config' => ['required' => true]],
                    'link' => ['label' => 'Spenden-Link (nur ohne PayPal-ID nötig)'],
                ], ['maxitems' => 1]),
                ['label' => 'Spenden-Button (optional: eigene Beschriftung; ohne PayPal-ID verlinken Button und Beträge hierhin)']
            ),
        ],
    ];

    $elements['jfd_contact'] = [
        'label' => 'Kontakt',
        'description' => 'Links Kontaktangaben mit Symbolen und Bild (z. B. Karte), rechts das Kontaktformular im Kasten.',
        'icon' => 'jfd-ce-contact',
        'showitem' => '--palette--;;general, tx_jfd_items, image, --div--;Formular, subheader, tx_jfd_form',
        'columnsOverrides' => [
            'tx_jfd_items' => array_replace_recursive(
                $child('icon, title, text, label, link', [
                    'icon' => ['label' => 'Symbol'],
                    'title' => ['label' => 'Titel (z. B. „E-Mail“)', 'config' => ['required' => true]],
                    'text' => ['label' => 'Text (z. B. Adresse)'],
                    'label' => ['label' => 'Link-Text (z. B. „info@jfd-ev.de“)'],
                ]),
                ['label' => 'Kontaktangaben']
            ),
            'image' => ['label' => 'Bild unter den Angaben (z. B. Karte / Anfahrt)', 'config' => ['maxitems' => 1]],
            'subheader' => ['label' => 'Überschrift über dem Formular (z. B. „Nachricht senden“)'],
        ],
    ];

    $elements['jfd_textmedia'] = [
        'label' => 'Text & Bild',
        'description' => 'Überschrift, Text und optionaler Link neben einem Bild (4:3) – Bild links oder rechts.',
        'icon' => 'jfd-ce-textmedia',
        'showitem' => '--palette--;;general, header, bodytext, tx_jfd_buttons, image, tx_jfd_imagepos',
        'columnsOverrides' => [
            'bodytext' => ['label' => 'Text', 'config' => ['enableRichtext' => true]],
            'tx_jfd_buttons' => array_replace_recursive(
                $child('title, link', ['title' => ['label' => 'Beschriftung', 'config' => ['required' => true]], 'link' => ['config' => ['required' => true]]], ['maxitems' => 1]),
                ['label' => 'Link unter dem Text (optional, z. B. „Zu den Sprösslingen“)']
            ),
            'image' => ['label' => 'Bild', 'config' => ['maxitems' => 1]],
        ],
    ];

    $elements['jfd_gallery'] = [
        'label' => 'Bildergalerie',
        'description' => 'Überschrift, Einleitung und Bilder im Raster (4:3, abgerundet), z. B. Vereinsheim.',
        'icon' => 'jfd-ce-gallery',
        'showitem' => '--palette--;;general, header, bodytext, image, tx_jfd_columns',
        'columnsOverrides' => [
            'bodytext' => ['label' => 'Einleitung'],
            'image' => ['label' => 'Bilder (Bildunterschrift = Beschreibung des Bildes)'],
        ],
    ];

    $GLOBALS['TCA']['tt_content']['palettes']['jfdFeatures'] = [
        'showitem' => 'tx_jfd_variant, tx_jfd_columns',
    ];

    foreach ($elements as $cType => $element) {
        ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', [
            'label' => $element['label'],
            'description' => $element['description'],
            'value' => $cType,
            'icon' => $element['icon'],
            'group' => 'jfd',
        ]);
        $GLOBALS['TCA']['tt_content']['ctrl']['typeicon_classes'][$cType] = $element['icon'];
        $GLOBALS['TCA']['tt_content']['types'][$cType] = [
            'showitem' => '
                --div--;' . $tabs . ':general,
                    ' . $element['showitem'] . ',
                ' . $commonTabs,
            'columnsOverrides' => $element['columnsOverrides'],
        ];
    }
})();
