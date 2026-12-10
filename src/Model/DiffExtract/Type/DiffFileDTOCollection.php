<?php

declare(strict_types=1);

namespace CodeGuard\Model\DiffExtract\Type;

use TypedCollection\AbstractStringAssociativeCollection;

class DiffFileDTOCollection extends AbstractStringAssociativeCollection
{
    public function addDiffFile(DiffFileDTO $d): self
    {
        $this->addUnindexedUntypedElement($d);
        return $this;
    }

    public function getByStringKey(string $key): DiffFileDTO
    {
        return $this->getByStringKeyUntyped($key);
    }

    public function getByNumericOffset(int $offset): DiffFileDTO
    {
        return $this->getByNumericOffsetUntyped($offset);
    }

    public function current(): DiffFileDTO
    {
        return $this->currentUntyped();
    }
}