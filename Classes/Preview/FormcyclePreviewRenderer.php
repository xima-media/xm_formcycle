<?php

namespace Xima\XmFormcycle\Preview;

use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

class FormcyclePreviewRenderer extends StandardContentPreviewRenderer
{
    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $content = '';
        $row = $item->getRecord();

        //** Compatibility for V14 - when dropping support for V13 rebuild to use object only */
        // @phpstan-ignore-next-line
        if ($row instanceof Record) {
            $rowArray = $row->toArray();
        } else {
            $rowArray = $row;
        }

        if (!isset($rowArray['tx_xmformcycle_form_id'])) {
            $content = 'Database field not found, please update database schema';
            return $this->linkEditContent($content, $row);
        }

        if ($rowArray['tx_xmformcycle_display_mode'] == 0 && (!$rowArray['tx_xmformcycle_form_id'] || !is_string($rowArray['tx_xmformcycle_form_id']))) {
            $content = 'No form selected';
            return $this->linkEditContent($content, $row);
        }

        try {
            /** @var FormcycleService $formcycleService */
            $formcycleService = GeneralUtility::makeInstance(FormcycleServiceFactory::class)->createFromPageUid($rowArray['pid']);
        } catch (\Exception) {
            $content = 'Formcycle extension configuration error';
            return $this->linkEditContent($content, $row);
        }

        if ($rowArray['tx_xmformcycle_display_mode'] == 0) {
            try {
                $formConfiguration = $formcycleService->getAvailableFormConfigurationByFormId($rowArray['tx_xmformcycle_form_id']);
            } catch (\Throwable) {
                $formConfiguration = null;
            }
            if (empty($formConfiguration)) {
                $content = 'Configured form ID: ' . $rowArray['tx_xmformcycle_form_id'];
                return $this->linkEditContent($content, $row);
            }

            if ($formConfiguration['thumbnail'] ?? false) {
                $content .= '<span class="d-inline-block mb-2" style="background-color:#ededed"><img width="200" alt="Formcycle form preview" src="' . $formConfiguration['thumbnail'] . '" /></span><br />';
            }

            if ($formConfiguration['title'] ?? false) {
                $content .= $formConfiguration['title'];
            }
        } elseif ($rowArray['tx_xmformcycle_display_mode'] == 1) {
            try {
                $formConfigurations = $formcycleService->getAvailableForms();
            } catch (\Throwable) {
                $formConfigurations = null;
            }

            if (empty($formConfigurations)) {
                $content = 'No forms found for current configuration';
                return $this->linkEditContent($content, $row);
            }

            foreach (array_slice($formConfigurations, 0, 5) as $formConfiguration) {
                $content .= '<ul><li>' . $formConfiguration['title'] . '</li></ul>';
            }
            if (count($formConfigurations) > 5) {
                $content .= '<ul><li>...</li></ul>';
            }
        }

        return $this->linkEditContent($content, $row);
    }
}
