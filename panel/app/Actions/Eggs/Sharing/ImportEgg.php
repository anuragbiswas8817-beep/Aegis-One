<?php

declare(strict_types=1);

namespace AegisOne\Actions\Eggs\Sharing;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use AegisOne\Contracts\Eggs\ImportsEggs;
use AegisOne\Data\EggImportData;
use AegisOne\Models\Egg;
use AegisOne\Models\EggVariable;
use AegisOne\Models\Tag;
use Ramsey\Uuid\Uuid;

final readonly class ImportEgg implements ImportsEggs
{
    public function import(UploadedFile $file): Egg
    {
        return $this->importParsed(EggImportData::fromFile($file));
    }

    public function importParsed(EggImportData $parsed): Egg
    {
        return DB::transaction(function () use ($parsed): Egg {
            $egg = (new Egg)->forceFill([
                'uuid' => Uuid::uuid4()->toString(),
                'author' => $parsed->author,
                'copy_script_from' => null,
                ...$parsed->attributes(),
            ]);
            $egg->save();
            foreach ($parsed->variables as $variable) {
                EggVariable::query()->forceCreate($variable->attributesForEgg($egg->id));
            }

            if ($parsed->tags !== null) {
                $egg->tags()->sync(Tag::findOrCreateFromSlugs($parsed->tags));
            }

            return $egg;
        });
    }
}
