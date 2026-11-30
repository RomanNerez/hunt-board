<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Stack\Models\Contracts\Stackable;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Ship\Parents\Models\Model as ParentModel;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final class ReplicateResumeTask extends ParentTask
{
    /**
     * @var list<string>
     */
    private const RELATIONS = [
        'links',
        'skills.stacks',
        'experiences.projects.stacks',
        'educations',
        'languages',
    ];

    /**
     * @param Resume $source
     *
     * @return Resume
     */
    public function run(Resume $source): Resume
    {
        $source->loadMissing(self::RELATIONS);

        $copy = $this->clone($source);
        $copy->kind = ResumeKind::Application;
        $copy->save();

        foreach ([$source->links, $source->educations, $source->languages] as $children) {
            foreach ($children as $child) {
                $this->cloneWithParent($child, 'resume_id', $copy->id);
            }
        }

        foreach ($source->skills as $skill) {
            $this->copyStacks($skill->stacks, $this->cloneWithParent($skill, 'resume_id', $copy->id));
        }

        foreach ($source->experiences as $experience) {
            $experienceCopy = $this->cloneWithParent($experience, 'resume_id', $copy->id);

            foreach ($experience->projects as $project) {
                $this->copyStacks($project->stacks, $this->cloneWithParent($project, 'resume_experience_id', $experienceCopy->id));
            }
        }

        return $copy;
    }

    /**
     * @template TModel of ParentModel
     *
     * @param TModel $model
     *
     * @return TModel
     */
    private function clone(ParentModel $model): ParentModel
    {
        $clone = $model->replicate();
        $clone->setRelations([]);

        return $clone;
    }

    /**
     * @template TModel of ParentModel
     *
     * @param TModel $model
     * @param string $foreignKey
     * @param int $parentId
     *
     * @return TModel
     */
    private function cloneWithParent(ParentModel $model, string $foreignKey, int $parentId): ParentModel
    {
        $clone = $this->clone($model);
        $clone->setAttribute($foreignKey, $parentId);
        $clone->save();

        return $clone;
    }

    /**
     * @param Collection<int, Stack> $stacks
     * @param Stackable $target
     *
     * @return void
     */
    private function copyStacks(Collection $stacks, Stackable $target): void
    {
        $attachments = [];

        foreach ($stacks->values() as $position => $stack) {
            $pivot = $stack->getRelationValue('pivot');
            $attachments[$stack->id] = ['sort' => $pivot instanceof Model ? $pivot->getAttribute('sort') : $position];
        }

        $target->stacks()->sync($attachments);
    }
}
