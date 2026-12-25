<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Application\Nodes;

use Illuminate\Database\Eloquent\Model;
use AegisOne\Actions\Nodes\CreateNode;
use AegisOne\Http\Requests\Api\Application\ApplicationApiRequest;
use AegisOne\Http\Requests\Concerns\ValidatesExtensionFields;
use AegisOne\Models\Node;
use AegisOne\Services\Acl\Api\AdminAcl;

class StoreNodeRequest extends ApplicationApiRequest
{
    use ValidatesExtensionFields;

    protected ?string $resource = AdminAcl::RESOURCE_NODES;

    protected int $permission = AdminAcl::WRITE;

    /**
     * Validation rules to apply to this request.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        return CreateNode::rules();
    }

    /**
     * Fields to rename for clarity in the API response.
     */
    public function attributes(): array
    {
        return [
            'daemon_base' => 'Daemon Base Path',
            'upload_size' => 'File Upload Size Limit',
            'location_id' => 'Location',
            'public' => 'Node Visibility',
        ];
    }

    /**
     * {@inheritdoc}
     */
    protected function extensionFieldsModel(): Model|string
    {
        return Node::class;
    }
}
