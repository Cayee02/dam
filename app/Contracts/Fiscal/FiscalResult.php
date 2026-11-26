<?php

namespace App\Contracts\Fiscal;

class FiscalResult
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
        public readonly ?string $message = null,
    ) {}
}
