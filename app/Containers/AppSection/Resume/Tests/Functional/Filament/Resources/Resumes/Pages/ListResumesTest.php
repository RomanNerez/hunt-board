<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\BuildCareerReferencePromptTask;
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyCareerReferencePromptAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\ListResumes;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Tables\ResumesTable;
use App\Containers\AppSection\User\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Js;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ListResumes::class)]
#[CoversClass(ResumesTable::class)]
#[CoversClass(CopyCareerReferencePromptAction::class)]
final class ListResumesTest extends FunctionalTestCase
{
    /**
     * @var User
     */
    private User $user;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->actingAs($this->user);
    }

    /**
     * @return void
     */
    public function testShowsOnlyOwnResumesWithNameKindAndHeadline(): void
    {
        $own = Resume::factory()->master()->createOne([
            'user_id' => $this->user->id,
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'headline' => 'PHP Developer',
        ]);
        $foreign = Resume::factory()->createOne(['first_name' => 'Чужий', 'last_name' => 'Користувач']);

        Livewire::test(ListResumes::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign])
            ->assertSee(['Роман Нерез', 'PHP Developer'])
            ->assertDontSee('Чужий Користувач');
    }

    /**
     * @return void
     */
    public function testCardShowsRelativeCreationDateWithExactDateTooltip(): void
    {
        Carbon::setTestNow('2026-11-23 10:00:00');
        Resume::factory()->master()->createOne(['user_id' => $this->user->id, 'created_at' => '2026-11-23 09:55:00']);

        Livewire::test(ListResumes::class)
            ->assertSee(['Створено 5 хвилин тому', '23.11.2026 09:55']);
    }

    /**
     * @return void
     */
    public function testCardRendersFormattedSummary(): void
    {
        Resume::factory()->createOne([
            'user_id' => $this->user->id,
            'summary' => '<p>Пишу на <strong>Laravel</strong></p>',
        ]);

        Livewire::test(ListResumes::class)
            ->assertSeeHtml('<strong>Laravel</strong>')
            ->assertDontSee('&lt;strong&gt;', false);
    }

    /**
     * @return void
     */
    public function testRecentlyUpdatedResumeComesFirst(): void
    {
        $older = Resume::factory()->createOne(['user_id' => $this->user->id, 'updated_at' => '2026-11-01 10:00:00']);
        $newer = Resume::factory()->createOne(['user_id' => $this->user->id, 'updated_at' => '2026-11-20 10:00:00']);

        Livewire::test(ListResumes::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }

    /**
     * @return void
     */
    public function testEmptyStateOffersToCreateResume(): void
    {
        Livewire::test(ListResumes::class)
            ->assertSee('Резюме ще немає')
            ->assertActionVisible(TestAction::make('create')->table());
    }

    /**
     * @return void
     */
    public function testCardLinksAndEditActionLeadToEditPage(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        $editUrl = ResumeResource::getUrl('edit', ['record' => $resume]);

        Livewire::test(ListResumes::class)
            ->assertTableActionHasUrl('edit', $editUrl, $resume);
    }

    /**
     * @return void
     */
    public function testCardHasPreviewEditAndDeleteActions(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);

        Livewire::test(ListResumes::class)
            ->assertActionVisible(TestAction::make('preview')->table($resume))
            ->assertActionVisible(TestAction::make('edit')->table($resume))
            ->assertActionVisible(TestAction::make('delete')->table($resume));
    }

    /**
     * @return void
     */
    public function testCardCopiesResumeJson(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id, 'first_name' => 'Роман', 'last_name' => 'Нерез']);
        $json = app(BuildResumeJsonTask::class)->encode($resume);

        Livewire::test(ListResumes::class)
            ->assertActionVisible(TestAction::make('copyJson')->table($resume))
            ->assertActionExists(TestAction::make('copyJson')->table($resume), static function (Action $action) use ($json): bool {
                $handler = (string) $action->getAlpineClickHandler();

                return str_contains($handler, 'navigator.clipboard.writeText(')
                    && str_contains($handler, trim(Js::from($json)->toHtml(), '\'"'))
                    && str_contains($handler, '.catch(');
            });
    }

    /**
     * @return void
     */
    public function testPreviewOpensFrameWithResumePdfAndPdfActions(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        $other = Resume::factory()->createOne(['user_id' => $this->user->id]);

        Livewire::test(ListResumes::class)
            ->mountAction(TestAction::make('preview')->table($resume))
            ->assertMountedActionModalSeeHtml('src="' . route('resumes.pdf.preview', ['resume' => $resume->id]) . '"')
            ->assertMountedActionModalDontSeeHtml(route('resumes.pdf.preview', ['resume' => $other->id]))
            ->assertMountedActionModalSeeHtml('href="' . route('resumes.pdf.download', ['resume' => $resume->id]) . '"')
            ->assertMountedActionModalSee(['Завантажити PDF', 'Відкрити в новій вкладці']);
    }

    /**
     * @return void
     */
    public function testDeleteRemovesResumeAfterConfirmation(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);

        Livewire::test(ListResumes::class)
            ->mountAction(TestAction::make('delete')->table($resume))
            ->callMountedAction()
            ->assertCanNotSeeTableRecords([$resume]);

        $this->assertModelMissing($resume);
    }

    /**
     * @return void
     */
    public function testCancellingDeleteKeepsResume(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);

        Livewire::test(ListResumes::class)
            ->mountAction(TestAction::make('delete')->table($resume))
            ->unmountAction()
            ->assertCanSeeTableRecords([$resume]);

        $this->assertModelExists($resume);
    }

    /**
     * @return void
     */
    public function testVacancyCopiesAreNotListed(): void
    {
        $master = Resume::factory()->master()->createOne(['user_id' => $this->user->id]);
        $copy = Resume::factory()->application()->createOne(['user_id' => $this->user->id]);
        VacancyResume::factory()->createOne(['resume_id' => $copy->id]);

        Livewire::test(ListResumes::class)
            ->assertCanSeeTableRecords([$master])
            ->assertCanNotSeeTableRecords([$copy])
            ->assertCountTableRecords(1);
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptIsDisabledWithoutReference(): void
    {
        Livewire::test(ListResumes::class)
            ->assertActionVisible('copyCareerReferencePrompt')
            ->assertActionDisabled('copyCareerReferencePrompt')
            ->assertActionExists('copyCareerReferencePrompt', static fn (Action $action): bool => 'Спершу заповніть довідник досвіду' === $action->getTooltip());
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptIsDisabledForWhitespaceReference(): void
    {
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => " \n\t\n "]);

        Livewire::test(ListResumes::class)
            ->assertActionDisabled('copyCareerReferencePrompt');
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptModalEmbedsPromptsForEveryLocale(): void
    {
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '# Acme']);
        CareerReference::factory()->createOne(['content' => '# Globex']);
        $prompts = [
            'en' => app(BuildCareerReferencePromptTask::class)->run($this->user->id, ResumeLocale::English),
            'uk' => app(BuildCareerReferencePromptTask::class)->run($this->user->id, ResumeLocale::Ukrainian),
        ];

        $this->assertStringContainsString('"locale": "en"', $prompts['en']);
        $this->assertStringContainsString('"locale": "uk"', $prompts['uk']);
        $this->assertStringEndsWith('# Acme', $prompts['en']);

        Livewire::test(ListResumes::class)
            ->assertActionEnabled('copyCareerReferencePrompt')
            ->assertActionExists('copyCareerReferencePrompt', static fn (Action $action): bool => null === $action->getTooltip())
            ->mountAction('copyCareerReferencePrompt')
            ->assertMountedActionModalSeeHtml(Js::from($prompts)->toHtml())
            ->assertMountedActionModalSeeHtml('locale: ' . Js::from('en')->toHtml())
            ->assertMountedActionModalSeeHtml('navigator.clipboard.writeText(prompts[locale])')
            ->assertMountedActionModalSee(['Мова резюме', 'English', 'Українська', 'Скопіювати промт']);
    }
}
