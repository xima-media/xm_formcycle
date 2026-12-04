<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Preview;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Preview\FormcyclePreviewRenderer;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class FormcyclePreviewRendererTest extends FunctionalTestCase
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
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/content.csv');
        $this->writeSiteConfiguration();
        // editor without content edit permission, so the preview is not wrapped in an edit link
        $this->setUpBackendUser(1);
    }

    public function testSinglePreviewShowsFormTitle(): void
    {
        $content = $this->get(FormcyclePreviewRenderer::class)->renderPageModulePreviewContent($this->createGridColumnItem(1));

        self::assertStringEndsWith('Contact', $content);
    }

    public function testListPreviewWithLessThanFiveForms(): void
    {
        $content = $this->get(FormcyclePreviewRenderer::class)->renderPageModulePreviewContent($this->createGridColumnItem(2));

        self::assertSame('<ul><li>Contact</li></ul><ul><li>Newsletter</li></ul>', $content);
    }

    private function createGridColumnItem(int $uid): GridColumnItem
    {
        $row = BackendUtility::getRecord('tt_content', $uid) ?? [];
        // TYPO3 13 passes the database row to preview renderers, TYPO3 14 a record object
        $record = (new Typo3Version())->getMajorVersion() >= 14
            ? $this->get(RecordFactory::class)->createFromDatabaseRow('tt_content', $row)
            : $row;

        $item = $this->createMock(GridColumnItem::class);
        $item->method('getRecord')->willReturn($record);
        return $item;
    }
}
