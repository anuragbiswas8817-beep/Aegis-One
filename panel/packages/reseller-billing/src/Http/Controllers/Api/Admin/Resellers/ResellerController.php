<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Controllers\Api\Admin\Resellers;

use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ChecksResellerPools;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\CreatesResellers;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\DeletesResellers;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\UpdatesResellers;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\DeleteResellerRequest;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\GetResellerRequest;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\GetResellersRequest;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\StoreResellerRequest;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\UpdateResellerRequest;
use AegisOneExtensions\ResellerBilling\Http\Resources\Api\Admin\ResellerResource;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Resellers', 'Manage reseller accounts, pools, suspension, and usage.')]
final class ResellerController extends AdminApiController
{
    public const array RESELLER_EXAMPLE = [
        'object' => 'reseller',
        'attributes' => [
            'id' => 1,
            'user_id' => 2,
            'name' => 'Example Reseller',
            'status' => 'active',
            'limits' => ['memory' => 8192, 'disk' => 51200, 'cpu' => 800, 'servers' => 10, 'databases' => 20, 'backups' => 20, 'allocations' => 20],
            'usage' => ['servers' => 2, 'memory' => 2048, 'disk' => 10240, 'cpu' => 200, 'databases' => 1, 'backups' => 2, 'allocations' => 1],
        ],
    ];

    #[Endpoint('List resellers', 'Returns a paginated list of resellers and their live pool usage.')]
    #[QueryParam('filter', 'string', 'Filter by reseller name or linked username/email.', required: false)]
    #[QueryParam('status', 'string', 'Filter by active or suspended status.', required: false, enum: ['active', 'suspended'])]
    #[QueryParam('sort', 'string', 'Sort by id, name, or status; prefix with a hyphen for descending.', required: false)]
    #[QueryParam('page', 'integer', 'Page number to return.', required: false)]
    #[QueryParam('per_page', 'integer', 'Results per page.', required: false)]
    #[ScribeResponse(['object' => 'list', 'data' => [self::RESELLER_EXAMPLE]], description: 'Resellers returned.')]
    public function index(GetResellersRequest $request, ChecksResellerPools $pools): ApiResourceCollection
    {
        $query = Reseller::query()->with('user')->withCount(['clients', 'servers']);
        $filter = $request->input('filter');
        $query->when($filter, function ($query) use ($filter): void {
            $query->where(function ($query) use ($filter): void {
                $query->where('name', 'like', '%'.$filter.'%')
                    ->orWhereHas('user', function ($query) use ($filter): void {
                        $query->where('username', 'like', '%'.$filter.'%')
                            ->orWhere('email', 'like', '%'.$filter.'%');
                    });
            });
        });
        $query->when($request->input('status'), fn ($query, string $status) => $query->where('status', $status));

        $sort = $request->input('sort', 'id') ?: 'id';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');
        $query->orderBy(in_array($field, ['id', 'name', 'status'], true) ? $field : 'id', $direction);
        $paginator = $query->paginate($request->perPage());
        $items = $paginator->getCollection();
        $usage = $pools->usageFor($items->all());
        foreach ($items as $reseller) {
            $reseller->setAttribute('usage', $usage[(int) $reseller->id] ?? []);
        }

        return ResellerResource::collection($paginator);
    }

    #[Endpoint('Get reseller', 'Returns one reseller and its live pool usage.')]
    #[ScribeResponse(self::RESELLER_EXAMPLE, description: 'Reseller returned.')]
    public function show(GetResellerRequest $request, Reseller $reseller, ChecksResellerPools $pools): ResellerResource
    {
        return ResellerResource::make($this->prepare($reseller, $pools));
    }

    #[Endpoint('Create reseller', 'Creates a non-administrator reseller account and its pool.')]
    #[ScribeResponse(self::RESELLER_EXAMPLE, status: 201, description: 'Reseller created.')]
    public function store(StoreResellerRequest $request, CreatesResellers $action, ChecksResellerPools $pools): JsonResponse
    {
        $reseller = $action->create($request->actionInput());
        $reseller = $this->prepare($reseller, $pools);

        Activity::event('reseller:create')
            ->subject($reseller)
            ->property(['name' => $reseller->name, 'user_id' => $reseller->user_id])
            ->log();

        return ResellerResource::make($reseller)
            ->withMeta(['resource' => route('extensions.reseller-billing.admin.resellers.show', ['reseller' => $reseller->id])])
            ->respond(Response::HTTP_CREATED);
    }

    #[Endpoint('Update reseller', 'Updates reseller pool limits, deployment restrictions, or delegation flags.')]
    #[ScribeResponse(self::RESELLER_EXAMPLE, description: 'Reseller updated.')]
    public function update(UpdateResellerRequest $request, UpdatesResellers $action, Reseller $reseller, ChecksResellerPools $pools): ResellerResource
    {
        $reseller = $action->update($reseller, $request->actionInput());
        $reseller = $this->prepare($reseller, $pools);

        Activity::event('reseller:update')
            ->subject($reseller)
            ->property(['name' => $reseller->name, 'fields' => array_keys($request->actionInput())])
            ->log();

        return ResellerResource::make($reseller);
    }

    #[Endpoint('Delete reseller', 'Deletes an empty reseller after clients and servers have been moved or removed.')]
    #[ScribeResponse(status: 204, description: 'Reseller deleted.')]
    public function destroy(DeleteResellerRequest $request, DeletesResellers $action, Reseller $reseller): Response
    {
        $name = $reseller->name;
        $action->delete($reseller);

        Activity::event('reseller:delete')
            ->subject($reseller)
            ->property('name', $name)
            ->log();

        return $this->returnNoContent();
    }

    private function prepare(Reseller $reseller, ChecksResellerPools $pools): Reseller
    {
        $reseller->loadMissing('user')->loadCount(['clients', 'servers']);
        $reseller->setAttribute('usage', $pools->usage($reseller));

        return $reseller;
    }
}
