<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Remote;

use AegisOne\Actions\Activity\IngestActivityLogs;
use AegisOne\Http\Requests\Api\ApiRequest;
use AegisOne\Models\Node;

class ActivityEventRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return IngestActivityLogs::rules();
    }

    public function node(): Node
    {
        return RemoteRequestNode::get($this);
    }
}
