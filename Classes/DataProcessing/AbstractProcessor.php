<?php

namespace Xima\XmFormcycle\DataProcessing;

use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Dto\IntegrationMode;
use Xima\XmFormcycle\Error\FormcycleConfigurationException;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

abstract class AbstractProcessor implements DataProcessorInterface
{
    protected ElementSettings $settings;

    protected FormcycleService $formcycleService;

    public function __construct(private readonly FormcycleServiceFactory $formcycleServiceFactory)
    {
    }

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ) {
        // construct element settings
        $this->settings = ElementSettings::createFromContentElement($cObj);

        // in list display mode, the form selected via request parameter is shown
        $pageArguments = $cObj->getRequest()->getAttribute('routing');
        $formId = $pageArguments instanceof PageArguments ? $pageArguments->get('xfc_form') : null;

        if ((int)($cObj->data['tx_xmformcycle_display_mode'] ?? 0) === 1 && is_string($formId) && ElementSettings::isValidFormId($formId)) {
            $this->settings->formId = $formId;
        }

        try {
            $this->formcycleService = $this->formcycleServiceFactory->createFromPageUid($cObj->data['pid']);
        } catch (FormcycleConfigurationException $e) {
            return $this->withError($processedData, 'configuration', (int)$e->getCode());
        } catch (FormcycleConnectionException $e) {
            return $this->withError($processedData, 'connection', (int)$e->getCode());
        } catch (\Exception $e) {
            return $this->withError($processedData, 'unknown', (int)$e->getCode());
        }

        // check if integration mode is set
        if ($this->settings->integrationMode === IntegrationMode::Default) {
            $this->settings->integrationMode = $this->formcycleService->getDefaultIntegrationMode();
        }

        // check if concrete processor should be used
        if ($this->settings->integrationMode->forDataProcessing() !== $this->getIntegrationMode()) {
            return $processedData;
        }

        if (!ElementSettings::isValidFormId($this->settings->formId)) {
            return $processedData;
        }

        return $this->subProcess($cObj, $contentObjectConfiguration, $processorConfiguration, $processedData);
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

    abstract protected function getIntegrationMode(): IntegrationMode;

    abstract public function subProcess(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array;
}
