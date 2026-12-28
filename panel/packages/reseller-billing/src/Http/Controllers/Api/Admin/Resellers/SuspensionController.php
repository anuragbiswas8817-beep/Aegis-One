<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Http\Controllers\Api\Admin\Resellers;

use AegisOne\Facades\Activity;
use AegisOne\Http\Controllers\Api\Admin\AdminApiController;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\ManagesResellerSuspension;
use AegisOneExtensions\ResellerBilling\Http\Requests\Api\Admin\Resellers\SuspendResellerRequest;
use AegisOneExtensions\ResellerBilling\Http\Resources\Api\Admin\ResellerResource;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;

final class SuspensionController extends AdminApiController
{
    #[Endpoint('Suspend reseller', 'Suspends the reseller and only the servers suspended by this action.')]
    #[ScribeResponse(status: 200, description: 'Reseller suspended.')]
    public function suspend(SuspendResellerRequest $request, ManagesResellerSuspension $action, Reseller $reseller): ResellerResource
    {
        $reseller = $action->suspend($reseller, $request->validated('reason'));

        Activity::event('reseller:suspend')
            ->subject($reseller)
            ->property(['name' => $reseller->name, 'reason' => $reseller->suspension_reason])
            ->log();

        return ResellerResource::make($reseller->loadMissing('user'));
    }

    #[Endpoint('Unsuspend reseller', 'Restores only servers marked as suspended by this reseller.')]
    #[ScribeResponse(status: 200, description: 'Reseller unsuspended.')]
    public function unsuspend(SuspendResellerRequest $request, ManagesResellerSuspension $action, Reseller $reseller): ResellerResource
    {
        $reseller = $action->unsuspend($reseller);

        Activity::event('reseller:unsuspend')
            ->subject($reseller)
            ->property('name', $reseller->name)
            ->log();

        return ResellerResource::make($reseller->loadMissing('user'));
    }
}
