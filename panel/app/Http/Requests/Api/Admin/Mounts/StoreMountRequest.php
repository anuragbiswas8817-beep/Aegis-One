<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Mounts;

use Illuminate\Database\Eloquent\Model;
use AegisOne\Actions\Mounts\CreateMount;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;
use AegisOne\Http\Requests\Concerns\ValidatesExtensionFields;
use AegisOne\Models\Mount;

class StoreMountRequest extends AdminApiRequest
{
    use ValidatesExtensionFields;

    public function permissions(): array
    {
        return [Permissions::AdminMountsCreate];
    }

    /**
     * Validation rules for creating a mount.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateMount::rules();
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): Model|string
    {
        return Mount::class;
    }
}
