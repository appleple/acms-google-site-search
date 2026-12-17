<?php

declare(strict_types=1);

namespace Acms\Plugins\GoogleSiteSearch\Tests\Unit\Doubles;

use Acms\Plugins\GoogleSiteSearch\Services\Driver\SearchDriver;
use Acms\Plugins\GoogleSiteSearch\Services\SearchException;
use Acms\Plugins\GoogleSiteSearch\Services\Settings;

/**
 * 受け取ったボディを記録し、決めておいた応答を返すか例外を投げる。
 */
final class FakeSearchDriver implements SearchDriver
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $bodies = [];

    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private array $response = [], private ?SearchException $exception = null)
    {
    }

    public function search(Settings $settings, array $body): array
    {
        $this->bodies[] = $body;
        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->response;
    }
}
