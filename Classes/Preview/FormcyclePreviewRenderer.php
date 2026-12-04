<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Preview;

use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

final class FormcyclePreviewRenderer extends StandardContentPreviewRenderer
{
    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $content = '';
        $record = $item->getRecord();
        $row = $this->getDatabaseRow($record);

        if (!isset($row['tx_xmformcycle_form_id'])) {
            $content = $this->translate('preview.databaseFieldMissing');
            return $this->linkEditContent($content, $record);
        }

        if ($row['tx_xmformcycle_display_mode'] == 0 && (!$row['tx_xmformcycle_form_id'] || !is_string($row['tx_xmformcycle_form_id']))) {
            $content = $this->translate('preview.noFormSelected');
            return $this->linkEditContent($content, $record);
        }

        try {
            /** @var FormcycleService $formcycleService */
            $formcycleService = GeneralUtility::makeInstance(FormcycleServiceFactory::class)->createFromPageUid((int)$row['pid']);
        } catch (\Exception) {
            $content = $this->translate('preview.configurationError');
            return $this->linkEditContent($content, $record);
        }

        if ($row['tx_xmformcycle_display_mode'] == 0) {
            try {
                $form = $formcycleService->getForm((int)$row['tx_xmformcycle_form_id']);
            } catch (FormcycleConnectionException) {
                $form = null;
            }
            if ($form === null) {
                $content = sprintf($this->translate('preview.formId'), htmlspecialchars((string)$row['tx_xmformcycle_form_id']));
                return $this->linkEditContent($content, $record);
            }

            if ((string)$form->thumbnail !== '') {
                $content .= '<span class="d-inline-block mb-2" style="background-color:#ededed"><img width="200" alt="Formcycle form preview" src="' . htmlspecialchars((string)$form->thumbnail) . '" /></span><br />';
            }

            $content .= htmlspecialchars($form->title);
        } elseif ($row['tx_xmformcycle_display_mode'] == 1) {
            try {
                $forms = $formcycleService->getAvailableForms();
            } catch (FormcycleConnectionException) {
                $forms = [];
            }

            if ($forms === []) {
                $content = $this->translate('preview.noForms');
                return $this->linkEditContent($content, $record);
            }

            foreach (array_slice($forms, 0, 5) as $form) {
                $content .= '<ul><li>' . htmlspecialchars($form->title) . '</li></ul>';
            }
            if (count($forms) > 5) {
                $content .= '<ul><li>...</li></ul>';
            }
        }

        return $this->linkEditContent($content, $record);
    }

    /**
     * GridColumnItem::getRecord() returns the database row in TYPO3 13 and a record object in TYPO3 14.
     */
    private function translate(string $key): string
    {
        return htmlspecialchars($this->getLanguageService()->sL('LLL:EXT:xm_formcycle/Resources/Private/Language/locallang.xlf:' . $key));
    }

    /**
     * @param array<string, mixed>|RecordInterface $record
     * @return array<string, mixed>
     */
    private function getDatabaseRow(array|RecordInterface $record): array
    {
        if ($record instanceof RecordInterface) {
            return $record->getRawRecord()?->toArray() ?? [];
        }
        return $record;
    }
}
