<?php

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

$icons = [];
foreach (['hero', 'values', 'teasers', 'stats', 'cta', 'item', 'quote', 'donation', 'contact', 'textmedia', 'gallery'] as $name) {
    $icons['jfd-ce-' . $name] = [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:jfd_sitepackage/Resources/Public/Icons/ContentElements/' . $name . '.svg',
    ];
}

return $icons;
