<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class ImportFormsCommandTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/xm_formcycle',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockFormcycleServer();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/forms.csv');

        $siteDirectory = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($siteDirectory);
        GeneralUtility::writeFile($siteDirectory . '/config.yaml', implode("\n", [
            'rootPageId: 1',
            'base: /',
            'dependencies:',
            '  - xima/xm-formcycle',
            'languages:',
            '  - { languageId: 0, title: English, locale: en_US, base: / }',
        ]));
        GeneralUtility::writeFile($siteDirectory . '/settings.yaml', implode("\n", [
            'formcycle:',
            '  url: https://formcycle.example.org/formcycle/',
            '  clientId: ' . FormcycleMock::CLIENT_ID,
            '  storagePid: 2',
        ]));
    }

    public function testImportCreatesUpdatesAndDeletesForms(): void
    {
        // Same backend user as vendor/bin/typo3 provides
        Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);

        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('formcycle:import-forms'));
        $commandTester->execute([]);

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertMatchesRegularExpression('/new: 2\s+updated: 1\s+deleted: 1/', $commandTester->getDisplay());

        $rows = $this->get(ConnectionPool::class)->getConnectionForTable('tx_xmformcycle_domain_model_form')
            ->select(['uid', 'pid', 'id', 'title'], 'tx_xmformcycle_domain_model_form', [], [], ['id' => 'ASC'])
            ->fetchAllAssociative();

        self::assertSame(
            [
                [101, 2, 'Contact'],
                [102, 2, 'Newsletter'],
                [103, 2, 'Application'],
            ],
            array_map(static fn (array $row): array => [(int)$row['id'], (int)$row['pid'], $row['title']], $rows)
        );
        self::assertSame(1, (int)$rows[0]['uid'], 'Existing form is updated in place');
    }
}
