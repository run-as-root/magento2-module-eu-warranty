<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Controller;

use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Controller\Router;
use RunAsRoot\EuWarranty\Model\Config;

class RouterTest extends TestCase
{
    private Config&Stub $config;
    private ActionFactory&Stub $actionFactory;
    private Router $router;

    protected function setUp(): void
    {
        $this->config = $this->createStub(Config::class);
        $this->actionFactory = $this->createStub(ActionFactory::class);
        $this->router = new Router($this->actionFactory, $this->config);
    }

    public function testReturnsNullWhenCustomUrlIsNotConfigured(): void
    {
        $this->config->method('getPageCustomUrl')->willReturn('');

        $request = $this->createMock(HttpRequest::class);
        $request->expects(self::never())->method('setModuleName');

        self::assertNull($this->router->match($request));
    }

    public function testReturnsNullWhenPathDoesNotMatchCustomUrl(): void
    {
        $this->config->method('getPageCustomUrl')->willReturn('legal/warranty');

        $request = $this->createMock(HttpRequest::class);
        $request->method('getPathInfo')->willReturn('/something-else');
        $request->expects(self::never())->method('setModuleName');

        self::assertNull($this->router->match($request));
    }

    public function testIgnoresSavedCustomUrlWhenPageIsDisabled(): void
    {
        $this->config->method('getPageCustomUrl')->willReturn('legal/warranty');
        $this->config->method('isPageEnabled')->willReturn(false);
        $request = $this->createMock(HttpRequest::class);
        $request->method('getPathInfo')->willReturn('/legal/warranty');
        $request->expects(self::never())->method('setModuleName');

        self::assertNull($this->router->match($request));
    }

    public function testDoesNotReclaimAliasAfterControllerForwardsToNoRoute(): void
    {
        $this->config->method('getPageCustomUrl')->willReturn('legal/warranty');
        $this->config->method('isPageEnabled')->willReturn(true);
        $request = $this->createMock(HttpRequest::class);
        $request->method('getPathInfo')->willReturn('/legal/warranty');
        $request->method('getModuleName')->willReturn('eu-warranty');
        $request->method('getActionName')->willReturn('noroute');
        $request->expects(self::never())->method('setModuleName');

        self::assertNull($this->router->match($request));
    }

    public function testForwardsToNoticeControllerWhenPathMatchesCustomUrl(): void
    {
        $this->config->method('getPageCustomUrl')->willReturn('legal/warranty');
        $this->config->method('isPageEnabled')->willReturn(true);

        $request = $this->createMock(HttpRequest::class);
        $request->method('getPathInfo')->willReturn('/legal/warranty/');
        $request->expects(self::once())->method('setModuleName')->with('eu-warranty')->willReturnSelf();
        $request->expects(self::once())->method('setControllerName')->with('index')->willReturnSelf();
        $request->expects(self::once())->method('setActionName')->with('index')->willReturnSelf();

        $forward = $this->createStub(Forward::class);
        $this->actionFactory->method('create')->willReturnMap([[Forward::class, $forward]]);

        self::assertSame($forward, $this->router->match($request));
    }
}
