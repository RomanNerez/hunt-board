<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\Concerns\EditsResumeSection;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResume;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeEducations;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeExperiences;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeLanguages;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeLinks;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeSkills;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\User\Models\User;
use Filament\Resources\Pages\EditRecord;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(EditResume::class)]
#[CoversTrait(EditsResumeSection::class)]
final class SentResumeSectionsTest extends FunctionalTestCase
{
    /**
     * @return array<string, array{class-string<EditRecord>, string, string}>
     */
    public static function sectionProvider(): array
    {
        return [
            'general' => [EditResume::class, 'edit', 'first_name'],
            'links' => [EditResumeLinks::class, 'links', 'links'],
            'skills' => [EditResumeSkills::class, 'skills', 'skills'],
            'experiences' => [EditResumeExperiences::class, 'experiences', 'experiences'],
            'educations' => [EditResumeEducations::class, 'educations', 'educations'],
            'languages' => [EditResumeLanguages::class, 'languages', 'languages'],
        ];
    }

    /**
     * @param class-string<EditRecord> $page
     * @param string $route
     * @param string $field
     *
     * @return void
     */
    #[DataProvider('sectionProvider')]
    public function testSentCopySectionOpensReadOnly(string $page, string $route, string $field): void
    {
        $link = VacancyResume::factory()->sent()->createOne();
        $this->actingAs($link->resume->user);

        $this->get(ResumeResource::getUrl($route, ['record' => $link->resume]))->assertOk();

        Livewire::test($page, ['record' => $link->resume_id])
            ->assertFormFieldDisabled($field)
            ->assertDontSeeHtml('type="submit"')
            ->assertDontSee($this->saveLabel());
    }

    /**
     * @param class-string<EditRecord> $page
     * @param string $route
     * @param string $field
     *
     * @return void
     */
    #[DataProvider('sectionProvider')]
    public function testUnsentCopySectionIsEditable(string $page, string $route, string $field): void
    {
        $link = VacancyResume::factory()->createOne();
        $this->actingAs($link->resume->user);

        Livewire::test($page, ['record' => $link->resume_id])
            ->assertFormFieldEnabled($field)
            ->assertSee($this->saveLabel());
    }

    /**
     * @return void
     */
    public function testSentCopyHasNoDeleteAction(): void
    {
        $link = VacancyResume::factory()->sent()->createOne();
        $this->actingAs($link->resume->user);

        Livewire::test(EditResume::class, ['record' => $link->resume_id])
            ->assertActionHidden('delete');
    }

    /**
     * @param class-string<EditRecord> $page
     * @param string $route
     * @param string $field
     *
     * @return void
     */
    #[DataProvider('sectionProvider')]
    public function testSiblingOfSentCopySectionOpensReadOnly(string $page, string $route, string $field): void
    {
        $sibling = $this->createSiblingOfSentCopy();
        $this->actingAs($sibling->user);

        $this->get(ResumeResource::getUrl($route, ['record' => $sibling]))->assertOk();

        Livewire::test($page, ['record' => $sibling->id])
            ->assertFormFieldDisabled($field)
            ->assertDontSeeHtml('type="submit"')
            ->assertDontSee($this->saveLabel());
    }

    /**
     * @return void
     */
    public function testSiblingOfSentCopyHasNoDeleteAction(): void
    {
        $sibling = $this->createSiblingOfSentCopy();
        $this->actingAs($sibling->user);

        Livewire::test(EditResume::class, ['record' => $sibling->id])
            ->assertActionHidden('delete');
    }

    /**
     * @return void
     */
    public function testUnsentCopyIsSaved(): void
    {
        $link = VacancyResume::factory()->createOne();
        $this->actingAs($link->resume->user);

        Livewire::test(EditResume::class, ['record' => $link->resume_id])
            ->assertActionVisible('delete')
            ->fillForm(['headline' => 'Senior PHP Developer'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Senior PHP Developer', $link->resume->refresh()->headline);
    }

    /**
     * @return void
     */
    public function testForeignCopyIsForbidden(): void
    {
        $link = VacancyResume::factory()->sent()->createOne();
        $this->actingAs(User::factory()->createOne());

        $this->get(ResumeResource::getUrl('edit', ['record' => $link->resume]))->assertNotFound();
    }

    /**
     * @return Resume
     */
    private function createSiblingOfSentCopy(): Resume
    {
        $sent = VacancyResume::factory()->sent()->createOne();
        $sibling = Resume::factory()->application()->createOne(['user_id' => $sent->resume->user_id]);
        VacancyResume::factory()->createOne(['vacancy_id' => $sent->vacancy_id, 'resume_id' => $sibling->id]);

        return $sibling;
    }

    /**
     * @return string
     */
    private function saveLabel(): string
    {
        $label = __('filament-panels::resources/pages/edit-record.form.actions.save.label');

        return is_string($label) ? $label : 'save';
    }
}
