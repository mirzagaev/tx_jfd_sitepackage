<?php

declare(strict_types=1);

/**
 * Frontend Content Security Policy: Freigaben für den PayPal-Spendenbutton (Donate SDK).
 *
 * Achtung: Hat die Site eine config/sites/<site>/csp.yaml mit "inheritDefault: false",
 * werden diese Mutationen ignoriert – dann die Domains dort eintragen.
 */

use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Mutation;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationCollection;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationMode;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Scope;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\UriValue;
use TYPO3\CMS\Core\Type\Map;

return Map::fromEntries([
    Scope::frontend(),
    new MutationCollection(
        new Mutation(
            MutationMode::Extend,
            Directive::ScriptSrc,
            new UriValue('https://www.paypalobjects.com'),
            new UriValue('https://*.paypal.com'),
        ),
        new Mutation(
            MutationMode::Extend,
            Directive::FrameSrc,
            new UriValue('https://*.paypal.com'),
        ),
        new Mutation(
            MutationMode::Extend,
            Directive::ImgSrc,
            new UriValue('https://www.paypalobjects.com'),
            new UriValue('https://*.paypalobjects.com'),
            new UriValue('https://*.paypal.com'),
        ),
        new Mutation(
            MutationMode::Extend,
            Directive::ConnectSrc,
            new UriValue('https://*.paypal.com'),
        ),
    ),
]);
