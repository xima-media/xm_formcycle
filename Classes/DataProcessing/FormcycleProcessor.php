<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\DataProcessing;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use Xima\XmFormcycle\ContentSecurityPolicy\RenderedIntegrationModes;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Dto\IntegrationMode;
use Xima\XmFormcycle\Error\FormcycleConfigurationException;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

/**
 * Resolves the integration mode of a formcycle content element and assigns "mode" plus the data the template
 * needs for it: "list", "integrated" (form.html), "ajax" (ajax.url), "iframe" (iframe.url) or "error" (error).
 * Without "mode" the form could not be determined.
 */
final readonly class FormcycleProcessor implements DataProcessorInterface
{
    public function __construct(
        private FormcycleServiceFactory $formcycleServiceFactory,
        private PageRenderer $pageRenderer,
        private RenderedIntegrationModes $renderedIntegrationModes,
    ) {
    }

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $settings = ElementSettings::createFromContentElement($cObj);

        if ((int)($cObj->data['tx_xmformcycle_display_mode'] ?? 0) === 1) {
            $selectedFormId = $this->getSelectedFormId($cObj->getRequest());
            if ($selectedFormId === '') {
                $processedData['mode'] = 'list';
                return $processedData;
            }
            $settings->formId = $selectedFormId;
        }

        try {
            $formcycleService = $this->formcycleServiceFactory->createFromPageUid((int)$cObj->data['pid']);
        } catch (FormcycleConfigurationException $e) {
            return $this->withError($processedData, 'configuration', (int)$e->getCode());
        } catch (\Exception $e) {
            return $this->withError($processedData, 'unknown', (int)$e->getCode());
        }

        if (!ElementSettings::isValidFormId($settings->formId)) {
            return $processedData;
        }

        if ($settings->integrationMode === IntegrationMode::Default) {
            $settings->integrationMode = $formcycleService->getDefaultIntegrationMode();
        }
        $this->renderedIntegrationModes->add($settings->integrationMode);

        return match ($settings->integrationMode) {
            IntegrationMode::AjaxTypo3, IntegrationMode::AjaxFormcycle => $this->processAjax($settings, $formcycleService, $processedData),
            IntegrationMode::Iframe => $this->processIframe($settings, $formcycleService, $processedData),
            default => $this->processIntegrated($settings, $formcycleService, $processedData),
        };
    }

    /**
     * Form selected in list display mode via request argument, empty if none or invalid
     */
    private function getSelectedFormId(ServerRequestInterface $request): string
    {
        $pageArguments = $request->getAttribute('routing');
        $formId = $pageArguments instanceof PageArguments ? $pageArguments->get('xfc_form') : null;

        return is_string($formId) && ElementSettings::isValidFormId($formId) ? $formId : '';
    }

    /**
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    private function processIntegrated(ElementSettings $settings, FormcycleService $formcycleService, array $processedData): array
    {
        if ($settings->loadFormcycleJquery) {
            $this->pageRenderer->addJsFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/jquery.min.js');
        }
        if ($settings->loadFormcycleJqueryUi) {
            $this->pageRenderer->addJsFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/jquery-ui.min.js');
            $this->pageRenderer->addCssFile('EXT:xm_formcycle/Resources/Public/Css/Frontend/jquery-ui.min.css');
        }

        try {
            $html = $formcycleService->getFormHtml($settings);
        } catch (FormcycleConnectionException $e) {
            return $this->withError($processedData, 'connection', (int)$e->getCode());
        }

        $processedData['mode'] = 'integrated';
        $processedData['form'] = ['html' => $html];

        return $processedData;
    }

    /**
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    private function processAjax(ElementSettings $settings, FormcycleService $formcycleService, array $processedData): array
    {
        if ($settings->loadFormcycleJquery) {
            $this->pageRenderer->addJsFooterFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/jquery.min.js');
        }
        if ($settings->loadFormcycleJqueryUi) {
            $this->pageRenderer->addJsFooterFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/jquery-ui.min.js');
            $this->pageRenderer->addCssFile('EXT:xm_formcycle/Resources/Public/Css/Frontend/jquery-ui.min.css');
        }
        $this->pageRenderer->addJsFooterFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/FormcycleAjax.js');

        $processedData['mode'] = 'ajax';
        $processedData['ajax'] = ['url' => $formcycleService->getAjaxUrl($settings)];

        return $processedData;
    }

    /**
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    private function processIframe(ElementSettings $settings, FormcycleService $formcycleService, array $processedData): array
    {
        $this->pageRenderer->addJsFooterFile('EXT:xm_formcycle/Resources/Public/JavaScript/Frontend/FormcycleIframe.js');

        $processedData['mode'] = 'iframe';
        $processedData['iframe'] = ['url' => $formcycleService->getIframeUrl($settings)];

        return $processedData;
    }

    /**
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    private function withError(array $processedData, string $type, int $code): array
    {
        $processedData['mode'] = 'error';
        $processedData['error'] = ['type' => $type, 'code' => $code];

        return $processedData;
    }
}
