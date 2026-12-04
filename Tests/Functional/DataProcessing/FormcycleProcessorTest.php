<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\DataProcessing;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\DataProcessing\FormcycleProcessor;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class FormcycleProcessorTest extends FunctionalTestCase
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
        $this->writeSiteConfiguration([], ['  defaultIntegrationMode: iframe']);
        self::$formcycleRequests = [];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $routeArguments
     * @return array<string, mixed>
     */
    private function process(array $data, array $routeArguments = []): array
    {
        $request = (new ServerRequest('http://localhost/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        if ($routeArguments !== []) {
            $request = $request->withAttribute('routing', new PageArguments(4, '0', $routeArguments));
        }
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $cObj->start(array_merge([
            'uid' => 1,
            'pid' => 3,
            'tx_xmformcycle_form_id' => '101',
            'tx_xmformcycle_integration_mode' => 1,
            'tx_xmformcycle_display_mode' => 0,
        ], $data), 'tt_content');

        return $this->get(FormcycleProcessor::class)->process($cObj, [], [], []);
    }

    public function testIntegratedModeFetchesFormHtml(): void
    {
        $processedData = $this->process([]);

        self::assertSame('integrated', $processedData['mode']);
        self::assertStringContainsString('data-form-id="101"', $processedData['form']['html']);
    }

    /**
     * @return iterable<string, array{int, string, non-empty-string}>
     */
    public static function modesWithUrlDataProvider(): iterable
    {
        yield 'AJAX (TYPO3)' => [2, 'ajax', '?type=1464705954&formId=101'];
        yield 'AJAX (formcycle)' => [3, 'ajax', 'https://formcycle.example.org/formcycle/form/provide/101?'];
        yield 'iFrame' => [4, 'iframe', 'https://formcycle.example.org/formcycle/form/provide/101?'];
        yield 'default, resolved by site setting' => [0, 'iframe', 'https://formcycle.example.org/formcycle/form/provide/101?'];
    }

    /**
     * @param non-empty-string $urlStart
     */
    #[DataProvider('modesWithUrlDataProvider')]
    public function testModesWithUrlDoNotFetchTheForm(int $integrationMode, string $mode, string $urlStart): void
    {
        $processedData = $this->process(['tx_xmformcycle_integration_mode' => $integrationMode]);

        self::assertSame($mode, $processedData['mode']);
        self::assertStringStartsWith($urlStart, $processedData[$mode]['url']);
        self::assertSame([], self::$formcycleRequests);
    }

    public function testListModeWithoutSelectedForm(): void
    {
        $processedData = $this->process(['tx_xmformcycle_display_mode' => 1, 'tx_xmformcycle_form_id' => '']);

        self::assertSame('list', $processedData['mode']);
        self::assertSame([], self::$formcycleRequests);
    }

    public function testListModeRendersSelectedForm(): void
    {
        $processedData = $this->process(['tx_xmformcycle_display_mode' => 1, 'tx_xmformcycle_form_id' => ''], ['xfc_form' => '102']);

        self::assertSame('integrated', $processedData['mode']);
        self::assertStringContainsString('data-form-id="102"', $processedData['form']['html']);
    }

    public function testListModeIgnoresInvalidFormIdOfRequest(): void
    {
        $processedData = $this->process(['tx_xmformcycle_display_mode' => 1, 'tx_xmformcycle_form_id' => ''], ['xfc_form' => '../plugin']);

        self::assertSame('list', $processedData['mode']);
        self::assertSame([], self::$formcycleRequests);
    }

    public function testSingleModeIgnoresFormIdOfRequest(): void
    {
        $processedData = $this->process([], ['xfc_form' => '102']);

        self::assertStringContainsString('data-form-id="101"', $processedData['form']['html']);
    }

    public function testPageWithoutSiteSetsUnknownError(): void
    {
        $processedData = $this->process(['pid' => 999]);

        self::assertSame('error', $processedData['mode']);
        self::assertSame('unknown', $processedData['error']['type']);
    }

    public function testInvalidFormIdOfElementSetsNoMode(): void
    {
        $processedData = $this->process(['tx_xmformcycle_form_id' => '1/../plugin']);

        self::assertArrayNotHasKey('mode', $processedData);
        self::assertSame([], self::$formcycleRequests);
    }

    public function testUnreachableServerSetsConnectionError(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler']['formcycleMock'] = static fn () => static fn () => Create::promiseFor(new Response(500));

        $processedData = $this->process([]);

        self::assertSame('error', $processedData['mode']);
        self::assertSame(['type' => 'connection', 'code' => 1796470001], $processedData['error']);
    }
}
