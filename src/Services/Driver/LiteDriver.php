<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Services\Driver;

use Acms\Plugins\GoogleSiteSearch\Services\Http\HttpClient;
use Acms\Plugins\GoogleSiteSearch\Services\Settings;

/**
 * searchLite（API キー認証。公開ウェブサイトのデータストア専用）。
 */
final class LiteDriver implements SearchDriver
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    public function search(Settings $settings, array $body): array
    {
        $url = $settings->endpointBase() . $settings->servingConfigName()
            . ':searchLite?key=' . rawurlencode($settings->apiKey);

        $response = $this->http->post(
            $url,
            ['Content-Type' => 'application/json'],
            ResponseDecoder::encodeBody($body),
            $settings->timeout
        );

        return ResponseDecoder::decode($response);
    }
}
