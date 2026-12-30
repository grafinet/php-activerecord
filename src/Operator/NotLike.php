<?php

namespace PhpActiveRecordQueryBuilder\Operator;

use function sprintf;

class NotLike extends Like
{
    #[\Override]
    public function __toString(): string
    {
        return sprintf('%s NOT LIKE ?', $this->columnName);
    }
}
