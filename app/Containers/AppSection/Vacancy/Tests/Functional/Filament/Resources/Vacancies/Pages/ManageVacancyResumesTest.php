<?php

namespace App\Containers\AppSection\Vacancy\Tests\Functional\Filament\Resources\Vacancies\Pages;

use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\BuildCareerReferencePromptTask;
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\FunctionalTestCase;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Pages\ManageVacancyResumes;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Tables\VacancyResumesTable;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\CodeEditor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Js;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ManageVacancyResumes::class)]
#[CoversClass(VacancyResumesTable::class)]
final class ManageVacancyResumesTest extends FunctionalTestCase
{
    /**
     * @var User
     */
    private User $user;

    /**
     * @var Vacancy
     */
    private Vacancy $vacancy;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);
    }

    /**
     * @return void
     */
    public function testSubNavigationLeadsToActiveResumesPage(): void
    {
        $this->actingAs($this->user);
        $resumesUrl = VacancyResource::getUrl('resumes', ['record' => $this->vacancy]);

        $this->assertSame(url("/admin/vacancies/{$this->vacancy->id}/resumes"), $resumesUrl);

        $this->get($resumesUrl)
            ->assertOk()
            ->assertSeeInOrder(['fi-page-sub-navigation-tabs', 'Огляд', 'Нотатки', 'aria-current="page"', 'Резюме'], false);
    }

    /**
     * @return void
     */
    public function testTitleAndBreadcrumbsContainVacancyTitle(): void
    {
        $this->actingAs($this->user);

        /** @var ManageVacancyResumes $page */
        $page = $this->resumesPage()->instance();

        $this->assertStringContainsString('PHP Developer', $page->getTitle());
        $this->assertContains('PHP Developer', $page->getBreadcrumbs());
    }

    /**
     * @return void
     */
    public function testGuestIsRedirectedToLogin(): void
    {
        $this->get("/admin/vacancies/{$this->vacancy->id}/resumes")
            ->assertRedirect('/admin/login');
    }

    /**
     * @return void
     */
    public function testShowsOnlyOwnCopiesOfThisVacancy(): void
    {
        $this->actingAs($this->user);
        $own = $this->copy(['first_name' => 'Роман', 'last_name' => 'Нерез']);
        $otherVacancy = VacancyResume::factory()->createOne(['resume_id' => Resume::factory()->application()->createOne(['user_id' => $this->user->id])->id]);
        $foreign = VacancyResume::factory()->createOne(['vacancy_id' => $this->vacancy->id]);
        $master = Resume::factory()->master()->createOne(['user_id' => $this->user->id]);

        $this->resumesPage()
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$otherVacancy->resume, $foreign->resume, $master])
            ->assertSee('Роман Нерез');
    }

    /**
     * @return void
     */
    public function testSentCopyShowsSentBadge(): void
    {
        $this->actingAs($this->user);
        Carbon::setTestNow('2026-11-23 10:00:00');
        $this->copy(['first_name' => 'Роман', 'last_name' => 'Нерез'], '2026-11-20 09:15:00');

        $this->resumesPage()
            ->assertSee(['Роман Нерез', 'Надіслано 3 дні тому', '20.11.2026 09:15']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sentDateProvider(): array
    {
        return [
            'today' => ['2026-11-25 08:00:00', 'Надіслано 2 години тому'],
            'yesterday' => ['2026-11-24 09:00:00', 'Надіслано 1 день тому'],
            'two weeks ago' => ['2026-11-11 10:00:00', 'Надіслано 2 тижні тому'],
        ];
    }

    /**
     * @param string $sentAt
     * @param string $badge
     *
     * @return void
     */
    #[DataProvider('sentDateProvider')]
    public function testSentBadgeShowsRelativeDate(string $sentAt, string $badge): void
    {
        $this->actingAs($this->user);
        Carbon::setTestNow('2026-11-25 10:00:00');
        $this->copy([], $sentAt);

        $this->resumesPage()->assertSee($badge);
    }

    /**
     * @return void
     */
    public function testCopyCardShowsRelativeCreationDate(): void
    {
        $this->actingAs($this->user);
        Carbon::setTestNow('2026-11-23 10:00:00');
        $this->copy(['created_at' => '2026-11-22 23:00:00']);

        $this->resumesPage()->assertSee(['Створено 11 годин тому', '22.11.2026 23:00']);
    }

    /**
     * @return void
     */
    public function testUnsentCopyHasNoSentBadge(): void
    {
        $this->actingAs($this->user);
        $this->copy();

        $this->resumesPage()->assertDontSee('Надіслано ');
    }

    /**
     * @return void
     */
    public function testCardsAreOrderedByRecentChange(): void
    {
        $this->actingAs($this->user);
        $older = $this->copy(['updated_at' => '2026-11-20 10:00:00']);
        $newer = $this->copy(['updated_at' => '2026-11-22 10:00:00']);

        $this->resumesPage()->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }

    /**
     * @return void
     */
    public function testEmptyStateOffersToCreateResume(): void
    {
        $this->actingAs($this->user);

        $this->resumesPage()
            ->assertSee('Резюме під цю вакансію ще немає')
            ->assertActionVisible(TestAction::make('createVacancyResume')->table());
    }

    /**
     * @return void
     */
    public function testCreatesCopyOfChosenMasterResume(): void
    {
        $this->actingAs($this->user);
        $master = Resume::factory()->master()->createOne(['user_id' => $this->user->id, 'first_name' => 'Роман', 'last_name' => 'Нерез']);

        $this->resumesPage()
            ->callAction(TestAction::make('createVacancyResume'), data: ['source_resume_id' => $master->id])
            ->assertHasNoFormErrors()
            ->assertNotified('Резюме створено')
            ->assertSee('Роман Нерез');

        $copy = $this->vacancy->resumes()->sole();

        $this->assertSame(ResumeKind::Application, $copy->kind);
        $this->assertSame($this->user->id, $copy->user_id);
        $this->assertNotSame($master->id, $copy->id);
    }

    /**
     * @return void
     */
    public function testSourceOptionsAreOnlyOwnMasterResumes(): void
    {
        $this->actingAs($this->user);
        $master = Resume::factory()->master()->createOne(['user_id' => $this->user->id, 'first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => 'PHP Developer']);
        $ownCopy = VacancyResume::factory()->createOne(['resume_id' => Resume::factory()->application()->createOne(['user_id' => $this->user->id])->id]);
        $foreign = Resume::factory()->master()->createOne();

        $this->resumesPage()
            ->mountAction(TestAction::make('createVacancyResume'))
            ->assertFormFieldExists('source_resume_id', static function ($field) use ($master, $ownCopy, $foreign): bool {
                $options = $field->getOptions();

                return [$master->id => 'Роман Нерез · PHP Developer'] === $options
                    && !array_key_exists($ownCopy->resume_id, $options)
                    && !array_key_exists($foreign->id, $options);
            });
    }

    /**
     * @return void
     */
    public function testCreateRequiresSourceResume(): void
    {
        $this->actingAs($this->user);

        $this->resumesPage()
            ->callAction(TestAction::make('createVacancyResume'), data: ['source_resume_id' => null])
            ->assertHasFormErrors(['source_resume_id' => 'required']);

        $this->assertDatabaseCount('vacancy_resume', 0);
    }

    /**
     * @return void
     */
    public function testUnsentCopyActions(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy();

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('preview')->table($copy))
            ->assertActionVisible(TestAction::make('markSent')->table($copy))
            ->assertActionVisible(TestAction::make('edit')->table($copy))
            ->assertActionHasUrl(TestAction::make('edit')->table($copy), ResumeResource::getUrl('edit', ['record' => $copy]))
            ->assertActionVisible(TestAction::make('delete')->table($copy))
            ->assertActionHidden(TestAction::make('unmarkSent')->table($copy));
    }

    /**
     * @return void
     */
    public function testSentCopyActions(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy([], '2026-11-20');

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('preview')->table($copy))
            ->assertActionVisible(TestAction::make('unmarkSent')->table($copy))
            ->assertActionHidden(TestAction::make('markSent')->table($copy))
            ->assertActionHidden(TestAction::make('edit')->table($copy))
            ->assertActionHidden(TestAction::make('delete')->table($copy));
    }

    /**
     * @return void
     */
    public function testCardActionsAreLabelledMenuItems(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy();
        $page = $this->resumesPage();

        foreach (['preview', 'copyText', 'copyJson', 'copyPrompt', 'copyJsonPrompt', 'markSent', 'edit', 'delete'] as $name) {
            $page->assertActionExists(
                TestAction::make($name)->table($copy),
                static fn (Action $action): bool => Action::GROUPED_VIEW === $action->getView() && !$action->hasTooltip() && filled($action->getLabel()),
            );
        }

        $page->assertSeeHtml('fi-dropdown');
    }

    /**
     * @return void
     */
    public function testCardClickDoesNotOpenResume(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy();

        $this->resumesPage()->assertTableActionHidden('open', $copy);

        /** @var ManageVacancyResumes $page */
        $page = $this->resumesPage()->instance();

        $this->assertNull($page->getTable()->getRecordUrl($copy));
    }

    /**
     * @return void
     */
    public function testLockedCopiesCanBeOpenedFromMenu(): void
    {
        $this->actingAs($this->user);
        $sent = $this->copy([], '2026-11-20');
        $sibling = $this->copy();

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('open')->table($sent))
            ->assertActionHasUrl(TestAction::make('open')->table($sent), ResumeResource::getUrl('edit', ['record' => $sent]))
            ->assertActionVisible(TestAction::make('open')->table($sibling))
            ->assertActionHasUrl(TestAction::make('open')->table($sibling), ResumeResource::getUrl('edit', ['record' => $sibling]));
    }

    /**
     * @return void
     */
    public function testSiblingOfSentCopyIsLocked(): void
    {
        $this->actingAs($this->user);
        $this->copy([], '2026-11-20');
        $sibling = $this->copy();

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('preview')->table($sibling))
            ->assertActionVisible(TestAction::make('copyText')->table($sibling))
            ->assertActionVisible(TestAction::make('copyJson')->table($sibling))
            ->assertActionVisible(TestAction::make('copyPrompt')->table($sibling))
            ->assertActionVisible(TestAction::make('copyJsonPrompt')->table($sibling))
            ->assertActionVisible(TestAction::make('open')->table($sibling))
            ->assertActionHidden(TestAction::make('markSent')->table($sibling))
            ->assertActionHidden(TestAction::make('unmarkSent')->table($sibling))
            ->assertActionHidden(TestAction::make('edit')->table($sibling))
            ->assertActionHidden(TestAction::make('delete')->table($sibling));
    }

    /**
     * @return void
     */
    public function testUnmarkSentUnlocksSiblings(): void
    {
        $this->actingAs($this->user);
        $sent = $this->copy([], '2026-11-20');
        $sibling = $this->copy();

        $this->resumesPage()
            ->callAction(TestAction::make('unmarkSent')->table($sent))
            ->assertActionVisible(TestAction::make('markSent')->table($sibling))
            ->assertActionVisible(TestAction::make('edit')->table($sibling))
            ->assertActionVisible(TestAction::make('delete')->table($sibling))
            ->assertActionVisible(TestAction::make('markSent')->table($sent));
    }

    /**
     * @return void
     */
    public function testCopySentByOtherUserDoesNotLockOwnCopies(): void
    {
        $this->actingAs($this->user);
        VacancyResume::factory()->sent()->createOne(['vacancy_id' => $this->vacancy->id]);
        $own = $this->copy();

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('markSent')->table($own))
            ->assertActionVisible(TestAction::make('edit')->table($own))
            ->assertActionVisible(TestAction::make('delete')->table($own))
            ->assertActionVisible('createVacancyResume')
            ->assertActionVisible('createVacancyResumeFromJson');
    }

    /**
     * @return void
     */
    public function testCreateActionsAreHiddenWhileVacancyHasSentCopy(): void
    {
        $this->actingAs($this->user);
        $sent = $this->copy([], '2026-11-20');

        $this->resumesPage()
            ->assertActionHidden('createVacancyResume')
            ->assertActionHidden('createVacancyResumeFromJson')
            ->callAction(TestAction::make('unmarkSent')->table($sent))
            ->assertActionVisible('createVacancyResume')
            ->assertActionVisible('createVacancyResumeFromJson');
    }

    /**
     * @return void
     */
    public function testMarkSentDefaultsToNowAndStoresDateTime(): void
    {
        $this->actingAs($this->user);
        Carbon::setTestNow('2026-11-25 10:30:45');
        $copy = $this->copy();

        $this->resumesPage()
            ->mountAction(TestAction::make('markSent')->table($copy))
            ->assertSchemaStateSet(['sent_at' => '2026-11-25 10:30'])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertSee(['Надіслано 45 секунд тому', '25.11.2026 10:30']);

        $this->assertSame('2026-11-25 10:30:00', $copy->vacancyResume?->refresh()->sent_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testMarkSentRequiresDate(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy();

        $this->resumesPage()
            ->callAction(TestAction::make('markSent')->table($copy), data: ['sent_at' => null])
            ->assertHasFormErrors(['sent_at' => 'required']);

        $this->assertFalse($copy->refresh()->isSent());
    }

    /**
     * @return void
     */
    public function testUnmarkSentClearsDate(): void
    {
        $this->actingAs($this->user);
        $copy = $this->copy([], '2026-11-20');

        $this->resumesPage()
            ->callAction(TestAction::make('unmarkSent')->table($copy))
            ->assertDontSee('Надіслано ');

        $this->assertNull($copy->vacancyResume?->refresh()->sent_at);
    }

    /**
     * @return void
     */
    public function testDeletesCopyKeepingVacancyAndMaster(): void
    {
        $this->actingAs($this->user);
        $master = Resume::factory()->master()->createOne(['user_id' => $this->user->id]);
        $copy = $this->copy();

        $this->resumesPage()
            ->callAction(TestAction::make('delete')->table($copy))
            ->assertCanNotSeeTableRecords([$copy]);

        $this->assertModelMissing($copy);
        $this->assertModelExists($this->vacancy);
        $this->assertModelExists($master);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function sentStateProvider(): array
    {
        return [
            'unsent' => [null],
            'sent' => ['2026-11-20'],
        ];
    }

    /**
     * @param string|null $sentAt
     *
     * @return void
     */
    #[DataProvider('sentStateProvider')]
    public function testCardCopiesResumeTextAndPrompt(string|null $sentAt): void
    {
        $this->actingAs($this->user);
        $this->vacancy->company->update(['name' => 'Acme']);
        $copy = $this->copy(['first_name' => 'Roman', 'last_name' => 'Nerez', 'headline' => 'PHP Developer', 'summary' => null], $sentAt);

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('copyText')->table($copy))
            ->assertActionExists(TestAction::make('copyText')->table($copy), static fn (Action $action): bool => self::handlerCopies($action, "# Roman Nerez\nPHP Developer"))
            ->assertActionVisible(TestAction::make('copyPrompt')->table($copy))
            ->assertActionExists(TestAction::make('copyPrompt')->table($copy), static fn (Action $action): bool => self::handlerCopies($action, 'ATS')
                && self::handlerCopies($action, 'Компанія: Acme')
                && self::handlerCopies($action, '# Roman Nerez')
                && !self::handlerCopies($action, '"first_name": "Roman"'));
    }

    /**
     * @param string|null $sentAt
     *
     * @return void
     */
    #[DataProvider('sentStateProvider')]
    public function testCardCopiesResumeJsonAndJsonPrompt(string|null $sentAt): void
    {
        $this->actingAs($this->user);
        $this->vacancy->company->update(['name' => 'Acme']);
        $copy = $this->copy(['first_name' => 'Roman', 'last_name' => 'Nerez', 'headline' => 'PHP Developer', 'summary' => null], $sentAt);
        $json = app(BuildResumeJsonTask::class)->encode($copy);

        $this->resumesPage()
            ->assertActionVisible(TestAction::make('copyJson')->table($copy))
            ->assertActionExists(TestAction::make('copyJson')->table($copy), static fn (Action $action): bool => self::handlerCopies($action, $json))
            ->assertActionVisible(TestAction::make('copyJsonPrompt')->table($copy))
            ->assertActionExists(TestAction::make('copyJsonPrompt')->table($copy), static fn (Action $action): bool => self::handlerCopies($action, 'Компанія: Acme')
                && self::handlerCopies($action, $json)
                && self::handlerCopies($action, 'Відповідай лише повним JSON-обʼєктом'));
    }

    /**
     * @return void
     */
    public function testCreatesApplicationCopyFromJson(): void
    {
        $this->actingAs($this->user);
        $json = json_encode(['first_name' => 'Роман', 'last_name' => 'Нерез', 'skills' => [['stack' => ['PHP']]]], JSON_THROW_ON_ERROR);

        $this->resumesPage()
            ->callAction(TestAction::make('createVacancyResumeFromJson'), data: ['json' => $json])
            ->assertHasNoFormErrors()
            ->assertNotified('Резюме створено')
            ->assertSee('Роман Нерез');

        $copy = $this->vacancy->resumes()->sole();

        $this->assertSame(ResumeKind::Application, $copy->kind);
        $this->assertSame($this->user->id, $copy->user_id);
        $this->assertFalse($copy->isSent());
    }

    /**
     * @return void
     */
    public function testJsonFieldIsCodeEditor(): void
    {
        $this->actingAs($this->user);

        $this->resumesPage()
            ->mountAction(TestAction::make('createVacancyResumeFromJson'))
            ->assertFormFieldExists('json', 'mountedActionSchema0', static fn (mixed $field): bool => $field instanceof CodeEditor);
    }

    /**
     * @return void
     */
    public function testInvalidJsonCreatesNoCopy(): void
    {
        $this->actingAs($this->user);

        $this->resumesPage()
            ->callAction(TestAction::make('createVacancyResumeFromJson'), data: ['json' => '{"last_name": "Нерез"}'])
            ->assertHasFormErrors(['json'])
            ->assertSchemaStateSet(['json' => "{\n    \"last_name\": \"Нерез\"\n}"], 'mountedActionSchema0');

        $this->assertDatabaseCount('vacancy_resume', 0);
        $this->assertDatabaseCount(Resume::class, 0);
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptModalEmbedsVacancyPrompts(): void
    {
        $this->actingAs($this->user);
        $this->vacancy->company->update(['name' => 'Acme']);
        $this->vacancy->update(['description' => '<p>Потрібен досвід з <strong>Laravel</strong></p>']);
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '## Project Equally']);
        $prompts = [
            'en' => app(BuildCareerReferencePromptTask::class)->run($this->user->id, ResumeLocale::English, $this->vacancy),
            'uk' => app(BuildCareerReferencePromptTask::class)->run($this->user->id, ResumeLocale::Ukrainian, $this->vacancy),
        ];

        $this->assertStringContainsString("Посада: PHP Developer\nКомпанія: Acme\n\nПотрібен досвід з Laravel", $prompts['en']);
        $this->assertStringContainsString('## Project Equally', $prompts['en']);
        $this->assertStringContainsString('"locale": "uk"', $prompts['uk']);

        $this->resumesPage()
            ->assertActionEnabled('copyCareerReferencePrompt')
            ->mountAction('copyCareerReferencePrompt')
            ->assertMountedActionModalSeeHtml(Js::from($prompts)->toHtml())
            ->assertMountedActionModalSee('Скопіювати промт');
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptIsDisabledForWhitespaceReference(): void
    {
        $this->actingAs($this->user);
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => "  \n\n  "]);

        $this->resumesPage()
            ->assertActionVisible('copyCareerReferencePrompt')
            ->assertActionDisabled('copyCareerReferencePrompt');
    }

    /**
     * @return void
     */
    public function testCareerReferencePromptIsHiddenWhileVacancyHasSentCopy(): void
    {
        $this->actingAs($this->user);
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '# Acme']);
        $sent = $this->copy([], '2026-11-20');

        $this->resumesPage()
            ->assertActionHidden('copyCareerReferencePrompt')
            ->callAction(TestAction::make('unmarkSent')->table($sent))
            ->assertActionVisible('copyCareerReferencePrompt')
            ->assertActionEnabled('copyCareerReferencePrompt');
    }

    /**
     * @param Action $action
     * @param string $text
     *
     * @return bool
     */
    private static function handlerCopies(Action $action, string $text): bool
    {
        $handler = (string) $action->getAlpineClickHandler();

        return str_contains($handler, 'navigator.clipboard.writeText(')
            && str_contains($handler, trim(Js::from($text)->toHtml(), '\'"'))
            && str_contains($handler, '.catch(');
    }

    /**
     * @param array<string, mixed> $attributes
     * @param string|null $sentAt
     *
     * @return Resume
     */
    private function copy(array $attributes = [], string|null $sentAt = null): Resume
    {
        $resume = Resume::factory()->application()->createOne(['user_id' => $this->user->id, ...$attributes]);
        VacancyResume::factory()->createOne(['vacancy_id' => $this->vacancy->id, 'resume_id' => $resume->id, 'sent_at' => $sentAt]);

        return $resume;
    }

    /**
     * @return Testable
     */
    private function resumesPage(): Testable
    {
        return Livewire::test(ManageVacancyResumes::class, ['record' => $this->vacancy->id]);
    }
}
