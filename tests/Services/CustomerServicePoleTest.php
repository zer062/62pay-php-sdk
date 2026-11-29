<?php

declare(strict_types=1);

namespace Sixtytwopay\Tests\Services;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Sixtytwopay\Client;
use Sixtytwopay\Inputs\Customer\CustomerCreateInput;
use Sixtytwopay\Inputs\Customer\CustomerUpdateInput;
use Sixtytwopay\Services\CustomerService;

final class CustomerServicePoleTest extends TestCase
{
    private const CUSTOMER_ID = '019a0000-0000-7000-8000-000000000001';

    private array $history = [];

    public function testCreateSendsPoleName(): void
    {
        $customer = $this->service()->create(CustomerCreateInput::make([
            'name' => 'João da Silva',
            'pole' => 'Polo Centro',
        ]));

        $body = $this->lastRequestBody();

        $this->assertSame('POST', $this->history[0]['request']->getMethod());
        $this->assertSame('Polo Centro', $body['pole']);
        $this->assertSame('Polo Centro', $customer->pole()?->name());
    }

    public function testCreateWithoutPoleOmitsField(): void
    {
        $this->service()->create(CustomerCreateInput::make(['name' => 'João da Silva']));

        $this->assertArrayNotHasKey('pole', $this->lastRequestBody());
    }

    public function testUpdateWithoutPoleKeyOmitsField(): void
    {
        $this->service()->update(self::CUSTOMER_ID, CustomerUpdateInput::fromArray([
            'email' => 'joao@example.com',
            'phone' => null,
        ]));

        $body = $this->lastRequestBody();

        $this->assertSame('PATCH', $this->history[0]['request']->getMethod());
        $this->assertArrayNotHasKey('pole', $body);
        $this->assertArrayNotHasKey('phone', $body);
    }

    public function testUpdateWithNullPoleSendsNullToUnlink(): void
    {
        $this->service()->update(self::CUSTOMER_ID, CustomerUpdateInput::fromArray(['pole' => null]));

        $body = $this->lastRequestBody();

        $this->assertArrayHasKey('pole', $body);
        $this->assertNull($body['pole']);
    }

    public function testUpdateWithEmptyPoleSendsEmptyString(): void
    {
        $this->service()->update(self::CUSTOMER_ID, CustomerUpdateInput::fromArray(['pole' => '']));

        $this->assertSame('', $this->lastRequestBody()['pole']);
    }

    public function testUpdateWithPoleNameSendsName(): void
    {
        $this->service()->update(self::CUSTOMER_ID, CustomerUpdateInput::fromArray(['pole' => 'Polo Norte']));

        $this->assertSame('Polo Norte', $this->lastRequestBody()['pole']);
    }

    private function service(): CustomerService
    {
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode([
                'data' => [
                    'id' => self::CUSTOMER_ID,
                    'type' => 'NATURAL',
                    'name' => 'João da Silva',
                    'pole' => [
                        'id' => '019a0000-0000-7000-8000-000000000010',
                        'name' => 'Polo Centro',
                    ],
                ],
            ])),
        ]));
        $stack->push(Middleware::history($this->history));

        return new CustomerService(new Client('test-key', 'SANDBOX', ['handler' => $stack]));
    }

    private function lastRequestBody(): array
    {
        $this->assertCount(1, $this->history);

        return json_decode((string)$this->history[0]['request']->getBody(), true);
    }
}
