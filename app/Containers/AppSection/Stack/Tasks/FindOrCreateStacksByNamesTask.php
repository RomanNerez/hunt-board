<?php

namespace App\Containers\AppSection\Stack\Tasks;

use Apiato\Core\Repositories\Exceptions\ResourceCreationFailed;
use App\Containers\AppSection\Stack\Data\Repositories\StackRepository;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

final class FindOrCreateStacksByNamesTask extends ParentTask
{
    /**
     * @param StackRepository<Stack> $repository
     */
    public function __construct(
        private readonly StackRepository $repository,
    ) {
    }

    /**
     * @param list<string> $names
     *
     * @return list<int>
     *
     * @throws ResourceCreationFailed
     */
    public function run(array $names): array
    {
        $uniqueNames = $this->uniqueNames($names);

        if ([] === $uniqueNames) {
            return [];
        }

        $existingIds = $this->existingIds(array_keys($uniqueNames));
        $ids = [];

        foreach ($uniqueNames as $key => $name) {
            $ids[] = $existingIds[$key] ?? $this->repository->create(['name' => $name])->id;
        }

        return $ids;
    }

    /**
     * @param list<string> $names
     *
     * @return array<string, string>
     */
    private function uniqueNames(array $names): array
    {
        $unique = [];

        foreach ($names as $name) {
            $trimmed = trim($name);
            $key = mb_strtolower($trimmed);

            if ('' !== $trimmed && !array_key_exists($key, $unique)) {
                $unique[$key] = $trimmed;
            }
        }

        return $unique;
    }

    /**
     * @param list<string> $keys
     *
     * @return array<string, int>
     */
    private function existingIds(array $keys): array
    {
        $ids = [];

        foreach (Stack::query()->whereIn(DB::raw('lower(name)'), $keys)->get() as $stack) {
            $ids[mb_strtolower($stack->name)] = $stack->id;
        }

        return $ids;
    }
}
