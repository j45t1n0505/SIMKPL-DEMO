<?php

namespace App\Http\Requests\Api\V1;

class UpdateVesselMovementRequest extends VesselMovementPayloadRequest
{
    protected bool $updating = true;
}
