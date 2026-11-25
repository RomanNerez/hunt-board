<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\Concerns\LinksBackToVacancy;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResume;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeEducations;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeExperiences;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeLanguages;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeLinks;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeSkills;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\PreviewResume;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use Filament\Resources\Pages\Page;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversTrait(LinksBackToVacancy::class)]
final class LinksBackToVacancyTest extends FunctionalTestCase
{
    /**
     * @return array<string, array{class-string<Page>}>
     */
    public static function pageProvider(): array
    {
        return [
            'general' => [EditResume::class],
            'links' => [EditResumeLinks::class],
            'skills' => [EditResumeSkills::class],
            'experiences' => [EditResumeExperiences::class],
            'educations' => [EditResumeEducations::class],
            'languages' => [EditResumeLanguages::class],
            'preview' => [PreviewResume::class],
        ];
    }

    /**
     * @param class-string<Page> $page
     *
     * @return void
     */
    #[DataProvider('pageProvider')]
    public function testCopyLinksBackToVacancyResumesPage(string $page): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);
        $link = VacancyResume::factory()->createOne(['vacancy_id' => $vacancy->id]);
        $this->actingAs($link->resume->user);

        $component = Livewire::test($page, ['record' => $link->resume_id])
            ->assertActionVisible('backToVacancy')
            ->assertActionHasUrl('backToVacancy', VacancyResource::getUrl('resumes', ['record' => $vacancy]));

        /** @var Page $instance */
        $instance = $component->instance();

        $this->assertContains('PHP Developer', $instance->getBreadcrumbs());
        $this->assertArrayHasKey(VacancyResource::getUrl('resumes', ['record' => $vacancy]), $instance->getBreadcrumbs());
    }

    /**
     * @param class-string<Page> $page
     *
     * @return void
     */
    #[DataProvider('pageProvider')]
    public function testMasterResumeHasNoLinkToVacancy(string $page): void
    {
        $master = Resume::factory()->master()->createOne();
        $this->actingAs($master->user);

        Livewire::test($page, ['record' => $master->id])
            ->assertActionHidden('backToVacancy');
    }
}
