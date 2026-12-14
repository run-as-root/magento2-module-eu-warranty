<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Test\Unit\Controller\Index;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\View\Result\PageFactory;
use PHPUnit\Framework\TestCase;
use RunAsRoot\EuWarranty\Api\Data\WarrantyNoticeDataInterface;
use RunAsRoot\EuWarranty\Api\WarrantyNoticeResolverInterface;
use RunAsRoot\EuWarranty\Controller\Index\Index;
use RunAsRoot\EuWarranty\Model\Config;

class IndexTest extends TestCase
{
    public function testUnavailableNoticeForwardsTheDefaultRouteToNoRoute(): void
    {
        $notice = $this->createStub(WarrantyNoticeDataInterface::class);
        $notice->method('isPageEnabled')->willReturn(false);
        $resolver = $this->createStub(WarrantyNoticeResolverInterface::class);
        $resolver->method('resolve')->willReturn($notice);

        $request = $this->createMock(Http::class);
        $request->expects(self::once())->method('setActionName')->with('noroute');
        $forward = new Forward($request);
        $results = $this->createMock(ResultFactory::class);
        $results->expects(self::once())->method('create')->with(ResultFactory::TYPE_FORWARD)->willReturn($forward);

        $controller = new Index(
            $resolver,
            $this->createStub(PageFactory::class),
            $results,
            $this->createStub(Config::class)
        );
        self::assertSame($forward, $controller->execute());
    }
}
