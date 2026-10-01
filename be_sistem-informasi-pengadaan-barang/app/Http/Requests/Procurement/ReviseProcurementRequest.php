<?php

namespace App\Http\Requests\Procurement;

/**
 * Revision submissions use the same complete payload as a new procurement
 * request. The target route and service enforce that only a request returned
 * for revision by its owner may be updated.
 */
class ReviseProcurementRequest extends StoreProcurementRequest
{
}
