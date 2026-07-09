<?php

namespace App\Http\Requests\Admin;

class UpdatePayeeRequest extends StorePayeeRequest
{
    // Same rules as store; the resource has no unique columns to ignore.
}
