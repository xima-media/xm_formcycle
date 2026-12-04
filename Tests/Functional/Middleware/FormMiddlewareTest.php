<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Middleware;

use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class FormMiddlewareTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $coreExtensionsToLoad = [
        'fluid_styled_content',
    ];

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
        $this->setUpFrontendRootPage(1, [
            'constants' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript',
                'EXT:xm_formcycle/Configuration/Sets/Formcycle/constants.typoscript',
            ],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:xm_formcycle/Configuration/Sets/Formcycle/setup.typoscript',
            ],
        ]);
        self::$formcycleRequests = [];
    }

    public function testValidFormIdReturnsFormHtml(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('http://localhost/'))->withQueryParameters(['type' => 1464705954, 'formId' => '101'])
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('<form class="xfc-mock-form" data-form-id="101"', (string)$response->getBody());
        self::assertCount(1, self::$formcycleRequests);
        self::assertStringStartsWith('https://formcycle.example.org/formcycle/form/provide/101?', self::$formcycleRequests[0]);
    }

    public function testUnknownFormReturnsNotFound(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('http://localhost/'))->withQueryParameters(['type' => 1464705954, 'formId' => '999'])
        );

        self::assertSame(404, $response->getStatusCode());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidFormIdDataProvider(): iterable
    {
        yield 'missing' => [''];
        yield 'path traversal' => ['&formId=..%2Fplugin'];
        yield 'query string' => ['&formId=101%3Fname%3DFormListJson'];
        yield 'letters' => ['&formId=abc'];
        yield 'zero' => ['&formId=0'];
        yield 'negative' => ['&formId=-101'];
    }

    #[DataProvider('invalidFormIdDataProvider')]
    public function testInvalidFormIdIsRejectedWithoutRequest(string $formIdQuery): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('http://localhost/?type=1464705954' . $formIdQuery)
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertSame([], self::$formcycleRequests);
    }
}
