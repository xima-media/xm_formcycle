<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

final readonly class FormMiddleware implements MiddlewareInterface
{
    public function __construct(
        private FormcycleServiceFactory $formcycleServiceFactory,
        private ResponseFactoryInterface $responseFactory
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var PageArguments $pageArguments */
        $pageArguments = $request->getAttribute('routing');
        if ($pageArguments->getPageType() !== '1464705954') {
            return $handler->handle($request);
        }

        $params = $request->getQueryParams();
        $formId = $params['formId'] ?? null;
        if (!is_string($formId) || !ElementSettings::isValidFormId($formId)) {
            return $this->responseFactory->createResponse(400);
        }

        $settings = new ElementSettings();
        $settings->formId = $formId;

        $site = $request->getAttribute('site');
        if (!$site instanceof Site) {
            return $this->responseFactory->createResponse(404);
        }
        try {
            $html = $this->formcycleServiceFactory->createFromSite($site)->getFormHtml($settings);
        } catch (FormcycleConnectionException) {
            return $this->responseFactory->createResponse(502);
        }
        if ($html === '') {
            return $this->responseFactory->createResponse(404);
        }

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($html);

        return $response;
    }
}
