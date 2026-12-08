<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Dto;

use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

final class ElementSettings
{
    public int $successPid = 0;

    public int $errorPid = 0;

    public string $formId = '';

    public IntegrationMode $integrationMode = IntegrationMode::Default;

    public bool $loadFormcycleJquery = true;

    public bool $loadFormcycleJqueryUi = true;

    public string $additionalParameters = '';

    public string $language = '';

    // the router takes the language as ID, a locale string would resolve to the default language
    public int $languageId = 0;

    public static function isValidFormId(string $formId): bool
    {
        return MathUtility::canBeInterpretedAsInteger($formId) && (int)$formId > 0;
    }

    public static function createFromContentElement(
        ContentObjectRenderer $cObj,
    ): self {
        $settings = new self();
        $settings->formId = (string)($cObj->data['tx_xmformcycle_form_id'] ?? '');

        $language = $cObj->getRequest()->getAttribute('language');
        if ($language instanceof SiteLanguage) {
            $settings->language = (string)$language->getLocale();
            $settings->languageId = $language->getLanguageId();
        }

        $settings->successPid = (int)($cObj->data['tx_xmformcycle_redirect_success'] ?? 0);
        $settings->errorPid = (int)($cObj->data['tx_xmformcycle_redirect_error'] ?? 0);
        $settings->loadFormcycleJquery = (bool)($cObj->data['tx_xmformcycle_is_jquery'] ?? 1);
        $settings->loadFormcycleJqueryUi = (bool)($cObj->data['tx_xmformcycle_is_jquery_ui'] ?? 1);
        $settings->additionalParameters = (string)($cObj->data['tx_xmformcycle_additional_params'] ?? '');
        $settings->integrationMode = IntegrationMode::fromDatabase($cObj->data['tx_xmformcycle_integration_mode'] ?? 0);

        return $settings;
    }
}
