<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Functional;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;

/**
 * Answers every outgoing request of the TYPO3 HTTP client with the formcycle mock.
 */
trait FormcycleMockTrait
{
    protected function mockFormcycleServer(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler']['formcycleMock'] = static fn (): callable => static function (RequestInterface $request): PromiseInterface {
            parse_str($request->getUri()->getQuery(), $query);
            $response = FormcycleMock::respond((string)$request->getUri()->withQuery(''), $query);

            return Create::promiseFor(new Response($response['status'], ['Content-Type' => $response['contentType']], $response['body']));
        };
    }
}
