<?php

namespace Tests\Feature\Hr;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** Stands in for the network under the real Square SDK. A request with no reply queued fails the test. */
class FakeSquareHttp implements ClientInterface
{
    /** @var RequestInterface[] */
    public array $requests = [];

    public bool $unreachable = false;

    /** @var ResponseInterface[] */
    private array $replies = [];

    public function reply(array $body, int $status = 200): self
    {
        $this->replies[] = new Response($status, ['Content-Type' => 'application/json'], json_encode($body));

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        if ($this->unreachable) {
            throw new ConnectException('Connection refused', $request);
        }

        return array_shift($this->replies) ?? throw new RuntimeException('Unexpected Square request: '.$request->getUri());
    }
}
