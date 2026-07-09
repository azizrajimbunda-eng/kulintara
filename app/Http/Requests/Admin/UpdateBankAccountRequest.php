<?php

namespace App\Http\Requests\Admin;

class UpdateBankAccountRequest extends StoreBankAccountRequest
{
    // Same rules as store; the resource has no unique columns to ignore.
}
