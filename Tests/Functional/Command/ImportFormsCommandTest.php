<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Command;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class ImportFormsCommandTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/xm_formcycle',
    ];

    protected array $configurationToUseInTestInstance = [
        'HTTP' => ['handler' => ['formcycleMock' => [self::class, 'formcycleMockMiddleware']]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/forms.csv');
        $this->writeSiteConfiguration();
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

    public function testImportKeepsValuesTheServerDoesNotSend(): void
    {
        Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler']['formcycleMock'] = static fn () => static fn () => Create::promiseFor(new Response(200, [], '[{"id": 101, "title": "Contact"}]'));

        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('formcycle:import-forms'));
        $commandTester->execute([]);

        $row = $this->get(ConnectionPool::class)->getConnectionForTable('tx_xmformcycle_domain_model_form')
            ->select(['title', 'url', 'form_id', 'online'], 'tx_xmformcycle_domain_model_form', ['uid' => 1])
            ->fetchAssociative();
        self::assertSame(['Contact', 'https://forms.example.org/contact', 1101, 0], [$row['title'] ?? null, $row['url'] ?? null, (int)($row['form_id'] ?? 0), (int)($row['online'] ?? -1)]);
    }
}
