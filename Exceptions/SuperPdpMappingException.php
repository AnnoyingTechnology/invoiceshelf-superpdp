<?php

namespace Modules\SuperPdp\Exceptions;

use RuntimeException;

class SuperPdpMappingException extends RuntimeException
{
    public function __construct(private readonly array $issues)
    {
        parent::__construct('Invoice cannot be mapped to EN16931: '.$this->summary($issues));
    }

    public function issues(): array
    {
        return $this->issues;
    }

    private function summary(array $issues): string
    {
        return collect($issues)
            ->map(fn (array $issue) => ($issue['path'] ?? 'invoice').': '.($issue['message'] ?? 'invalid value'))
            ->implode('; ');
    }
}
