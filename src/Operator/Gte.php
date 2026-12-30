<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function sprintf;

class Gte extends Gt
{
    #[\Override]
    public function __toString(): string
    {
        return sprintf('%s >= ?', $this->columnName);
    }
}
