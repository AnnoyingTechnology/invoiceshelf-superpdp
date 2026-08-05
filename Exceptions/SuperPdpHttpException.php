<?php

namespace Modules\SuperPdp\Exceptions;

use RuntimeException;

class SuperPdpHttpException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $responseBody,
    ) {
        parent::__construct('SUPER PDP HTTP '.$status.': '.$responseBody);
    }
}
