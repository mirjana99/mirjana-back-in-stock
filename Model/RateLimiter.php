<?php
declare(strict_types=1);

namespace Mirjana\BackInStock\Model;

use Magento\Framework\App\CacheInterface;

/**
 * Fixed-window counter in the Magento cache. Not strictly atomic,
 * which is fine for abuse protection.
 */
class RateLimiter
{
    public const CACHE_TAG = 'MIRJANA_BIS_RATE_LIMIT';
    private const CACHE_PREFIX = 'mirjana_bis_rl_';
    private const WINDOW_SECONDS = 3600;

    public function __construct(
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * Registers one attempt; returns false when the limit is exceeded.
     */
    public function hit(string $key, int $limit): bool
    {
        if ($limit <= 0) {
            return true;
        }

        $window = (int)floor(time() / self::WINDOW_SECONDS);
        // Hashed so raw IPs are never stored.
        $cacheKey = self::CACHE_PREFIX . hash('sha256', $key . '|' . $window);
        $count = (int)$this->cache->load($cacheKey);

        if ($count >= $limit) {
            return false;
        }

        $this->cache->save((string)($count + 1), $cacheKey, [self::CACHE_TAG], self::WINDOW_SECONDS);
        return true;
    }
}
