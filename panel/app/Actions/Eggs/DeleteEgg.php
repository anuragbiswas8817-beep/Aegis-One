<?php

declare(strict_types=1);

namespace AegisOne\Actions\Eggs;

use Illuminate\Support\Facades\DB;
use AegisOne\Contracts\Eggs\DeletesEggs;
use AegisOne\Exceptions\Service\Egg\HasChildrenException;
use AegisOne\Exceptions\Service\HasActiveServersException;
use AegisOne\Models\Egg;

final class DeleteEgg implements DeletesEggs
{
    public function delete(Egg $egg): void
    {
        if ($egg->servers()->exists()) {
            throw new HasActiveServersException(trans('exceptions.egg.delete_has_servers'));
        }

        if ($egg->configuredChildren()->exists()) {
            throw new HasChildrenException(trans('exceptions.egg.has_children'));
        }

        DB::transaction(function () use ($egg): void {
            // Tag attachments are polymorphic, so no foreign key removes them with the egg.
            $egg->tags()->detach();
            $egg->delete();
        });
    }
}
