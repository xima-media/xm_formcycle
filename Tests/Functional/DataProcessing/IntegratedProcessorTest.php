<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\DataProcessing;

use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\DataProcessing\IntegratedProcessor;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class IntegratedProcessorTest extends FunctionalTestCase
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
    }

    public function testProcessesRequestWithoutPageArguments(): void
    {
        $request = (new ServerRequest('http://localhost/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start([
            'uid' => 1,
            'pid' => 3,
            'tx_xmformcycle_form_id' => '101',
            'tx_xmformcycle_integration_mode' => 1,
            'tx_xmformcycle_display_mode' => 0,
        ], 'tt_content');

        $processedData = $this->get(IntegratedProcessor::class)->process($cObj, [], [], []);

        self::assertStringContainsString('data-form-id="101"', $processedData['form']['html']);
    }

    public function testIgnoresInvalidFormIdOfRequest(): void
    {
        self::$formcycleRequests = [];
        $request = (new ServerRequest('http://localhost/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('routing', new PageArguments(4, '0', ['xfc_form' => '../plugin']));
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start([
            'uid' => 2,
            'pid' => 4,
            'tx_xmformcycle_form_id' => '',
            'tx_xmformcycle_integration_mode' => 1,
            'tx_xmformcycle_display_mode' => 1,
        ], 'tt_content');

        $processedData = $this->get(IntegratedProcessor::class)->process($cObj, [], [], []);

        self::assertArrayNotHasKey('form', $processedData);
        self::assertSame([], self::$formcycleRequests);
    }

    public function testPageWithoutSiteSetsUnknownError(): void
    {
        $request = (new ServerRequest('http://localhost/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start([
            'uid' => 1,
            'pid' => 999,
            'tx_xmformcycle_form_id' => '101',
            'tx_xmformcycle_integration_mode' => 1,
            'tx_xmformcycle_display_mode' => 0,
        ], 'tt_content');

        $processedData = $this->get(IntegratedProcessor::class)->process($cObj, [], [], []);

        self::assertSame('error', $processedData['mode']);
        self::assertSame('unknown', $processedData['error']['type']);
    }
}
