<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Tags;

use AegisOne\Enum\Permissions;

class GetTagRequest extends GetTagsRequest
{
    public function permissions(): array
    {
        return [Permissions::AdminTagsRead];
    }
}
