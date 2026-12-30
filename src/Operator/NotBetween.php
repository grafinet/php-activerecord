<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function sprintf;

class NotBetween extends Between
{
    #[\Override]
    public function __toString(): string
    {
        return sprintf('%s NOT BETWEEN ? AND ?', $this->columnName);
    }
}
