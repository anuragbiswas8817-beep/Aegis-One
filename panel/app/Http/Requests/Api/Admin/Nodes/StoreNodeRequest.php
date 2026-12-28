<?php

declare(strict_types=1);

namespace AegisOne\Http\Requests\Api\Admin\Nodes;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;
use AegisOne\Actions\Nodes\CreateNode;
use AegisOne\Enum\Permissions;
use AegisOne\Http\Requests\Api\Admin\AdminApiRequest;
use AegisOne\Http\Requests\Concerns\ValidatesExtensionFields;
use AegisOne\Models\Node;
use AegisOne\Rules\Fqdn;

class StoreNodeRequest extends AdminApiRequest
{
    use ValidatesExtensionFields;

    public function permissions(): array
    {
        return [Permissions::AdminNodesCreate];
    }

    /**
     * Validation rules for creating a node: the node's own, with an FQDN that resolves and is
     * not an IP address when the node uses HTTPS.
     *
     * @return ValidationRules
     */
    public function rules(): array
    {
        $rules = CreateNode::rules();
        $rules['fqdn'][] = Fqdn::make('scheme');

        return $rules;
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->isSecure() && $this->input('scheme') === 'http') {
                $validator->errors()->add(
                    'scheme',
                    'HTTP node connections cannot be used when the Panel is loaded over HTTPS.'
                );
            }
        }];
    }

    /** Rename fields to be more clear in error messages. */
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
