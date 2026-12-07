<?php

namespace Xima\XmFormcycle\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Dto\IntegrationMode;

class ElementSettingsTest extends UnitTestCase
{
    public function testBrokenElementSettings(): void
    {
        $cObj = $this->createMock(ContentObjectRenderer::class);
        $settings = ElementSettings::createFromContentElement($cObj);
        self::assertEquals(0, $settings->successPid);
        self::assertEquals(0, $settings->errorPid);
        self::assertEquals('', $settings->formId);
        self::assertTrue($settings->loadFormcycleJquery);
        self::assertTrue($settings->loadFormcycleJqueryUi);
        self::assertEquals('', $settings->additionalParameters);
        self::assertEquals(IntegrationMode::Default, $settings->integrationMode);
    }

    public function testTakesTheLanguageOfTheRequest(): void
    {
        $language = new SiteLanguage(1, 'en_GB.UTF-8', new Uri('/en/'), []);
        $request = self::createStub(ServerRequestInterface::class);
        $request->method('getAttribute')->willReturnMap([['language', null, $language]]);
        $cObj = self::createStub(ContentObjectRenderer::class);
        $cObj->method('getRequest')->willReturn($request);

        $settings = ElementSettings::createFromContentElement($cObj);

        self::assertSame(1, $settings->languageId);
        self::assertSame((string)$language->getLocale(), $settings->language);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function formIdDataProvider(): iterable
    {
        yield 'positive integer' => ['101', true];
        yield 'large integer' => ['123456789', true];
        yield 'empty' => ['', false];
        yield 'zero' => ['0', false];
        yield 'negative' => ['-1', false];
        yield 'leading zero' => ['0101', false];
        yield 'letters' => ['abc', false];
        yield 'path' => ['../101', false];
        yield 'query string' => ['101?foo=bar', false];
        yield 'trailing newline' => ["101\n", false];
        yield 'float' => ['1.5', false];
    }

    #[DataProvider('formIdDataProvider')]
    public function testIsValidFormId(string $formId, bool $expected): void
    {
        self::assertSame($expected, ElementSettings::isValidFormId($formId));
    }
}
