<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Services\Cache;

use Acms\Services\Cache\Contracts\AdapterInterface;
use Throwable;

/**
 * a-blog cms 本体のキャッシュ（SearchRunner からはモジュールキャッシュ）に保存する。
 * キャッシュが使えなくても検索は続けられるため、失敗は握りつぶしてキャッシュなしとして扱う。
 */
final class CoreResultCache implements ResultCache
{
    public function __construct(
        private readonly AdapterInterface $store
    ) {
    }

    public function get(string $key): ?array
    {
        try {
            $value = $this->store->get($key);
        } catch (Throwable) {
            return null;
        }
        if (!is_array($value)) {
            return null;
        }
        /** @var array<string, mixed> $value */
        return $value;
    }

    public function put(string $key, array $value, int $lifetime): void
    {
        try {
            $this->store->put($key, $value, $lifetime);
        } catch (Throwable) {
            // キャッシュなしで動かす
        }
    }
}
