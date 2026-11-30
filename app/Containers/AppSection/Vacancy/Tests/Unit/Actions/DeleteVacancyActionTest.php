<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Actions;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\DeleteVacancyResumesTask;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Containers\AppSection\Vacancy\Actions\DeleteVacancyAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DeleteVacancyAction::class)]
#[CoversClass(DeleteVacancyResumesTask::class)]
final class DeleteVacancyActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testDeletesVacancy(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $otherVacancy = Vacancy::factory()->createOne();

        $result = app(DeleteVacancyAction::class)->run($vacancy->id);

        $this->assertTrue($result);
        $this->assertModelMissing($vacancy);
        $this->assertModelExists($otherVacancy);
    }

    /**
     * @return void
     */
    public function testDeletesResumeCopiesOfVacancyOnly(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $sent = VacancyResume::factory()->sent()->createOne(['vacancy_id' => $vacancy->id]);
        $draft = VacancyResume::factory()->createOne(['vacancy_id' => $vacancy->id]);
        $project = ResumeExperienceProject::factory()->createOne([
            'resume_experience_id' => ResumeExperience::factory()->createOne(['resume_id' => $draft->resume_id])->id,
        ]);
        $project->stacks()->attach(Stack::factory()->createOne()->id, ['sort' => 0]);
        $foreign = VacancyResume::factory()->createOne();
        $master = Resume::factory()->master()->createOne();
        $sentResume = $sent->resume;
        $draftResume = $draft->resume;
        $foreignResume = $foreign->resume;

        app(DeleteVacancyAction::class)->run($vacancy->id);

        $this->assertModelMissing($sentResume);
        $this->assertModelMissing($draftResume);
        $this->assertModelMissing($project);
        $this->assertDatabaseMissing('stackables', ['stackable_id' => $project->id, 'stackable_type' => $project->getMorphClass()]);
        $this->assertModelExists($foreignResume);
        $this->assertModelExists($foreign);
        $this->assertModelExists($master);
    }
}
