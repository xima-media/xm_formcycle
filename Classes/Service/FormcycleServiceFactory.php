<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Service;

use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use Xima\XmFormcycle\Error\FormcycleConfigurationException;

final readonly class FormcycleServiceFactory
{
    public function __construct(
        private FrontendInterface $cache,
        private ConnectionPool $connectionPool,
        private RequestFactory $requestFactory,
        private SiteFinder $siteFinder,
    ) {
    }

    /**
    * @throws SiteNotFoundException
    * @throws FormcycleConfigurationException
    */
    public function createFromPageUid(int $pageUid): FormcycleService
    {
        return $this->createFromSite($this->siteFinder->getSiteByPageId($pageUid));
    }

    /**
    * @throws FormcycleConfigurationException
    */
    public function createFromSite(Site $site): FormcycleService
    {
        return new FormcycleService(
            $this->cache,
            $site,
            $this->connectionPool,
            $this->requestFactory,
        );
    }
}
