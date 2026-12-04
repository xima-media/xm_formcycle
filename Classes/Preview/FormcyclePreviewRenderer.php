<?php

namespace Xima\XmFormcycle\Preview;

use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

class FormcyclePreviewRenderer extends StandardContentPreviewRenderer
{
    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $content = '';
        $record = $item->getRecord();
        $row = $this->getDatabaseRow($record);

        if (!isset($row['tx_xmformcycle_form_id'])) {
            $content = 'Database field not found, please update database schema';
            return $this->linkEditContent($content, $record);
        }

        if ($row['tx_xmformcycle_display_mode'] == 0 && (!$row['tx_xmformcycle_form_id'] || !is_string($row['tx_xmformcycle_form_id']))) {
            $content = 'No form selected';
            return $this->linkEditContent($content, $record);
        }

        try {
            /** @var FormcycleService $formcycleService */
            $formcycleService = GeneralUtility::makeInstance(FormcycleServiceFactory::class)->createFromPageUid($row['pid']);
        } catch (\Exception) {
            $content = 'Formcycle extension configuration error';
            return $this->linkEditContent($content, $record);
        }

        if ($row['tx_xmformcycle_display_mode'] == 0) {
            try {
                $formConfiguration = $formcycleService->getAvailableFormConfigurationByFormId($row['tx_xmformcycle_form_id']);
            } catch (\Throwable) {
                $formConfiguration = null;
            }
            if (empty($formConfiguration)) {
                $content = 'Configured form ID: ' . $row['tx_xmformcycle_form_id'];
                return $this->linkEditContent($content, $record);
            }

            if ($formConfiguration['thumbnail'] ?? false) {
                $content .= '<span class="d-inline-block mb-2" style="background-color:#ededed"><img width="200" alt="Formcycle form preview" src="' . $formConfiguration['thumbnail'] . '" /></span><br />';
            }

            if ($formConfiguration['title'] ?? false) {
                $content .= $formConfiguration['title'];
            }
        } elseif ($row['tx_xmformcycle_display_mode'] == 1) {
            try {
                $formConfigurations = $formcycleService->getAvailableForms();
            } catch (\Throwable) {
                $formConfigurations = null;
            }

            if (empty($formConfigurations)) {
                $content = 'No forms found for current configuration';
                return $this->linkEditContent($content, $record);
            }

            foreach (array_slice($formConfigurations, 0, 5) as $formConfiguration) {
                $content .= '<ul><li>' . $formConfiguration['title'] . '</li></ul>';
            }
            if (count($formConfigurations) > 5) {
                $content .= '<ul><li>...</li></ul>';
            }
        }

        return $this->linkEditContent($content, $record);
    }

    /**
     * GridColumnItem::getRecord() returns the database row in TYPO3 13 and a record object in TYPO3 14.
     */
    private function getDatabaseRow(array|RecordInterface $record): array
    {
        if ($record instanceof RecordInterface) {
            return $record->getRawRecord()?->toArray() ?? [];
        }
        return $record;
    }
}
