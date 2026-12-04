<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Frontend;

use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class TemplateOverrideTest extends FunctionalTestCase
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
                'EXT:xm_formcycle/Tests/Functional/Frontend/Fixtures/page.typoscript',
                'EXT:xm_formcycle/Tests/Functional/Frontend/Fixtures/template-override.typoscript',
            ],
        ]);
    }

    public function testTemplateRootPathOfContentObjectCanBeExtended(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'))->getBody();

        self::assertStringContainsString('<div class="custom-template" data-mode="integrated"><form class="xfc-mock-form" data-form-id="101"', $html);
    }
}
