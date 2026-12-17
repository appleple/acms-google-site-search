<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Services\Driver;

use Acms\Plugins\GoogleSiteSearch\Services\SearchException;
use Acms\Plugins\GoogleSiteSearch\Services\Settings;

/**
 * Discovery Engine の検索メソッドを呼ぶ。認証の方式ごとに実装を分け、Google が searchLite を閉じても差し替えられるようにする。
 */
interface SearchDriver
{
    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed> デコードした応答
     * @throws SearchException
     */
    public function search(Settings $settings, array $body): array;
}
