<?php

namespace App\Contracts\Fiscal;

use App\Models\Order;

interface FiscalAdapter
{
    public function enabled(): bool;

    public function issue(Order $order): FiscalResult;
}
