<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\ContentSecurityPolicy;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use Xima\XmFormcycle\Dto\IntegrationMode;

/**
 * Integration modes of the formcycle elements rendered in the current request, so the frontend policy is only
 * relaxed on pages that show a form.
 *
 * TYPO3 14 prepares the policy of a newly generated page before uncached elements render, TYPO3 13 and cached pages
 * afterwards. So the cached part of the content element (USER) and the uncached data processor both register.
 */
final class RenderedIntegrationModes
{
    /**
     * @var array<int, IntegrationMode>
     */
    private array $modes = [];

    public function add(IntegrationMode $mode): void
    {
        $this->modes[$mode->value] = $mode;
    }

    public function contains(IntegrationMode ...$modes): bool
    {
        foreach ($modes as $mode) {
            if (isset($this->modes[$mode->value])) {
                return true;
            }
        }
        return false;
    }

    /**
     * USER function of tt_content.formcycle, renders nothing
     *
     * @param array<string, mixed> $conf
     */
    #[AsAllowedCallable]
    public function addContentElement(string $content, array $conf, ServerRequestInterface $request): string
    {
        $contentObject = $request->getAttribute('currentContentObject');
        $mode = IntegrationMode::fromDatabase($contentObject instanceof ContentObjectRenderer ? $contentObject->data['tx_xmformcycle_integration_mode'] ?? 0 : 0);

        if ($mode === IntegrationMode::Default) {
            $site = $request->getAttribute('site');
            $mode = IntegrationMode::fromSiteSettings($site instanceof Site ? $site->getSettings()->get('formcycle.defaultIntegrationMode') : null);
        }
        $this->add($mode);

        return '';
    }
}
