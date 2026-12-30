<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function sprintf;

class NotIn extends In
{
    #[\Override]
    public function __toString(): string
    {
        return sprintf('%s NOT IN(?)', $this->columnName);
    }

}
