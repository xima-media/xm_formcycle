<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\ContentSecurityPolicy\EventListener;

use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Event\PolicyMutatedEvent;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\SourceKeyword;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\SourceScheme;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\UriValue;
use Xima\XmFormcycle\ContentSecurityPolicy\RenderedIntegrationModes;
use Xima\XmFormcycle\Dto\IntegrationMode;

/**
 * Relaxes the frontend policy only for the integration modes rendered on the current page:
 * iFrame needs the formcycle server as frame source. Integrated and AJAX forms are formcycle HTML with inline
 * scripts and styles, which need 'unsafe-inline'; browsers ignore it next to a nonce or 'strict-dynamic', so these
 * are removed from the two directives.
 */
final readonly class FrontendListener
{
    public function __construct(private RenderedIntegrationModes $renderedIntegrationModes)
    {
    }

    public function __invoke(PolicyMutatedEvent $event): void
    {
        if ($event->scope->type->isBackend()) {
            return;
        }

        $formcycleUrl = (string)($event->scope->site?->getSettings()->get('formcycle.url') ?? '');
        if ($formcycleUrl === '') {
            return;
        }
        $formcycleUri = new UriValue($formcycleUrl);
        $policy = $event->getCurrentPolicy();

        if ($this->renderedIntegrationModes->contains(IntegrationMode::Iframe)) {
            $policy = $policy->extend(Directive::FrameSrc, $formcycleUri);
        }

        if ($this->renderedIntegrationModes->contains(IntegrationMode::Integrated, IntegrationMode::AjaxTypo3, IntegrationMode::AjaxFormcycle)) {
            $policy = $policy
                ->extend(Directive::ConnectSrc, $formcycleUri)
                ->extend(Directive::ScriptSrc, SourceKeyword::self, SourceKeyword::unsafeInline)
                ->reduce(Directive::ScriptSrc, SourceKeyword::nonceProxy, SourceKeyword::strictDynamic)
                ->extend(Directive::StyleSrc, $formcycleUri)
                ->extend(Directive::StyleSrcElem, SourceKeyword::self, SourceKeyword::unsafeInline, $formcycleUri)
                ->reduce(Directive::StyleSrcElem, SourceKeyword::nonceProxy)
                ->extend(Directive::FontSrc, $formcycleUri, SourceScheme::data);
        }

        $event->setCurrentPolicy($policy);
    }
}
