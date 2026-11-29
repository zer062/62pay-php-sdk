<?php

declare(strict_types=1);

namespace Sixtytwopay\Tests\Responses;

use PHPUnit\Framework\TestCase;
use Sixtytwopay\Responses\CustomerResponse;
use Sixtytwopay\Responses\InvoiceResponse;

final class PoleHydrationTest extends TestCase
{
    private const POLE = [
        'id' => '019a0000-0000-7000-8000-000000000010',
        'name' => 'Polo Centro',
    ];

    public function testCustomerHydratesPoleObject(): void
    {
        $pole = CustomerResponse::fromArray(['data' => $this->customer(['pole' => self::POLE])])->pole();

        $this->assertNotNull($pole);
        $this->assertSame('019a0000-0000-7000-8000-000000000010', $pole->id());
        $this->assertSame('Polo Centro', $pole->name());
    }

    public function testCustomerWithNullPoleHasNoPole(): void
    {
        $this->assertNull(CustomerResponse::fromArray($this->customer(['pole' => null]))->pole());
    }

    public function testCustomerWithoutPoleKeyHydrates(): void
    {
        $customer = CustomerResponse::fromArray($this->customer());

        $this->assertSame('João da Silva', $customer->name());
        $this->assertNull($customer->pole());
    }

    public function testInvoiceHydratesPoleObject(): void
    {
        $pole = InvoiceResponse::fromArray(['data' => $this->invoice(['pole' => self::POLE])])->pole();

        $this->assertNotNull($pole);
        $this->assertSame('019a0000-0000-7000-8000-000000000010', $pole->id());
        $this->assertSame('Polo Centro', $pole->name());
    }

    public function testInvoiceWithNullPoleHasNoPole(): void
    {
        $this->assertNull(InvoiceResponse::fromArray($this->invoice(['pole' => null]))->pole());
    }

    public function testInvoiceWithoutPoleKeyHydrates(): void
    {
        $invoice = InvoiceResponse::fromArray($this->invoice());

        $this->assertSame('PENDING', $invoice->status());
        $this->assertNull($invoice->pole());
    }

    public function testInvoiceSerializedBeforePoleSupportUnserializesWithoutPole(): void
    {
        $legacy = $this->withoutPoleProperty(serialize(InvoiceResponse::fromArray($this->invoice())), InvoiceResponse::class);

        $invoice = unserialize($legacy);

        $this->assertInstanceOf(InvoiceResponse::class, $invoice);
        $this->assertSame('PENDING', $invoice->status());
        $this->assertNull($invoice->pole());
    }

    public function testCustomerSerializedBeforePoleSupportUnserializesWithoutPole(): void
    {
        $legacy = $this->withoutPoleProperty(serialize(CustomerResponse::fromArray($this->customer())), CustomerResponse::class);

        $customer = unserialize($legacy);

        $this->assertInstanceOf(CustomerResponse::class, $customer);
        $this->assertSame('João da Silva', $customer->name());
        $this->assertNull($customer->pole());
    }

    private function withoutPoleProperty(string $serialized, string $class): string
    {
        $property = "\0{$class}\0pole";
        $entry = sprintf('s:%d:"%s";N;', strlen($property), $property);

        $this->assertStringContainsString($entry, $serialized);

        $stripped = str_replace($entry, '', $serialized);

        return preg_replace_callback(
            '/^(O:\d+:"[^"]+":)(\d+)(:)/',
            static fn(array $m) => $m[1] . ((int)$m[2] - 1) . $m[3],
            $stripped
        );
    }

    private function customer(array $overrides = []): array
    {
        return array_merge([
            'id' => '019a0000-0000-7000-8000-000000000001',
            'type' => 'NATURAL',
            'name' => 'João da Silva',
        ], $overrides);
    }

    private function invoice(array $overrides = []): array
    {
        return array_merge([
            'id' => '019a0000-0000-7000-8000-000000000002',
            'status' => 'PENDING',
            'amount' => 10000,
            'original_amount' => 10000,
            'checkout_url' => 'https://checkout.example.com/019a0000-0000-7000-8000-000000000002',
        ], $overrides);
    }
}
