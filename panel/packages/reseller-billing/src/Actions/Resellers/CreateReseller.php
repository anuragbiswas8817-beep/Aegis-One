<?php

declare(strict_types=1);

namespace AegisOneExtensions\ResellerBilling\Actions\Resellers;

use AegisOne\Contracts\Users\CreatesUsers;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Models\User;
use AegisOne\Rules\UserEmail;
use AegisOne\Rules\Username;
use AegisOneExtensions\ResellerBilling\Contracts\Resellers\CreatesResellers;
use AegisOneExtensions\ResellerBilling\Models\Reseller;
use AegisOneExtensions\ResellerBilling\Models\ResellerClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final readonly class CreateReseller implements CreatesResellers
{
    public function __construct(private CreatesUsers $createUser) {}

    public static function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'email' => ['required_without:user_id', 'email:strict', 'max:191', new UserEmail],
            'username' => ['required_without:user_id', 'max:191', new Username],
            'name_first' => ['required_without:user_id', 'string', 'max:191'],
            'name_last' => ['required_without:user_id', 'string', 'max:191'],
            'password' => ['sometimes', 'nullable', ...\AegisOne\Actions\Users\CreateUser::passwordRules()],
            'language' => ['sometimes', 'string', 'max:16'],
            'name' => ['sometimes', 'nullable', 'string', 'max:191'],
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

    public function create(array $input): Reseller
    {
        // An omitted ID and an explicit null both mean "create a new account". Remove
        // null before required_without validation so new-account fields remain required.
        if (array_key_exists('user_id', $input) && $input['user_id'] === null) {
            unset($input['user_id']);
        }
        $validated = Validator::validate($input, self::rules());

        return DB::transaction(function () use ($validated): Reseller {
            if (isset($validated['user_id'])) {
                if (array_intersect(['email', 'username', 'name_first', 'name_last', 'password', 'language'], array_keys($validated)) !== []) {
                    throw new DisplayException('Choose an existing user or enter a new account, not both.');
                }
                $user = User::query()->findOrFail($validated['user_id']);
                if ($user->root_admin) {
                    throw new DisplayException('A root administrator cannot be converted into a reseller.');
                }
                if ($user->servers()->exists()) {
                    throw new DisplayException('Move or remove this user’s servers before converting the account to a reseller.');
                }
            } else {
                $userInput = [
                    'email' => $validated['email'],
                    'username' => $validated['username'],
                    'name_first' => $validated['name_first'],
                    'name_last' => $validated['name_last'],
                    // This is the only account-creation path used for a reseller. Never
                    // forward a caller-supplied root_admin flag.
                    'root_admin' => false,
                ];
                foreach (['password', 'language'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $userInput[$field] = $validated[$field];
                    }
                }
                $user = $this->createUser->create($userInput);
                if ($user->root_admin) {
                    throw new DisplayException('A reseller account cannot be a root administrator.');
                }
            }

            if (Reseller::query()->where('user_id', $user->id)->exists() || ResellerClient::query()->where('user_id', $user->id)->exists()) {
                throw new DisplayException('This user already belongs to a reseller.');
            }

            $name = $validated['name'] ?? trim($user->name_first.' '.$user->name_last) ?: $user->username;
            $reseller = Reseller::query()->create([
                'user_id' => $user->id,
                'name' => $name,
                'memory_limit' => $validated['memory_limit'] ?? 0,
                'disk_limit' => $validated['disk_limit'] ?? 0,
                'cpu_limit' => $validated['cpu_limit'] ?? 0,
                'server_limit' => $validated['server_limit'] ?? 0,
                'database_limit' => $validated['database_limit'] ?? 0,
                'backup_limit' => $validated['backup_limit'] ?? 0,
                'allocation_limit' => $validated['allocation_limit'] ?? 0,
                'allowed_node_ids' => $validated['allowed_node_ids'] ?? null,
                'allowed_egg_tags' => $validated['allowed_egg_tags'] ?? null,
                'allow_console' => $validated['allow_console'] ?? false,
                'allow_files' => $validated['allow_files'] ?? false,
                'allow_sftp' => $validated['allow_sftp'] ?? false,
            ]);

            return $reseller->refresh();
        });
    }
}
