<?php

namespace Modules\SuperPdp\Data;

final class SuperPdpFile
{
    public function __construct(
        public readonly string $contents,
        public readonly string $contentType,
        public readonly string $extension,
    ) {}

    public function bytes(): int
    {
        return strlen($this->contents);
    }
}
