<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\Support\Generator\Types\Type;

final class DiscriminatedOneOfType extends Type
{
    /**
     * @param  list<Type>  $items
     * @param  array<string, string>  $mapping
     */
    public function __construct(
        private readonly array $items,
        private readonly string $propertyName,
        private readonly array $mapping,
    ) {
        parent::__construct('oneOf');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->serializeAs31();
    }

    /**
     * Scramble 0.13.x serializes through versioned hooks instead of
     * toArray(): Schema calls serializeAs31()/serializeAs32() on the type,
     * so the discriminated payload has to flow through both.
     */
    public function serializeAs31(): mixed
    {
        return $this->serializeDiscriminatedOneOf(
            fn (Type $item): array => (array) $item->serializeAs31(),
        );
    }

    public function serializeAs32(): mixed
    {
        return $this->serializeDiscriminatedOneOf(
            fn (Type $item): array => (array) $item->serializeAs32(),
        );
    }

    /**
     * @param  callable(Type): array<string, mixed>  $serializeItem
     * @return array<string, mixed>
     */
    private function serializeDiscriminatedOneOf(callable $serializeItem): array
    {
        $schema = parent::serializeAs31();
        unset($schema['type']);

        return [
            ...$schema,
            'oneOf' => array_map($serializeItem, $this->items),
            'discriminator' => [
                'propertyName' => $this->propertyName,
                'mapping' => $this->mapping,
            ],
        ];
    }
}
