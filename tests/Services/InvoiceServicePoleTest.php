<?php

declare(strict_types=1);

namespace Sixtytwopay\Tests\Services;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Sixtytwopay\Client;
use Sixtytwopay\Inputs\Invoice\InvoiceCreateInput;
use Sixtytwopay\Inputs\Invoice\InvoiceUpdateInput;
use Sixtytwopay\Services\InvoiceService;

final class InvoiceServicePoleTest extends TestCase
{
    private const INVOICE_ID = '019a0000-0000-7000-8000-000000000002';

    private array $history = [];

    public function testCreateSendsPoleName(): void
    {
        $invoice = $this->service()->create(InvoiceCreateInput::fromArray($this->createData(['pole' => 'Polo Centro'])));

        $body = $this->lastRequestBody();

        $this->assertSame('POST', $this->history[0]['request']->getMethod());
        $this->assertSame('Polo Centro', $body['pole']);
        $this->assertSame('019a0000-0000-7000-8000-000000000010', $invoice->pole()?->id());
    }

    public function testCreateWithoutPoleOmitsFieldSoCustomerPoleIsInherited(): void
    {
        $this->service()->create(InvoiceCreateInput::fromArray($this->createData()));

        $this->assertArrayNotHasKey('pole', $this->lastRequestBody());
    }

    public function testUpdateWithoutPoleKeyOmitsField(): void
    {
        $this->service()->update(self::INVOICE_ID, InvoiceUpdateInput::fromArray([
            'description' => 'Ajustada',
            'tags' => null,
        ]));

        $body = $this->lastRequestBody();

        $this->assertSame('PUT', $this->history[0]['request']->getMethod());
        $this->assertArrayNotHasKey('pole', $body);
        $this->assertArrayNotHasKey('tags', $body);
    }

    public function testUpdateWithNullPoleSendsNullToUnlink(): void
    {
        $this->service()->update(self::INVOICE_ID, InvoiceUpdateInput::fromArray(['pole' => null]));

        $body = $this->lastRequestBody();

        $this->assertArrayHasKey('pole', $body);
        $this->assertNull($body['pole']);
    }

    public function testUpdateWithEmptyPoleSendsEmptyString(): void
    {
        $this->service()->update(self::INVOICE_ID, InvoiceUpdateInput::fromArray(['pole' => '']));

        $this->assertSame('', $this->lastRequestBody()['pole']);
    }

    public function testUpdateWithPoleNameSendsName(): void
    {
        $this->service()->update(self::INVOICE_ID, InvoiceUpdateInput::fromArray(['pole' => 'Polo Norte']));

        $this->assertSame('Polo Norte', $this->lastRequestBody()['pole']);
    }

    private function createData(array $overrides = []): array
    {
        return array_merge([
            'customer' => '019a0000-0000-7000-8000-000000000001',
            'payment_method' => 'PIX',
            'amount' => 10000,
            'due_date' => '2026-12-15',
        ], $overrides);
    }

    private function service(): InvoiceService
    {
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode([
                'data' => [
                    'id' => self::INVOICE_ID,
                    'status' => 'PENDING',
                    'amount' => 10000,
                    'original_amount' => 10000,
                    'checkout_url' => 'https://checkout.example.com/' . self::INVOICE_ID,
                    'pole' => [
                        'id' => '019a0000-0000-7000-8000-000000000010',
                        'name' => 'Polo Centro',
                    ],
                ],
            ])),
        ]));
        $stack->push(Middleware::history($this->history));

        return new InvoiceService(new Client('test-key', 'SANDBOX', ['handler' => $stack]));
    }

    private function lastRequestBody(): array
    {
        $this->assertCount(1, $this->history);

        return json_decode((string)$this->history[0]['request']->getBody(), true);
    }
}
