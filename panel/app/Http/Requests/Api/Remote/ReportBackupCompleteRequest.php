<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Remote;

use AegisOne\Actions\Backups\CompleteBackup;
use AegisOne\Http\Requests\Api\ApiRequest;

class ReportBackupCompleteRequest extends ApiRequest
{
    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CompleteBackup::rules();
    }
}
