<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Frontend;

use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class ContentElementRenderingTest extends FunctionalTestCase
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
        $this->writeSiteConfiguration([
            'imports:',
            '  - { resource: "EXT:xm_formcycle/Configuration/Sets/Formcycle/route-enhancers.yaml" }',
        ], [
            '  detailPid: 4',
        ]);
        $this->setUpFrontendRootPage(1, [
            'constants' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript',
                'EXT:xm_formcycle/Configuration/TypoScript/constants.typoscript',
            ],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:xm_formcycle/Configuration/TypoScript/setup.typoscript',
                'EXT:xm_formcycle/Tests/Functional/Frontend/Fixtures/page.typoscript',
            ],
        ]);
    }

    public function testIntegrationModeObjectsKeepTheirTypoScriptPaths(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'))->getBody();

        self::assertStringContainsString('<div class="custom-integrated-template"><form class="xfc-mock-form" data-form-id="101"', $html);
    }

    public function testListModeRendersFormsOfStoragePage(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/list'))->getBody();

        self::assertStringContainsString('href="/list/101"', $html);
        self::assertStringContainsString('href="/list/102"', $html);
        self::assertStringNotContainsString('data-form-id="101"', $html);
    }

    public function testListModeRendersSelectedForm(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/list/102'))->getBody();

        self::assertStringContainsString('<form class="xfc-mock-form" data-form-id="102"', $html);
        self::assertStringNotContainsString('href="/list/101"', $html);
    }

    public function testSelectedFormDoesNotReplaceFormOfSingleFormElements(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/list/102'))->getBody();

        self::assertStringContainsString('<form class="xfc-mock-form" data-form-id="103"', $html);
    }
}
