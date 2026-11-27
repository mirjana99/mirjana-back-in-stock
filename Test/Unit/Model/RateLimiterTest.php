<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Test\Unit\Model;

use Magento\Framework\App\CacheInterface;
use Mirjana\BackInStock\Model\RateLimiter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RateLimiterTest extends TestCase
{
    private CacheInterface&MockObject $cache;
    private RateLimiter $rateLimiter;

    protected function setUp(): void
    {
        $this->cache = $this->createMock(CacheInterface::class);
        $this->rateLimiter = new RateLimiter($this->cache);
    }

    public function testZeroLimitMeansUnlimited(): void
    {
        $this->cache->expects($this->never())->method('load');
        $this->cache->expects($this->never())->method('save');

        $this->assertTrue($this->rateLimiter->hit('guest|1.2.3.4', 0));
    }

    public function testHitUnderLimitIsAllowedAndCounted(): void
    {
        $this->cache->method('load')->willReturn('2');
        $this->cache->expects($this->once())
            ->method('save')
            ->with('3', $this->anything(), [RateLimiter::CACHE_TAG], 3600);

        $this->assertTrue($this->rateLimiter->hit('guest|1.2.3.4', 10));
    }

    public function testHitAtLimitIsBlocked(): void
    {
        $this->cache->method('load')->willReturn('10');
        $this->cache->expects($this->never())->method('save');

        $this->assertFalse($this->rateLimiter->hit('guest|1.2.3.4', 10));
    }

    public function testRawKeyIsNotStoredInCacheId(): void
    {
        $this->cache->method('load')->willReturn(false);
        $this->cache->expects($this->once())
            ->method('save')
            ->with('1', $this->logicalNot($this->stringContains('1.2.3.4')));

        $this->rateLimiter->hit('guest|1.2.3.4', 10);
    }
}
