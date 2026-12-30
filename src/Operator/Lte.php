<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function sprintf;

class Lte extends Lt
{
    #[\Override]
    public function __toString(): string
    {
        return sprintf('%s <= ?', $this->columnName);
    }
}
