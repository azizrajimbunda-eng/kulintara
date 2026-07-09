<?php

namespace App\Http\Requests\GL;

/**
 * Updating a draft JEV accepts exactly the same payload as creating one;
 * the jev_no is never changed and the status guard lives in the controller.
 */
class UpdateJevRequest extends StoreJevRequest
{
}
