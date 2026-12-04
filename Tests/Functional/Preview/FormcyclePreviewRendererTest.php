<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Preview;

use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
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

    public function testListPreviewWithLessThanFiveForms(): void
    {
        $item = $this->createMock(GridColumnItem::class);
        $item->method('getRecord')->willReturn([
            'uid' => 2,
            'pid' => 4,
            'tx_xmformcycle_form_id' => '',
            'tx_xmformcycle_display_mode' => 1,
        ]);

        $content = $this->get(FormcyclePreviewRenderer::class)->renderPageModulePreviewContent($item);

        self::assertSame('<ul><li>Contact</li></ul><ul><li>Newsletter</li></ul>', $content);
    }
}
