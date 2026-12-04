<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Controller;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use Xima\XmFormcycle\Error\FormcycleConnectionException;
use Xima\XmFormcycle\Form\Element\FormcycleSelection;
use Xima\XmFormcycle\Service\FormcycleServiceFactory;

final readonly class BackendController
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private FormcycleServiceFactory $formcycleServiceFactory,
        private ViewFactoryInterface $viewFactory
    ) {
    }

    public function reloadAvailableForms(ServerRequestInterface $request): ResponseInterface
    {
        $pageUid = (int)($request->getQueryParams()['pageUid'] ?? 0);
        $this->formcycleServiceFactory->createFromPageUid($pageUid)->resetAvailableFormsCache();

        return $this->getAvailableForms($request);
    }

    public function getAvailableForms(ServerRequestInterface $request): ResponseInterface
    {
        $pageUid = (int)($request->getQueryParams()['pageUid'] ?? 0);
        $view = $this->viewFactory->create(new ViewFactoryData(
            templateRootPaths: ['EXT:xm_formcycle/Resources/Private/Templates/Backend/'],
            request: $request,
        ));

        try {
            $forms = $this->formcycleServiceFactory->createFromPageUid($pageUid)->getAvailableForms();
            $view->assign('forms', FormcycleSelection::groupForms($forms));
        } catch (FormcycleConnectionException $e) {
            $view->assign('errorCode', $e->getCode());
            $view->assign('errorType', 'connection');
        }
        $html = $view->render('FormcycleSelection');

        $response = $this->responseFactory->createResponse()
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write(
            json_encode(['html' => $html], JSON_THROW_ON_ERROR)
        );
        return $response;
    }
}
