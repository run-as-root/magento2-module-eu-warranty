<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Controller;

use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use RunAsRoot\EuWarranty\Model\Config;

/**
 * Makes the Notice page (normally at /eu-warranty) additionally reachable at the
 * admin-configured "Custom Page URL", by forwarding to the same controller.
 */
class Router implements RouterInterface
{
    private const FRONT_NAME = 'eu-warranty';

    public function __construct(
        private readonly ActionFactory $actionFactory,
        private readonly Config $config,
    ) {
    }

    public function match(RequestInterface $request): ?ActionInterface
    {
        // A forward to noroute keeps the original path, including any custom alias.
        if (!$request instanceof Http || $request->getModuleName() === self::FRONT_NAME) {
            return null;
        }

        $customUrl = $this->config->getPageCustomUrl();

        if ($customUrl === ''
            || trim($request->getPathInfo(), '/') !== $customUrl
            || !$this->config->isPageEnabled()
        ) {
            return null;
        }

        $request->setModuleName(self::FRONT_NAME)->setControllerName('index')->setActionName('index');

        return $this->actionFactory->create(Forward::class);
    }
}
