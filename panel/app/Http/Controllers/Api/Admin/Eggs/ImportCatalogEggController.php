<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Api\Admin\Eggs;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\Subgroup;
use AegisOne\Contracts\Eggs\ImportsCatalogEggs;
use AegisOne\Extensions\Scribe\Attributes\ResponseFromResource;
use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOne\Http\Requests\Api\Admin\Eggs\ImportCatalogEggRequest;
use AegisOne\Http\Resources\Api\Admin\EggResource;
use AegisOne\Models\Egg;

#[Group('Admin API', 'Root administrator endpoints for managing panel configuration and resources.')]
#[Subgroup('Egg Catalog', 'Browse and import eggs from eggs.pterodactyl.io.')]
class ImportCatalogEggController extends AdminApiController
{
    #[Endpoint('Import catalog egg', 'Downloads the selected entry from the Pterodactyl catalog and imports its egg definition and variables.')]
    #[ResponseFromResource(EggResource::class, Egg::class, status: 201, description: 'Egg imported.', resourceKey: 'egg', meta: ['resource' => 'https://panel.example.com/api/admin/eggs/1'])]
    #[ScribeResponse(status: 404, description: 'The selected catalog entry does not exist.')]
    #[ScribeResponse(status: 502, description: 'The upstream catalog or egg definition could not be loaded.')]
    public function __invoke(ImportCatalogEggRequest $request, ImportsCatalogEggs $catalogImporter): JsonResponse
    {
        $egg = $catalogImporter->import($request->catalogId());

        Activity::event('admin:egg.import')
            ->subject($egg)
            ->property('name', $egg->name)
            ->property('catalog_id', $request->catalogId())
            ->log();

        return EggResource::make($egg)
            ->withMeta(['resource' => route('api.admin.eggs.view', ['egg' => $egg->id])])
            ->respond(Response::HTTP_CREATED);
    }
}
