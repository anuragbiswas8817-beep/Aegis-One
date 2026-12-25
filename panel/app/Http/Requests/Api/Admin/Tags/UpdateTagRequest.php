<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Tags;

use AegisOne\Actions\Tags\CreateTag;
use AegisOne\Enum\Permissions;
use AegisOne\Models\Tag;

class UpdateTagRequest extends StoreTagRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminTagsUpdate];
    }

    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return $this->writable(CreateTag::rules($this->parameter('tag', Tag::class)));
    }
}
