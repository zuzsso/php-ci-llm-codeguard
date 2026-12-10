<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\ChatOutput;

use TypedCollection\AbstractStringAssociativeCollection;

class CodeFindingCollection extends AbstractStringAssociativeCollection
{
    public function addItem(CodeFindingDTO $item): self
    {
        $this->addUnindexedUntypedElement($item);
        return $this;
    }

    public function getByStringKey(string $key): CodeFindingDTO
    {
        return $this->getByStringKeyUntyped($key);
    }

    public function getByNumericOffset(int $offset): CodeFindingDTO
    {
        return $this->getByNumericOffsetUntyped($offset);
    }

    public function current(): CodeFindingDTO
    {
        return $this->currentUntyped();
    }


}