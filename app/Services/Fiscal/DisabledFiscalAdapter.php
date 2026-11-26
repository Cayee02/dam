<?php

namespace App\Services\Fiscal;

use App\Contracts\Fiscal\FiscalAdapter;
use App\Contracts\Fiscal\FiscalResult;
use App\Models\Order;
use RuntimeException;

class DisabledFiscalAdapter implements FiscalAdapter
{
    public function enabled(): bool
    {
        return false;
    }

    public function issue(Order $order): FiscalResult
    {
        throw new RuntimeException(__('fiscal.disabled'));
    }
}
