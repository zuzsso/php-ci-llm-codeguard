<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type;

use TypedCollection\AbstractStringAssociativeCollection;

class MessageDTOCollection extends AbstractStringAssociativeCollection
{
    public function add(MessageDTO $messageDTO): self
    {
        $this->addUnindexedUntypedElement($messageDTO);
        return $this;
    }

    public function getByStringKey(string $key): MessageDTO
    {
        return $this->getByStringKeyUntyped($key);
    }

    public function getByNumericOffset(int $offset): MessageDTO
    {
        return $this->getByNumericOffsetUntyped($offset);
    }

    public function current(): MessageDTO
    {
        return $this->currentUntyped();
    }

    public function toDeepArray(): array
    {
        $result = [];

        foreach ($this as $messageDTO) {
            $result[] = $messageDTO->toDeepArray();
        }
        return $result;
    }
}