<?php

declare(strict_types=1);

namespace AegisOne\Actions\Eggs\Sharing;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use AegisOne\Contracts\Eggs\UpdatesEggsFromImports;
use AegisOne\Data\EggImportData;
use AegisOne\Data\EggImportVariable;
use AegisOne\Models\Egg;
use AegisOne\Models\EggVariable;
use AegisOne\Models\Tag;

final readonly class UpdateEggFromImport implements UpdatesEggsFromImports
{
    public function update(Egg $egg, UploadedFile $file): Egg
    {
        $parsed = EggImportData::fromFile($file);

        return DB::transaction(function () use ($egg, $parsed): Egg {
            $egg->forceFill($parsed->attributes())->save();

            foreach ($parsed->variables as $variable) {
                EggVariable::unguarded(function () use ($egg, $variable): void {
                    $egg->variables()->updateOrCreate([
                        'env_variable' => $variable->environmentVariable,
                    ], $variable->attributes());
                });
            }

            $imported = array_map(fn (EggImportVariable $variable): string => $variable->environmentVariable, $parsed->variables);
            $egg->variables()->whereNotIn('env_variable', $imported)->delete();

            if ($parsed->tags !== null) {
                $egg->tags()->sync(Tag::findOrCreateFromSlugs($parsed->tags));
            }

            return $egg->refresh();
        });
    }
}
