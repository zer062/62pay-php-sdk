<?php
declare(strict_types=1);

namespace Sixtytwopay\Responses;

final class PoleResponse
{
    /**
     * @param string $id
     * @param string $name
     */
    private function __construct(
        private string $id,
        private string $name
    )
    {
    }

    /**
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @param array $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name']
        );
    }
}
