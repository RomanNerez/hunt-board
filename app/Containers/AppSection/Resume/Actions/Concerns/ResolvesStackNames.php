<?php

namespace App\Containers\AppSection\Resume\Actions\Concerns;

use Apiato\Core\Repositories\Exceptions\ResourceCreationFailed;
use App\Containers\AppSection\Stack\Tasks\FindOrCreateStacksByNamesTask;

trait ResolvesStackNames
{
    /**
     * @param FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     *
     * @throws ResourceCreationFailed
     */
    private function resolveStackNames(FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask, array $data): array
    {
        $resolve = static function (array $item) use ($findOrCreateStacksByNamesTask): array {
            /** @var list<string> $names */
            $names = $item['stack'] ?? [];
            unset($item['stack']);

            return [...$item, 'stacks' => $findOrCreateStacksByNamesTask->run($names)];
        };

        /** @var list<array<string, mixed>> $skills */
        $skills = $data['skills'] ?? [];
        $data['skills'] = array_map($resolve, $skills);

        /** @var list<array<string, mixed>> $experiences */
        $experiences = $data['experiences'] ?? [];
        $data['experiences'] = array_map(static function (array $experience) use ($resolve): array {
            /** @var list<array<string, mixed>> $projects */
            $projects = $experience['projects'] ?? [];

            return [...$experience, 'projects' => array_map($resolve, $projects)];
        }, $experiences);

        return $data;
    }
}
