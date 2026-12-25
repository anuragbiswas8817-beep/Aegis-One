<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\DatabaseHosts;

use Illuminate\Database\Eloquent\Model;
use AegisOne\Actions\Databases\CreateDatabaseHost;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;
use AegisOne\Http\Requests\Concerns\ValidatesExtensionFields;
use AegisOne\Models\DatabaseHost;

class StoreDatabaseHostRequest extends AdminApiRequest
{
    use ValidatesExtensionFields;

    public function permissions(): array
    {
        return [Permissions::AdminDatabaseHostsCreate];
    }

    /**
     * Validation rules for creating or updating a database host.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateDatabaseHost::rules();
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): Model|string
    {
        return DatabaseHost::class;
    }
}
