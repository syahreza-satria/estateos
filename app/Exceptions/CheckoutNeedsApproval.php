<?php

namespace App\Exceptions;

class CheckoutNeedsApproval extends FolioException
{
    public function __construct(public readonly int $outstanding)
    {
        parent::__construct('Folio belum lunas. Check-out membutuhkan persetujuan owner dan sisa tagihan dicatat sebagai piutang.');
    }
}
