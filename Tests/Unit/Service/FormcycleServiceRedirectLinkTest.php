<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Routing\RouterInterface;
use TYPO3\CMS\Core\Settings\Settings;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

class FormcycleServiceRedirectLinkTest extends UnitTestCase
{
    /**
     * @return array<string, array{int, int, int}>
     */
    public static function requestLanguages(): array
    {
        // success page 10 is translated into English, error page 11 is not
        return [
            'a language of the site' => [1, 1, 0],
            'a language the site does not have' => [7, 0, 0],
            'a language disabled on the site' => [2, 0, 0],
        ];
    }

    #[Test]
    #[DataProvider('requestLanguages')]
    public function redirectPagesAreLinkedInAnAvailableLanguage(int $languageId, int $success, int $error): void
    {
        $german = new SiteLanguage(0, 'de_DE.UTF-8', new Uri('/'), []);
        $english = new SiteLanguage(1, 'en_GB.UTF-8', new Uri('/en/'), ['fallbackType' => 'strict']);
        $french = new SiteLanguage(2, 'fr_FR.UTF-8', new Uri('/fr/'), ['enabled' => false]);

        $router = self::createStub(RouterInterface::class);
        $router->method('generateUri')->willReturnCallback(
            static fn (mixed $pageUid, array $parameters): Uri => new Uri('https://example.org/' . $parameters['_language'] . '/' . $pageUid)
        );
        $site = self::createStub(Site::class);
        $site->method('getSettings')->willReturn(SiteSettings::create(new Settings([
            'formcycle.clientId' => '1',
            'formcycle.url' => 'https://example.com/formcycle/',
        ])));
        $site->method('getRouter')->willReturn($router);
        $site->method('getLanguages')->willReturn([0 => $german, 1 => $english]);
        $site->method('getAllLanguages')->willReturn([0 => $german, 1 => $english, 2 => $french]);
        $site->method('getDefaultLanguage')->willReturn($german);

        // one instance per redirect link, queued only when the service asks for it, because a leftover fails the test
        if ($languageId === 1) {
            for ($link = 0; $link < 2; $link++) {
                $pageRepository = self::createStub(PageRepository::class);
                $pageRepository->method('getPage_noCheck')->willReturnCallback(static fn (int $pageUid): array => ['uid' => $pageUid]);
                $pageRepository->method('isPageSuitableForLanguage')->willReturnCallback(
                    static fn (array $page, LanguageAspect $aspect): bool => $page['uid'] === 10 && $aspect == LanguageAspectFactory::createFromSiteLanguage($english)
                );
                GeneralUtility::addInstance(PageRepository::class, $pageRepository);
            }
        }

        $factory = new FormcycleServiceFactory(
            self::createStub(FrontendInterface::class),
            self::createStub(ConnectionPool::class),
            self::createStub(RequestFactory::class),
            self::createStub(SiteFinder::class)
        );
        $settings = new ElementSettings();
        $settings->formId = '42';
        $settings->language = 'en_GB.UTF-8';
        $settings->languageId = $languageId;
        $settings->successPid = 10;
        $settings->errorPid = 11;

        $url = $factory->createFromSite($site)->getIntegratedFormUrl($settings);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);

        self::assertSame('https://example.org/' . $success . '/10', $query['xfc-pp-success-url']);
        self::assertSame('https://example.org/' . $error . '/11', $query['xfc-pp-error-url']);
        self::assertSame('en_GB.UTF-8', $query['lang']);
    }
}
