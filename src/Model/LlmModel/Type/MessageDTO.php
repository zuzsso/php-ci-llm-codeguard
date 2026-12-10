<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type;

use CodeGuard\Model\LlmModel\Type\Role\AbstractRole;

class MessageDTO
{
    private AbstractRole $role;
    private string $content;

    public function __construct(AbstractRole $role, string $content)
    {
        $this->role = $role;
        $this->content = $content;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function toDeepArray(): array
    {
        return [
            'role' => $this->role::getLiteral(),
            'content' => $this->content
        ];
    }
}