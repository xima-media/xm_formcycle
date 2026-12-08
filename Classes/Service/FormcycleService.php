<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Service;

use Doctrine\DBAL\ParameterType;
use finfo;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Xima\XmFormcycle\Dto\ElementSettings;
use Xima\XmFormcycle\Dto\Form;
use Xima\XmFormcycle\Dto\IntegrationMode;
use Xima\XmFormcycle\Error\FormcycleConfigurationException;
use Xima\XmFormcycle\Error\FormcycleConnectionException;

final readonly class FormcycleService
{
    private const REQUEST_OPTIONS = ['timeout' => 10, 'http_errors' => false];

    private string $url;

    private string $clientId;

    private IntegrationMode $defaultIntegrationMode;

    private int $localStoragePid;

    private string $cacheIdentifier;

    /**
     * @throws FormcycleConfigurationException
     */
    public function __construct(
        private FrontendInterface $cache,
        private Site $site,
        private ConnectionPool $connectionPool,
        private RequestFactory $requestFactory,
    ) {
        $this->url = rtrim((string)$site->getSettings()->get('formcycle.url'), '/');
        $this->clientId = (string)$site->getSettings()->get('formcycle.clientId');
        $this->localStoragePid = (int)$site->getSettings()->get('formcycle.storagePid');
        $this->cacheIdentifier = 'availableForms_' . sha1($this->url . '|' . $this->clientId);
        $this->defaultIntegrationMode = IntegrationMode::fromSiteSettings($site->getSettings()->get('formcycle.defaultIntegrationMode'));

        if (!$this->url || !GeneralUtility::isValidUrl($this->url)) {
            throw new FormcycleConfigurationException('Formcycle URL is not configured', 1734275643);
        }

        if (!$this->clientId) {
            throw new FormcycleConfigurationException('Formcycle Client ID is not configured', 1734275657);
        }
    }

    public function hasAvailableFormsCached(): bool
    {
        return $this->localStoragePid !== 0 || $this->cache->has($this->cacheIdentifier);
    }

    public function resetAvailableFormsCache(): void
    {
        $this->cache->remove($this->cacheIdentifier);
    }

    /**
     * @throws FormcycleConnectionException
     */
    public function getForm(int $formId): ?Form
    {
        foreach ($this->getAvailableForms() as $form) {
            if ($form->id === $formId) {
                return $form;
            }
        }

        return null;
    }

    /**
     * Forms of the local storage folder if "formcycle.storagePid" is set, otherwise of the formcycle server (cached)
     *
     * @return Form[]
     * @throws FormcycleConnectionException
     */
    public function getAvailableForms(): array
    {
        if ($this->localStoragePid !== 0) {
            return array_map(Form::fromArray(...), $this->loadAvailableFormsFromDatabase());
        }

        $forms = $this->cache->get($this->cacheIdentifier);
        if (!is_array($forms)) {
            $forms = $this->loadFormListFromRemoteServer();
            $this->cache->set($this->cacheIdentifier, $forms);
        }

        return array_map(Form::fromArray(...), $forms);
    }

    /**
     * @return Form[]
     * @throws FormcycleConnectionException
     */
    public function loadAvailableFormsFromRemoteServer(): array
    {
        return array_map(Form::fromArray(...), $this->loadFormListFromRemoteServer());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadAvailableFormsFromDatabase(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_xmformcycle_domain_model_form');
        return $queryBuilder
            ->select('*')
            ->from('tx_xmformcycle_domain_model_form')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($this->localStoragePid, ParameterType::INTEGER))
            )
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * @return array<int, array<string, mixed>> valid form entries with embedded thumbnails
     * @throws FormcycleConnectionException
     */
    private function loadFormListFromRemoteServer(): array
    {
        $response = $this->request($this->getFormListUrl(), 1709102526);
        if ($response->getStatusCode() !== 200) {
            throw new FormcycleConnectionException('Loading available forms: No response of endpoint', 1709102526);
        }

        try {
            $forms = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $forms = null;
        }

        if (!is_array($forms) || !array_is_list($forms)) {
            throw new FormcycleConnectionException('Loading available forms: Invalid JSON response of endpoint', 1709102526);
        }

        foreach ($forms as &$form) {
            try {
                Form::fromArray(is_array($form) ? $form : []);
            } catch (InvalidArgumentException) {
                throw new FormcycleConnectionException('Loading available forms: Invalid form in response of endpoint', 1709102526);
            }
            if (is_string($form['thumbnail'] ?? null)) {
                $form['thumbnail'] = $this->embedThumbnail($form['thumbnail']);
            }
        }

        return $forms;
    }

    public function getFormListUrl(): string
    {
        return sprintf(
            '%s/plugin?name=FormListJson&xfc-rp-client=%s',
            $this->url,
            $this->clientId,
        );
    }

    private function embedThumbnail(string $thumbnail): string
    {
        $scheme = parse_url($thumbnail, PHP_URL_SCHEME);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return $thumbnail;
        }

        try {
            $response = $this->request($thumbnail, 1709102526);
        } catch (FormcycleConnectionException) {
            return '';
        }
        if ($response->getStatusCode() !== 200) {
            return '';
        }

        $imageData = (string)$response->getBody();
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($imageData);

        return 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
    }

    /**
     * @throws FormcycleConnectionException if the server can't be reached
     */
    private function request(string $url, int $errorCode): ResponseInterface
    {
        try {
            return $this->requestFactory->request($url, 'GET', self::REQUEST_OPTIONS);
        } catch (ClientExceptionInterface $e) {
            throw new FormcycleConnectionException('Request to formcycle server failed: ' . $e->getMessage(), $errorCode, $e);
        }
    }

    public function getAdminUrl(): string
    {
        return $this->url;
    }

    public function getIframeUrl(ElementSettings $settings): string
    {
        $url = $this->getFormProvideUrl($settings);

        $params = $this->getCommonQueryParams($settings);
        $params['xfc-height-changed-evt'] = true;
        $params['xfc-rp-usejq'] = 1;
        $params['xfc-rp-useui'] = 1;

        return $url . '?' . http_build_query($params);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function getCommonQueryParams(ElementSettings $settings): array
    {
        $params = [
            'xfc-rp-inline' => true,
            'xfc-rp-usejq' => 0,
            'xfc-rp-useui' => 0,
            'xfc-rp-usebs' => 1,
            'xfc-pp-external' => true,
            'xfc-pp-base-url' => '',
            'xfc-pp-use-base-url' => false,
            'xfc-rp-keepalive' => true,
            'lang' => $settings->language ?: 'de',
        ];

        if ($settings->successPid) {
            $params['xfc-pp-success-url'] = $this->generateAbsoluteUri($settings->successPid, $settings->languageId);
        }

        if ($settings->errorPid) {
            $params['xfc-pp-error-url'] = $this->generateAbsoluteUri($settings->errorPid, $settings->languageId);
        }

        if ($settings->additionalParameters !== '') {
            parse_str($settings->additionalParameters, $additionalParams);
            $params = array_merge($params, $additionalParams);
        }

        return $params;
    }

    private function generateAbsoluteUri(int $pageUid, int $languageId): string
    {
        $uri = $this->site->getRouter()->generateUri(
            $pageUid,
            ['_language' => $this->resolveLinkLanguageId($pageUid, $languageId)]
        );
        // fix for sites without absolute uri
        if (empty($uri->getHost()) || empty($uri->getScheme())) {
            $uri = $uri->withHost((string)GeneralUtility::getIndpEnv('TYPO3_HOST_ONLY'));
            $uri = $uri->withScheme('https');
        }
        return (string)$uri;
    }

    /**
     * Falls back to the default language when the site of the element does not have the language of the
     * request enabled or the target page is not available in it, a link in that language would not resolve
     */
    private function resolveLinkLanguageId(int $pageUid, int $languageId): int
    {
        $defaultLanguageId = $this->site->getDefaultLanguage()->getLanguageId();
        $language = $this->site->getLanguages()[$languageId] ?? null;

        if ($language === null || $languageId === $defaultLanguageId) {
            return $defaultLanguageId;
        }

        $pageRepository = GeneralUtility::makeInstance(PageRepository::class);
        $isAvailable = $pageRepository->isPageSuitableForLanguage(
            $pageRepository->getPage_noCheck($pageUid),
            LanguageAspectFactory::createFromSiteLanguage($language)
        );

        return $isAvailable ? $languageId : $defaultLanguageId;
    }

    public function getAjaxUrl(ElementSettings $settings): string
    {
        if ($settings->integrationMode === IntegrationMode::AjaxTypo3) {
            $this->assertValidFormId($settings);
            return '?type=1464705954&formId=' . $settings->formId;
        }

        $url = $this->getFormProvideUrl($settings);

        $params = $this->getCommonQueryParams($settings);
        $params['xfc-rp-form-only'] = true;

        return $url . '?' . http_build_query($params);
    }

    public function getDefaultIntegrationMode(): IntegrationMode
    {
        return $this->defaultIntegrationMode;
    }

    /**
     * @return string HTML of the form, empty if the formcycle server doesn't know it
     * @throws FormcycleConnectionException
     */
    public function getFormHtml(ElementSettings $settings): string
    {
        $response = $this->request($this->getIntegratedFormUrl($settings), 1796470001);
        if ($response->getStatusCode() === 404) {
            return '';
        }
        if ($response->getStatusCode() !== 200) {
            throw new FormcycleConnectionException('Loading form: No response of endpoint', 1796470001);
        }

        return (string)$response->getBody();
    }

    public function getIntegratedFormUrl(ElementSettings $settings): string
    {
        $url = $this->getFormProvideUrl($settings);

        $params = $this->getCommonQueryParams($settings);

        return $url . '?' . http_build_query($params);
    }

    private function getFormProvideUrl(ElementSettings $settings): string
    {
        $this->assertValidFormId($settings);
        return sprintf('%s/form/provide/%s', $this->url, $settings->formId);
    }

    private function assertValidFormId(ElementSettings $settings): void
    {
        if (!ElementSettings::isValidFormId($settings->formId)) {
            throw new InvalidArgumentException('Invalid formcycle form id', 1796392000);
        }
    }
}
