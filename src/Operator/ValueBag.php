<?php

namespace PhpActiveRecordQueryBuilder\Operator;

readonly class ValueBag
{
    public function __construct(private array $values) {}

    public function getValues(): array
    {
        return $this->values;
    }
}
