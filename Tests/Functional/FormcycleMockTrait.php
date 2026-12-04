<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;

/**
 * Formcycle test environment: the mock server as TYPO3 HTTP client handler and a site using it.
 *
 * Register the handler in the using test class, so it survives the bootstrap of frontend sub requests:
 * protected array $configurationToUseInTestInstance = ['HTTP' => ['handler' => ['formcycleMock' => [self::class, 'formcycleMockMiddleware']]]];
 */
trait FormcycleMockTrait
{
    /**
     * @var string[] URLs the TYPO3 HTTP client requested from the mock server
     */
    protected static array $formcycleRequests = [];

    public static function formcycleMockMiddleware(): callable
    {
        return static function (RequestInterface $request): PromiseInterface {
            self::$formcycleRequests[] = (string)$request->getUri();
            parse_str($request->getUri()->getQuery(), $query);
            $response = FormcycleMock::respond((string)$request->getUri()->withQuery(''), $query);

            return Create::promiseFor(new Response($response['status'], ['Content-Type' => $response['contentType']], $response['body']));
        };
    }

    /**
     * Site "main" on root page 1 with the formcycle set, the mock server and storage page 2.
     *
     * @param string[] $additionalConfiguration YAML lines appended to config.yaml
     * @param string[] $additionalSettings YAML lines appended below "formcycle:" in settings.yaml
     */
    protected function writeSiteConfiguration(array $additionalConfiguration = [], array $additionalSettings = []): void
    {
        $siteDirectory = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($siteDirectory);
        GeneralUtility::writeFile($siteDirectory . '/config.yaml', implode("\n", [
            'rootPageId: 1',
            'base: /',
            'dependencies:',
            '  - xima/xm-formcycle',
            'languages:',
            '  - { languageId: 0, title: English, locale: en_US, base: / }',
            ...$additionalConfiguration,
        ]));
        GeneralUtility::writeFile($siteDirectory . '/settings.yaml', implode("\n", [
            'formcycle:',
            '  url: https://formcycle.example.org/formcycle/',
            '  clientId: ' . FormcycleMock::CLIENT_ID,
            '  storagePid: 2',
            ...$additionalSettings,
        ]));
    }
}
