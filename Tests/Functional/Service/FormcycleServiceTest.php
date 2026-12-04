<?php

namespace Xima\XmFormcycle\Tests\Functional\Service;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Settings\Settings;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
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

        $factory = new FormcycleServiceFactory($cache, $this->get(ConnectionPool::class), $this->get(RequestFactory::class), $this->get(SiteFinder::class));

        $this->subject = $factory->createFromSite($site);
    }

    public function testLoadAvailableForms(): void
    {
        $forms = $this->subject->getAvailableForms();

        self::assertSame([101, 102, 103], array_map(static fn ($form) => $form->id, $forms));
        self::assertSame('Contact', $forms[0]->title);
    }

    public function testGetFormHtml(): void
    {
        $settings = new ElementSettings();
        $settings->formId = '102';
        $settings->language = 'de';

        $html = $this->subject->getFormHtml($settings);

        self::assertStringContainsString('<form class="xfc-mock-form" data-form-id="102" data-lang="de">', $html);
    }

    public function testFormListIsCachedPerClient(): void
    {
        $createService = function (string $clientId): FormcycleService {
            $site = $this->createMock(Site::class);
            $site->method('getSettings')->willReturn(SiteSettings::create(new Settings([
                'formcycle.clientId' => $clientId,
                'formcycle.url' => 'https://formcycle.example.org/formcycle/',
            ])));
            return $this->get(FormcycleServiceFactory::class)->createFromSite($site);
        };

        self::assertCount(3, $createService(FormcycleMock::CLIENT_ID)->getAvailableForms());
        self::assertSame([], $createService('other-client')->getAvailableForms());
    }

    public function testGetFormReturnsNullForUnknownForm(): void
    {
        self::assertSame('Newsletter', $this->subject->getForm(102)?->title);
        self::assertNull($this->subject->getForm(999));
    }

    public function testGetFormHtmlIsEmptyForUnknownForm(): void
    {
        $settings = new ElementSettings();
        $settings->formId = '999';

        self::assertSame('', $this->subject->getFormHtml($settings));
    }

    public function testThumbnailUrlIsEmbedded(): void
    {
        $this->respondWith(static fn (RequestInterface $request) => str_contains((string)$request->getUri(), 'FormListJson')
            ? new Response(200, [], '[{"id": 101, "title": "Contact", "thumbnail": "https://formcycle.example.org/thumb/101"}]')
            : new Response(200, [], 'GIF89a'));

        self::assertSame('data:image/gif;base64,' . base64_encode('GIF89a'), $this->subject->getAvailableForms()[0]->thumbnail);
    }

    /**
     * @return iterable<string, array{\Closure(RequestInterface): Response}>
     */
    public static function brokenServerDataProvider(): iterable
    {
        yield 'server error' => [static fn () => new Response(500)];
        yield 'invalid JSON' => [static fn () => new Response(200, [], '<html>')];
        yield 'form without id' => [static fn () => new Response(200, [], '[{"title": "Contact"}]')];
        yield 'connection error' => [static fn (RequestInterface $request) => throw new ConnectException('refused', $request)];
    }

    #[DataProvider('brokenServerDataProvider')]
    public function testBrokenFormListThrowsConnectionException(\Closure $response): void
    {
        $this->respondWith($response);

        $this->expectException(FormcycleConnectionException::class);
        $this->expectExceptionCode(1709102526);
        $this->subject->getAvailableForms();
    }

    public function testBrokenFormHtmlThrowsConnectionException(): void
    {
        $this->respondWith(static fn () => new Response(503));
        $settings = new ElementSettings();
        $settings->formId = '101';

        $this->expectException(FormcycleConnectionException::class);
        $this->expectExceptionCode(1796470001);
        $this->subject->getFormHtml($settings);
    }

    /**
     * @param \Closure(RequestInterface): Response $response
     */
    private function respondWith(\Closure $response): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler']['formcycleMock'] = static fn () => static fn (RequestInterface $request) => Create::promiseFor($response($request));
    }
}
