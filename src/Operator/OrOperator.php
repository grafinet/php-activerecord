<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function implode;

class OrOperator extends AndOperator
{
    #[\Override]
    public function __toString(): string
    {
        return \sprintf('(%s)', implode(' OR ', $this->items));
    }
}
