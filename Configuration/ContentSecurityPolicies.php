<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Mutation;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationCollection;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\MutationMode;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Scope;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\SourceKeyword;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\SourceScheme;
use TYPO3\CMS\Core\Type\Map;

// formcycle forms bring inline scripts and styles. Browsers ignore 'unsafe-inline' next to a nonce or 'strict-dynamic',
// so these are removed from the directives, while sources of other extensions are kept.
return Map::fromEntries([
    Scope::frontend(),

    new MutationCollection(
        new Mutation(
            MutationMode::Extend,
            Directive::ScriptSrc,
            SourceKeyword::self,
            SourceKeyword::unsafeInline
        ),
        new Mutation(
            MutationMode::Reduce,
            Directive::ScriptSrc,
            SourceKeyword::nonceProxy,
            SourceKeyword::strictDynamic
        ),
        new Mutation(
            MutationMode::Extend,
            Directive::StyleSrcElem,
            SourceKeyword::self,
            SourceKeyword::unsafeInline
        ),
        new Mutation(
            MutationMode::Reduce,
            Directive::StyleSrcElem,
            SourceKeyword::nonceProxy
        ),
        new Mutation(
            MutationMode::Extend,
            Directive::FontSrc,
            SourceScheme::data
        )
    ),
]);
