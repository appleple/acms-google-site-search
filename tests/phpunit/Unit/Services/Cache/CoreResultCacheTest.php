<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Tests\Unit\Services\Cache;

use Acms\Plugins\GoogleSiteSearch\Services\Cache\CoreResultCache;
use Acms\Plugins\GoogleSiteSearch\Tests\Unit\Doubles\ArrayCacheAdapter;
use Acms\TestingFramework\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class CoreResultCacheTest extends TestCase
{
    #[Test]
    public function 指定した本体のキャッシュに保存期間付きで保存する(): void
    {
        $store = new ArrayCacheAdapter();

        (new CoreResultCache($store))->put('k', ['fetchedAt' => 1], 60);

        $this->assertSame(['k' => ['value' => ['fetchedAt' => 1], 'lifetime' => 60]], $store->items);
    }

    #[Test]
    public function 指定した本体のキャッシュから読み込む(): void
    {
        $store = new ArrayCacheAdapter();
        $store->put('k', ['fetchedAt' => 2]);

        $this->assertSame(['fetchedAt' => 2], (new CoreResultCache($store))->get('k'));
    }

    #[Test]
    public function 保存されていないキーや配列でない値はnullを返す(): void
    {
        $store = new ArrayCacheAdapter();
        $store->put('scalar', 'text');
        $cache = new CoreResultCache($store);

        $this->assertNull($cache->get('missing'));
        $this->assertNull($cache->get('scalar'));
    }

    #[Test]
    public function キャッシュが使えなくても例外を出さずキャッシュなしとして扱う(): void
    {
        $store = new ArrayCacheAdapter();
        $store->failing = true;
        $cache = new CoreResultCache($store);

        $cache->put('k', ['fetchedAt' => 3], 60);

        $this->assertNull($cache->get('k'));
    }
}
