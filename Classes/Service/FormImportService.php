<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Service;

use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;
use Xima\XmFormcycle\Dto\Form;
use Xima\XmFormcycle\Error\FormcycleConnectionException;

final readonly class FormImportService
{
    const TABLE_NAME = 'tx_xmformcycle_domain_model_form';

    public function __construct(private FormcycleServiceFactory $formcycleServiceFactory, private ConnectionPool $connectionPool, private SiteFinder $siteFinder)
    {
    }

    /**
     * @return array<string, array{success: bool, errors: array<int|string, mixed>, new: int, updated: int, deleted: int}> import result per site identifier
     */
    public function import(): array
    {
        $sites = $this->siteFinder->getAllSites();

        $returnInfo = [];
        foreach ($sites as $site) {
            // set 'xima/xm-formcycle' must be included, otherwise the site does not have the required settings
            if (in_array('xima/xm-formcycle', $site->getSets())) {
                $returnInfo[$site->getIdentifier()] = $this->importForSite($site);
            }
        }

        return $returnInfo;
    }

    /**
     * @return array{success: bool, errors: array<int|string, mixed>, new: int, updated: int, deleted: int}
     */
    public function importForSite(Site $site): array
    {
        $importInfo = [
            'success' => true,
            'errors' => [],
            'new' => 0,
            'updated' => 0,
            'deleted' => 0,
        ];
        $formcycleService = $this->formcycleServiceFactory->createFromSite($site);
        try {
            $formsToImport = $formcycleService->loadAvailableFormsFromRemoteServer();
        } catch (FormcycleConnectionException $e) {
            $importInfo['success'] = false;
            $importInfo['errors'][] = $e->getMessage();
            return $importInfo;
        }

        $storagePid = $site->getSettings()->get('formcycle.storagePid') ?? false;

        if (!$storagePid) {
            $importInfo['success'] = false;
            $importInfo['errors'][] = 'No storagePid defined for site "' . $site->getIdentifier() . '"';
            return $importInfo;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_NAME);
        $existingFormRows = $queryBuilder->select('*')
        ->from(self::TABLE_NAME)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($storagePid, ParameterType::INTEGER))
            )
            ->executeQuery();

        // compare forms to import with existing
        $formsToDeleteCmd = [];
        $existingFormUidMapping = [];
        $idsToImport = array_map(static fn (Form $form): int => $form->id, $formsToImport);
        while ($existingForm = $existingFormRows->fetchAssociative()) {
            if (in_array((int)$existingForm['id'], $idsToImport, true)) {
                $existingFormUidMapping[(int)$existingForm['id']] = $existingForm['uid'];
                continue;
            }
            $formsToDeleteCmd[self::TABLE_NAME][$existingForm['uid']]['delete'] = 1;
            $importInfo['deleted']++;
        }

        // delete existing forms that are not available in import-data (anymore)
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], $formsToDeleteCmd);
        $dataHandler->process_cmdmap();
        if ($dataHandler->errorLog !== []) {
            $importInfo['success'] = false;
            $importInfo['errors'] = $dataHandler->errorLog;
        }

        // import new forms and update existing ones
        $data = [];
        foreach ($formsToImport as $form) {
            if ($existingFormUidMapping[$form->id] ?? false) {
                $uid = $existingFormUidMapping[$form->id];
                $importInfo['updated']++;
            } else {
                $uid = StringUtility::getUniqueId('NEW');
                $importInfo['new']++;
            }
            // values the formcycle server doesn't send keep what editors entered
            $record = array_filter($form->toRecord(), static fn (int|string $value): bool => $value !== '');
            $data[self::TABLE_NAME][$uid] = [...$record, 'pid' => $storagePid];
        }
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();

        if ($dataHandler->errorLog !== []) {
            $importInfo['success'] = false;
            $importInfo['errors'] = array_merge($importInfo['errors'], $dataHandler->errorLog);
        }

        return $importInfo;
    }
}
