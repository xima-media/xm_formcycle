<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Frontend;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class ErrorRenderingTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $coreExtensionsToLoad = [
        'fluid_styled_content',
    ];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/xm_formcycle',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/content.csv');
        $this->writeSiteConfiguration([
            'imports:',
            '  - { resource: "EXT:xm_formcycle/Configuration/Sets/Formcycle/route-enhancers.yaml" }',
        ]);
        GeneralUtility::writeFile(Environment::getConfigPath() . '/sites/main/settings.yaml', "formcycle:\n  url: ''\n");
        $this->setUpFrontendRootPage(1, [
            'constants' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript',
                'EXT:xm_formcycle/Configuration/Sets/Formcycle/constants.typoscript',
            ],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:xm_formcycle/Configuration/Sets/Formcycle/setup.typoscript',
                'EXT:xm_formcycle/Tests/Functional/Frontend/Fixtures/page.typoscript',
            ],
        ]);
    }

    public function testRendersConfigurationErrorOfSite(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'))->getBody();

        self::assertStringContainsString('<strong>Configuration error</strong>', $html);
        self::assertStringContainsString('formcycle.url&quot; is missing or invalid', $html);
    }
}
