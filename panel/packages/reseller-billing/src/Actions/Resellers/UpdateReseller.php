<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Resellers;

use AegisOne\Exceptions\DisplayException;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\UpdatesResellers;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final readonly class UpdateReseller implements UpdatesResellers
{
    public function __construct(private ChecksResellerPools $pools) {}

    public static function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'memory_limit' => ['sometimes', 'integer', 'min:0'],
            'disk_limit' => ['sometimes', 'integer', 'min:0'],
            'cpu_limit' => ['sometimes', 'integer', 'min:0'],
            'server_limit' => ['sometimes', 'integer', 'min:0'],
            'database_limit' => ['sometimes', 'integer', 'min:0'],
            'backup_limit' => ['sometimes', 'integer', 'min:0'],
            'allocation_limit' => ['sometimes', 'integer', 'min:0'],
            'allowed_node_ids' => ['sometimes', 'nullable', 'array', 'list'],
            'allowed_node_ids.*' => ['integer', 'distinct'],
            'allowed_egg_tags' => ['sometimes', 'nullable', 'array', 'list'],
            'allowed_egg_tags.*' => ['string', 'max:100', 'distinct'],
            'allow_console' => ['sometimes', 'boolean'],
            'allow_files' => ['sometimes', 'boolean'],
            'allow_sftp' => ['sometimes', 'boolean'],
        ];
    }

    public function update(Reseller $reseller, array $input): Reseller
    {
        $validated = Validator::validate($input, self::rules());

        return $this->pools->lock($reseller, function () use ($reseller, $validated): Reseller {
            return DB::transaction(function () use ($reseller, $validated): Reseller {
                $reseller = Reseller::query()->lockForUpdate()->findOrFail($reseller->getKey());
                $usage = $this->pools->usage($reseller);
                $limits = [
                    'memory_limit' => 'memory',
                    'disk_limit' => 'disk',
                    'cpu_limit' => 'cpu',
                    'server_limit' => 'servers',
                    'database_limit' => 'databases',
                    'backup_limit' => 'backups',
                    'allocation_limit' => 'allocations',
                ];
                foreach ($limits as $field => $usageField) {
                    if (array_key_exists($field, $validated) && $validated[$field] > 0 && $usage[$usageField] > $validated[$field]) {
                        throw new DisplayException(sprintf('Cannot set %s below current usage (%d).', $field, $usage[$usageField]));
                    }
                }

                $reseller->forceFill($validated)->saveOrFail();

                return $reseller->refresh();
            });
        });
    }
}
