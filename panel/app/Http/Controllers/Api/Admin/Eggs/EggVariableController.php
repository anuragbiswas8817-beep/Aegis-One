<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Eggs;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Eggs\CreatesEggVariables;
use AegisOne\Contracts\Eggs\DeletesEggVariables;
use AegisOne\Contracts\Eggs\UpdatesEggVariables;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Eggs\Variables\DeleteVariableRequest;
use AegisOne\Http\Requests\Api\Admin\Eggs\Variables\GetVariablesRequest;
use AegisOne\Http\Requests\Api\Admin\Eggs\Variables\StoreVariableRequest;
use AegisOne\Http\Requests\Api\Admin\Eggs\Variables\UpdateVariableRequest;
use AegisOne\Http\Resources\Api\Admin\EggVariableResource;
use AegisOne\Http\Resources\Api\ApiResourceCollection;
use AegisOne\Models\Egg;
use AegisOne\Models\EggVariable;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Egg Variables', 'Create and manage startup variables for an egg.')]
class EggVariableController extends AdminApiController
{
    /**
     * List egg variables.
     */
    #[Endpoint('List egg variables', 'Returns variables for an egg in display order.')]
    #[QueryParam('include', 'string', 'Comma-separated relationships to include. Unknown includes are ignored.', required: false, example: 'egg')]
    #[ResponseFromResource(EggVariableResource::class, EggVariable::class, description: 'Egg variables returned.', collection: true, resourceKey: 'egg_variable')]
    public function index(GetVariablesRequest $request, Egg $egg): ApiResourceCollection
    {

        return EggVariableResource::collection($this->orderedVariables($egg));
    }

    /**
     * Create egg variable.
     */
    #[Endpoint('Create egg variable', 'Creates a startup variable for an egg.')]
    #[ResponseFromResource(EggVariableResource::class, EggVariable::class, status: 201, description: 'Egg variable created.', resourceKey: 'egg_variable')]
    public function store(StoreVariableRequest $request, CreatesEggVariables $variables, Egg $egg): JsonResponse
    {

        $variable = $variables->create($egg, $request->actionInput());

        Activity::event('admin:egg-variable.create')
            ->subject($egg, $variable)
            ->property('name', $variable->name)
            ->log();

        return EggVariableResource::make($variable)->respond(Response::HTTP_CREATED);
    }

    /**
     * Update egg variable.
     */
    #[Endpoint('Update egg variable', 'Updates a startup variable for an egg.')]
    #[ResponseFromResource(EggVariableResource::class, EggVariable::class, description: 'Egg variable updated.', resourceKey: 'egg_variable')]
    public function update(UpdateVariableRequest $request, UpdatesEggVariables $variables, Egg $egg, EggVariable $variable): EggVariableResource
    {
        $variable = $variables->update($variable, $request->actionInput());

        Activity::event('admin:egg-variable.update')
            ->subject($egg, $variable)
            ->property('name', $variable->name)
            ->log();

        return EggVariableResource::make($variable);
    }

    /**
     * Delete egg variable.
     */
    #[Endpoint('Delete egg variable', 'Deletes a startup variable from an egg.')]
    #[ScribeResponse(status: 204, description: 'Egg variable deleted.')]
    public function destroy(DeleteVariableRequest $request, DeletesEggVariables $variables, Egg $egg, EggVariable $variable): Response
    {
        $variables->delete($variable);

        Activity::event('admin:egg-variable.delete')
            ->subject($egg, $variable)
            ->property('name', $variable->name)
            ->log();

        return $this->returnNoContent();
    }

    /**
     * Return egg variables in display order.
     *
     * @return Collection<int, EggVariable>
     */
    private function orderedVariables(Egg $egg): Collection
    {
        return $egg->variables()
            ->orderByRaw('sort_order IS NULL, sort_order ASC')
            ->orderBy('id')
            ->get();
    }
}
