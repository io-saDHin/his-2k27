<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherEntry extends Model
{
    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function accountHead()
    {
        return $this->belongsTo(AccountHead::class);
    }
}
