<?php

declare(strict_types=1);

namespace AegisOne\Actions\Databases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use AegisOne\Contracts\Databases\CreatesDatabases;
use AegisOne\Contracts\Databases\DeploysServerDatabases;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Exceptions\Service\Database\NoSuitableDatabaseHostException;
use AegisOne\Models\Database;
use AegisOne\Models\DatabaseHost;
use AegisOne\Models\Server;
use AegisOne\Support\DatabaseName;

final readonly class DeployServerDatabase implements DeploysServerDatabases
{
    public function __construct(private CreatesDatabases $createDatabase) {}

    /**
     * The name is the one a user picks, before the "s{server_id}_" prefix is added.
     *
     * @return NormalizedValidationRules
     */
    public static function rules(): array
    {
        $rules = CreateDatabase::rules();

        return [
            'database' => ['required', 'alpha_dash', 'min:3', 'max:48'],
            'remote' => $rules['remote'],
            'database_host_id' => ['nullable', 'integer', 'exists:database_hosts,id'],
            'max_connections' => $rules['max_connections'],
        ];
    }

    public function deploy(Server $server, array $input): Database
    {
        $validated = Validator::make($input, self::rules())->safe();

        return DB::transaction(function () use ($server, $validated): Database {
            throw_if($server->databases()->lockForUpdate()->count() >= $server->database_limit, DisplayException::class, 'Cannot create additional databases on this server: limit has been reached.');

            $hosts = DatabaseHost::query()->get()->toBase();
            throw_if($hosts->isEmpty(), NoSuitableDatabaseHostException::class);

            $nodeHosts = $hosts->where('node_id', $server->node_id)->toBase();
            throw_if($nodeHosts->isEmpty() && ! config('aegisone.client_features.databases.allow_random'), NoSuitableDatabaseHostException::class);

            // A database given no connection limit gets none.
            return $this->createDatabase->create($server, [
                'database_host_id' => $validated->filled('database_host_id') ? $validated['database_host_id'] : ($nodeHosts->isEmpty() ? $hosts->random()->id : $nodeHosts->random()->id),
                'database' => DatabaseName::generateUnique($validated->string('database')->toString(), $server->id),
                'remote' => $validated['remote'],
                'max_connections' => $validated->filled('max_connections') ? $validated['max_connections'] : null,
            ]);
        });
    }
}
