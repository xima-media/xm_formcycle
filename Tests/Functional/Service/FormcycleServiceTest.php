<?php

namespace Xima\XmFormcycle\Tests\Functional\Service;

use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Settings\Settings;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Service\FormcycleService;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;
use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;
use Xima\XmFormcycle\Tests\Functional\FormcycleMockTrait;

class FormcycleServiceTest extends FunctionalTestCase
{
    use FormcycleMockTrait;

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/xm_formcycle',
    ];

    protected array $configurationToUseInTestInstance = [
        'HTTP' => ['handler' => ['formcycleMock' => [self::class, 'formcycleMockMiddleware']]],
    ];

    private FormcycleService $subject;

    public function setUp(): void
    {
        parent::setUp();

        $cache = $this->createMock(FrontendInterface::class);

        $site = $this->createMock(Site::class);
        $site->method('getSettings')->willReturn(
            SiteSettings::create(new Settings([
                'formcycle.clientId' => FormcycleMock::CLIENT_ID,
                'formcycle.url' => 'https://formcycle.example.org/formcycle/',
                'formcycle.defaultIntegrationMode' => 'integrated',
            ]))
        );

        $factory = new FormcycleServiceFactory($cache, $this->get(ConnectionPool::class));

        $this->subject = $factory->createFromSite($site);
    }

    public function testLoadAvailableForms(): void
    {
        $forms = $this->subject->getAvailableForms();

        self::assertSame([101, 102, 103], array_column($forms, 'id'));
        self::assertSame('Contact', $forms[0]['title']);
    }

    public function testGetFormHtml(): void
    {
        $settings = new ElementSettings();
        $settings->formId = '102';
        $settings->language = 'de';

        $html = $this->subject->getFormHtml($settings);

        self::assertStringContainsString('<form class="xfc-mock-form" data-form-id="102" data-lang="de">', $html);
    }
}
