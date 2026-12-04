<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional\Frontend;

use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

final class ContentSecurityPolicyTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $coreExtensionsToLoad = [
        'fluid_styled_content',
    ];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/xm_formcycle/Tests/Functional/Fixtures/Extensions/csp_fixture',
        'typo3conf/ext/xm_formcycle',
    ];

    protected array $configurationToUseInTestInstance = [
        'HTTP' => ['handler' => ['formcycleMock' => [self::class, 'formcycleMockMiddleware']]],
        'SYS' => [
            'features' => ['security.frontend.enforceContentSecurityPolicy' => true],
            'caching' => ['cacheConfigurations' => ['pages' => ['backend' => Typo3DatabaseBackend::class]]],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/content.csv');
        $this->writeSiteConfiguration();
        $this->get(CacheManager::class)->getCache('pages')->flush();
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

    public function testPolicyOfOtherExtensionsIsExtended(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'));
        $directives = $this->parsePolicy($response->getHeaderLine('Content-Security-Policy'));

        self::assertContains('https://scripts.example.org', $directives['script-src'] ?? []);
        self::assertContains("'unsafe-inline'", $directives['script-src'] ?? []);
        self::assertContains('https://styles.example.org', $directives['style-src-elem'] ?? []);
        self::assertContains("'unsafe-inline'", $directives['style-src-elem'] ?? []);
        self::assertContains('https://formcycle.example.org/formcycle/', $directives['style-src-elem'] ?? []);
    }

    public function testNonceAndStrictDynamicDoNotDisableUnsafeInline(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'));
        $directives = $this->parsePolicy($response->getHeaderLine('Content-Security-Policy'));

        self::assertNotEmpty($directives['script-src'] ?? []);
        self::assertNotContains("'strict-dynamic'", $directives['script-src'], 'browsers ignore unsafe-inline next to strict-dynamic');
        foreach (['script-src', 'style-src-elem'] as $directive) {
            foreach ($directives[$directive] ?? [] as $source) {
                self::assertStringStartsNotWith("'nonce-", $source, $directive . ' must not contain a nonce, browsers ignore unsafe-inline then');
            }
        }
    }

    public function testCachedPageKeepsRelaxedPolicy(): void
    {
        foreach (['generated', 'cached'] as $run) {
            $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/single'));
            $directives = $this->parsePolicy($response->getHeaderLine('Content-Security-Policy'));

            self::assertContains("'unsafe-inline'", $directives['script-src'] ?? [], $run . ' page');
        }
    }

    public function testPageWithoutFormKeepsSitePolicy(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/'));
        $directives = $this->parsePolicy($response->getHeaderLine('Content-Security-Policy'));

        self::assertNotEmpty($directives['script-src'] ?? []);
        self::assertNotContains("'unsafe-inline'", $directives['script-src']);
        self::assertStringNotContainsString('formcycle.example.org', $response->getHeaderLine('Content-Security-Policy'));
    }

    public function testIframeModeOnlyAllowsFormcycleFrames(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/iframe'));
        $directives = $this->parsePolicy($response->getHeaderLine('Content-Security-Policy'));

        self::assertContains('https://formcycle.example.org/formcycle/', $directives['frame-src'] ?? []);
        self::assertNotContains("'unsafe-inline'", $directives['script-src'] ?? []);
        self::assertNotContains("'unsafe-inline'", $directives['style-src-elem'] ?? []);
    }

    /**
     * @return array<string, string[]>
     */
    private function parsePolicy(string $header): array
    {
        $directives = [];
        foreach (array_filter(array_map(trim(...), explode(';', $header))) as $directive) {
            $parts = explode(' ', $directive);
            $directives[array_shift($parts)] = $parts;
        }
        return $directives;
    }
}
