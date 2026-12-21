<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Tests\Unit\Doubles;

use Acms\Services\Cache\Contracts\AdapterInterface;
use LogicException;
use RuntimeException;
use Symfony\Component\Cache\CacheItem;

/**
 * 本体のキャッシュ（AdapterInterface）の代わり。データベースを使わずに保存と読み込みを確かめる。
 */
final class ArrayCacheAdapter implements AdapterInterface
{
    /**
     * @var array<string, array{value: mixed, lifetime: int}>
     */
    public array $items = [];

    public bool $failing = false;

    public function getItem(string $key): CacheItem
    {
        throw new LogicException('not used');
    }

    public function has(string $key): bool
    {
        $this->failIfNeeded();

        return isset($this->items[$key]);
    }

    public function get(string $key)
    {
        $this->failIfNeeded();

        return $this->items[$key]['value'] ?? null;
    }

    public function put(string $key, $value, int $lifetime = 0): void
    {
        $this->failIfNeeded();
        $this->items[$key] = ['value' => $value, 'lifetime' => $lifetime];
    }

    public function putItem(CacheItem $item, int $lifetime = 0): void
    {
        throw new LogicException('not used');
    }

    public function forget(string $key): void
    {
        unset($this->items[$key]);
    }

    public function flush(): void
    {
        $this->items = [];
    }

    private function failIfNeeded(): void
    {
        if ($this->failing) {
            throw new RuntimeException('cache unavailable');
        }
    }
}
