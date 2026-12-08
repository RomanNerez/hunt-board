<?php

namespace App\Containers\AppSection\Vacancy\Tests\Functional\Filament\Resources\Vacancies\Pages;

use App\Containers\AppSection\Company\Models\Company;
use App\Containers\AppSection\Contact\Models\Contact;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Status\Enums\StatusColor;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Enums\Currency;
use App\Containers\AppSection\Vacancy\Enums\WorkFormat;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Models\VacancyNote;
use App\Containers\AppSection\Vacancy\Tests\FunctionalTestCase;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions\ChangeStatusAction;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Pages\ManageVacancyResumes;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Pages\ViewVacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Schemas\VacancyInfolist;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Schemas\VacancyStatusDateFields;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use App\Containers\AppSection\VacancySource\Models\VacancySource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ViewVacancy::class)]
#[CoversClass(VacancyInfolist::class)]
#[CoversClass(ChangeStatusAction::class)]
#[CoversClass(VacancyStatusDateFields::class)]
final class ViewVacancyTest extends FunctionalTestCase
{
    /**
     * @var \Closure
     */
    private \Closure $undoRepeaterFake;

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

        $this->undoRepeaterFake = Repeater::fake();
        $this->user = User::factory()->createOne();
        $this->actingAs($this->user);
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        ($this->undoRepeaterFake)();

        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testSubNavigationHasActiveOverviewNotesAndResumesItems(): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);

        $this->get(VacancyResource::getUrl('view', ['record' => $vacancy]))
            ->assertOk()
            ->assertSeeInOrder(['fi-page-sub-navigation-tabs', 'aria-current="page"', 'Огляд', VacancyResource::getUrl('notes', ['record' => $vacancy]), 'Нотатки', VacancyResource::getUrl('resumes', ['record' => $vacancy]), 'Резюме'], false)
            ->assertDontSee('fi-page-sub-navigation-sidebar', false)
            ->assertDontSee('Редагування');
    }

    /**
     * @return void
     */
    public function testTitleAndBreadcrumbsContainVacancyTitle(): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);

        /** @var ViewVacancy $page */
        $page = Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])->instance();

        $this->assertStringContainsString('PHP Developer', (string) $page->getTitle());
        $this->assertContains('PHP Developer', $page->getBreadcrumbs());
    }

    /**
     * @return void
     */
    public function testShowsAllAttributes(): void
    {
        $vacancy = Vacancy::factory()
            ->hasAttached(VacancySource::factory()->state(['name' => 'DOU']), ['url' => 'https://jobs.dou.ua/companies/macpaw/vacancies/123/'])
            ->createOne([
                'title' => 'Senior PHP Developer',
                'company_id' => Company::factory()->createOne(['name' => 'MacPaw'])->id,
                'status_id' => Status::factory()->createOne(['name' => 'Applied', 'color' => StatusColor::BLUE])->id,
                'description' => '<p>Ми шукаємо <strong>PHP</strong>-розробника</p><ul><li>Laravel</li></ul><script>alert(1)</script>',
                'location' => 'Київ',
                'work_format' => WorkFormat::HYBRID,
                'salary_min' => 4000,
                'salary_max' => 5500,
                'currency' => Currency::USD,
                'next_action_at' => '2026-11-25 10:00:00',
            ]);
        $this->createCopy($vacancy, '2026-11-20');

        $page = Livewire::test(ViewVacancy::class, ['record' => $vacancy->id]);

        $this->assertMatchesRegularExpression('/fi-section-header-heading"\s*>\s*Опис\s*</u', $page->html());
        $this->assertDoesNotMatchRegularExpression('/fi-section-header-heading"\s*>\s*Нотатки\s*</u', $page->html());

        $page
            ->assertSee(['Senior PHP Developer', 'MacPaw', 'DOU', 'Київ', 'Гібрид', '4 000–5 500 USD', '20.11.2026', '25.11.2026 10:00'])
            ->assertSeeHtml(StatusColor::BLUE->renderBadge('Applied')->toHtml())
            ->assertSeeHtml('href="https://jobs.dou.ua/companies/macpaw/vacancies/123/"')
            ->assertSeeHtml('target="_blank"')
            ->assertSeeHtml('<p>Ми шукаємо <strong>PHP</strong>-розробника</p><ul><li>Laravel</li></ul>')
            ->assertDontSeeHtml('<script>alert(1)</script>');
    }

    /**
     * @return void
     */
    public function testAppliedDateFollowsMarkingCopySent(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $this->starterStatus('Відгукнувся')->id,
            'next_action_at' => '2026-11-25 10:00:00',
        ]);
        $copy = $this->createCopy($vacancy);

        Livewire::test(ManageVacancyResumes::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('markSent')->table($copy->resume), data: ['sent_at' => '2026-11-20'])
            ->assertHasNoFormErrors();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['Дата відгуку', '20.11.2026', 'Нагадати', '25.11.2026 10:00']);

        Livewire::test(ManageVacancyResumes::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('unmarkSent')->table($copy->resume));

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['Дата відгуку', '—', 'Нагадати', '25.11.2026 10:00'])
            ->assertDontSee('20.11.2026');
    }

    /**
     * @return void
     */
    public function testAppliedDateIgnoresCopiesSentByOtherUsers(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        VacancyResume::factory()->sent()->createOne(['vacancy_id' => $vacancy->id]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertDontSee('20.11.2026');
    }

    /**
     * @return void
     */
    public function testShowsSourcesWithLinksOpeningInNewTab(): void
    {
        $vacancy = Vacancy::factory()
            ->hasAttached(VacancySource::factory()->state(['name' => 'DOU']), ['url' => 'https://jobs.dou.ua/vacancies/123/'])
            ->hasAttached(VacancySource::factory()->state(['name' => 'LinkedIn']), ['url' => null])
            ->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['DOU', 'https://jobs.dou.ua/vacancies/123/', 'LinkedIn'])
            ->assertSeeHtml('href="https://jobs.dou.ua/vacancies/123/"');

        $html = (string) $this->get(VacancyResource::getUrl('view', ['record' => $vacancy]))->getContent();

        $this->assertSame(1, substr_count($html, 'target="_blank"'));
        $this->assertSame(1, substr_count($html, 'href="https://'));
    }

    /**
     * @return void
     */
    public function testShowsDashForEmptyAttributes(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSee('—');
    }

    /**
     * @return void
     */
    public function testEditActionOpensSlideOverWithCurrentValues(): void
    {
        $applied = Status::factory()->createOne(['name' => 'Applied']);
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer', 'status_id' => $applied->id]);

        $component = Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertActionMounted(TestAction::make('edit'))
            ->assertSchemaStateSet(['title' => 'PHP Developer', 'status_id' => $applied->id]);

        /** @var ViewVacancy $page */
        $page = $component->instance();

        $this->assertTrue((bool) $page->getMountedAction()?->isModalSlideOver());
    }

    /**
     * @return void
     */
    public function testEditFormHasNoAppliedAtField(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertFormFieldExists('next_action_at', 'mountedActionSchema0')
            ->assertFormFieldDoesNotExist('applied_at', 'mountedActionSchema0');
    }

    /**
     * @return void
     */
    public function testEditChangesLocationAndRefreshesOverview(): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer', 'location' => 'Київ']);
        $this->createCopy($vacancy, '2026-11-20');

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['location' => 'Львів'])
            ->assertHasNoFormErrors()
            ->assertActionNotMounted(TestAction::make('edit'))
            ->assertSee(['20.11.2026', 'Львів'])
            ->assertDontSee('Київ')
            ->assertNoRedirect();

        $this->assertDatabaseHas(Vacancy::class, ['id' => $vacancy->id, 'location' => 'Львів']);
    }

    /**
     * @return void
     */
    public function testEditFormHasNoStatusField(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertFormFieldHidden('status_id', 'mountedActionSchema0');
    }

    /**
     * @return void
     */
    public function testEditMovingEventDateRecalculatesReminder(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $this->starterStatus('HR-скринінг')->id,
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
        ]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertFormFieldVisible('event_at', 'mountedActionSchema0')
            ->fillForm(['event_at' => '2026-12-13 11:00:00'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $vacancy->refresh();

        $this->assertSame('2026-12-13 11:00:00', $vacancy->event_at?->toDateTimeString());
        $this->assertSame('2026-12-16 11:00:00', $vacancy->next_action_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testEditKeepsManualReminder(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $this->starterStatus('Відгукнувся')->id,
            'next_action_at' => '2026-12-17 09:00:00',
        ]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['next_action_at' => '2026-12-20 09:00:00'])
            ->assertHasNoFormErrors();

        $this->assertSame('2026-12-20 09:00:00', $vacancy->refresh()->next_action_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testChangeStatusModalPrefillsCurrentStatus(): void
    {
        $applied = $this->starterStatus('Відгукнувся');
        $vacancy = Vacancy::factory()->createOne(['status_id' => $applied->id]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertActionExists(TestAction::make('changeStatus'))
            ->mountAction(TestAction::make('changeStatus'))
            ->assertSchemaStateSet(['status_id' => $applied->id], 'mountedActionSchema0');
    }

    /**
     * @return void
     */
    public function testChangeStatusModalIsBeforeEditInHeader(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        /** @var ViewVacancy $page */
        $page = Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])->instance();
        $names = array_values(array_map(static fn (Action|ActionGroup $action): string|null => $action instanceof Action ? $action->getName() : null, $page->getCachedHeaderActions()));

        $this->assertSame(['changeStatus', 'edit'], array_values(array_intersect($names, ['changeStatus', 'edit'])));
    }

    /**
     * @return void
     */
    public function testChangesStatusAndRefreshesOverview(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $offer = $this->starterStatus('Офер');
        $vacancy = Vacancy::factory()->createOne(['status_id' => $this->starterStatus('Відгукнувся')->id]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('changeStatus'))
            ->fillForm(['status_id' => $offer->id])
            ->assertFormFieldHidden('event_at', 'mountedActionSchema0')
            ->assertSchemaStateSet(['next_action_at' => '2026-12-12 10:00'], 'mountedActionSchema0')
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertSeeHtml($offer->color->renderBadge('Офер')->toHtml());

        $vacancy->refresh();

        $this->assertSame($offer->id, $vacancy->status_id);
        $this->assertSame('2026-12-12 10:00:00', $vacancy->next_action_at?->toDateTimeString());
        $this->assertDatabaseHas(VacancyNote::class, ['vacancy_id' => $vacancy->id, 'title' => 'Статус: Офер']);
    }

    /**
     * @return void
     */
    public function testChangeStatusRequiresEventDate(): void
    {
        $applied = $this->starterStatus('Відгукнувся');
        $vacancy = Vacancy::factory()->createOne(['status_id' => $applied->id]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('changeStatus'), data: ['status_id' => $this->starterStatus('HR-скринінг')->id])
            ->assertHasFormErrors(['event_at' => 'required']);

        $this->assertSame($applied->id, $vacancy->refresh()->status_id);
        $this->assertDatabaseMissing(VacancyNote::class, ['vacancy_id' => $vacancy->id]);
    }

    /**
     * @return void
     */
    public function testChangeStatusSuggestsReminderAndKeepsCustomOneWithNote(): void
    {
        $vacancy = Vacancy::factory()->createOne(['status_id' => $this->starterStatus('Відгукнувся')->id]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('changeStatus'))
            ->fillForm(['status_id' => $this->starterStatus('HR-скринінг')->id, 'event_at' => '2026-12-12 14:00:00'])
            ->assertSchemaStateSet(['next_action_at' => '2026-12-15 14:00'], 'mountedActionSchema0')
            ->fillForm(['next_action_at' => '2026-12-19 10:00:00', 'comment' => 'Zoom з Ольгою'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $vacancy->refresh();
        $note = VacancyNote::query()->where('vacancy_id', $vacancy->id)->sole();

        $this->assertSame('2026-12-12 14:00:00', $vacancy->event_at?->toDateTimeString());
        $this->assertSame('2026-12-19 10:00:00', $vacancy->next_action_at?->toDateTimeString());
        $this->assertSame('Статус: HR-скринінг', $note->title);
        $this->assertSame('<p>Подія: 12.12.2026 14:00</p><p>Zoom з Ольгою</p>', $note->body);
    }

    /**
     * @return void
     */
    public function testFinalStatusHidesAndClearsDates(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $this->starterStatus('Технічна співбесіда')->id,
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
        ]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('changeStatus'))
            ->fillForm(['status_id' => $this->starterStatus('Відмова')->id])
            ->assertFormFieldHidden('event_at', 'mountedActionSchema0')
            ->assertFormFieldHidden('next_action_at', 'mountedActionSchema0')
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $vacancy->refresh();

        $this->assertNull($vacancy->event_at);
        $this->assertNull($vacancy->next_action_at);
    }

    /**
     * @return void
     */
    public function testOverviewShowsStatusDates(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $this->starterStatus('HR-скринінг')->id,
            'status_changed_at' => '2026-12-10 10:00:00',
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
        ]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['Статус змінено', '10.12.2026 10:00', 'Подія', '12.12.2026 14:00', 'Нагадати', '15.12.2026 14:00']);
    }

    /**
     * @param string $name
     *
     * @return Status
     */
    private function starterStatus(string $name): Status
    {
        return Status::query()->where('name', $name)->sole();
    }

    /**
     * @return void
     */
    public function testEditShowsCurrentSourcesAndKeepsTheirLinksOnResave(): void
    {
        $dou = VacancySource::factory()->createOne(['name' => 'DOU']);
        $linkedIn = VacancySource::factory()->createOne(['name' => 'LinkedIn']);
        $vacancy = Vacancy::factory()
            ->hasAttached($dou, ['url' => 'https://jobs.dou.ua/vacancies/123/'])
            ->hasAttached($linkedIn, ['url' => null])
            ->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertSchemaStateSet(['sources' => [
                ['vacancy_source_id' => $dou->id, 'url' => 'https://jobs.dou.ua/vacancies/123/'],
                ['vacancy_source_id' => $linkedIn->id, 'url' => null],
            ]])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('vacancy_vacancy_source', 2);
        $this->assertDatabaseHas('vacancy_vacancy_source', ['vacancy_id' => $vacancy->id, 'vacancy_source_id' => $dou->id, 'url' => 'https://jobs.dou.ua/vacancies/123/']);
        $this->assertDatabaseHas('vacancy_vacancy_source', ['vacancy_id' => $vacancy->id, 'vacancy_source_id' => $linkedIn->id, 'url' => null]);
    }

    /**
     * @return void
     */
    public function testEditRemovesSourceRow(): void
    {
        $dou = VacancySource::factory()->createOne(['name' => 'DOU']);
        $linkedIn = VacancySource::factory()->createOne(['name' => 'LinkedIn']);
        $vacancy = Vacancy::factory()
            ->hasAttached($dou, ['url' => 'https://jobs.dou.ua/vacancies/123/'])
            ->hasAttached($linkedIn, ['url' => 'https://www.linkedin.com/jobs/view/456/'])
            ->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['sources' => [
                ['vacancy_source_id' => $dou->id, 'url' => 'https://jobs.dou.ua/vacancies/123/'],
            ]])
            ->assertHasNoFormErrors()
            ->assertDontSee('LinkedIn');

        $this->assertSame([$dou->id], $vacancy->vacancySources()->pluck('vacancy_sources.id')->all());
        $this->assertModelExists($linkedIn);
    }

    /**
     * @return void
     */
    public function testEditRemovingAllSourceRowsLeavesVacancyWithoutSources(): void
    {
        $vacancy = Vacancy::factory()
            ->hasAttached(VacancySource::factory()->count(2), ['url' => null])
            ->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['sources' => []])
            ->assertHasNoFormErrors();

        $this->assertModelExists($vacancy);
        $this->assertDatabaseMissing('vacancy_vacancy_source', ['vacancy_id' => $vacancy->id]);
    }

    /**
     * @return void
     */
    public function testEditRejectsClearedTitle(): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['title' => ''])
            ->assertHasFormErrors(['title' => 'required']);

        $this->assertDatabaseHas(Vacancy::class, ['id' => $vacancy->id, 'title' => 'PHP Developer']);
    }

    /**
     * @return void
     */
    public function testEditStoresFormattedDescription(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['description' => '<p>Стек: <strong>Laravel</strong></p>'])
            ->assertHasNoFormErrors()
            ->assertSeeHtml('<strong>Laravel</strong>');

        $this->assertSame('<p>Стек: <strong>Laravel</strong></p>', $vacancy->refresh()->description);
    }

    /**
     * @return void
     */
    public function testShowsContactsWithSourceLinksOpeningInNewTab(): void
    {
        $contact = Contact::factory()
            ->hasAttached(VacancySource::factory()->state(['name' => 'LinkedIn']), ['url' => 'https://www.linkedin.com/in/olena-koval/'])
            ->hasAttached(VacancySource::factory()->state(['name' => 'Telegram']), ['url' => null])
            ->createOne(['name' => 'Олена Коваль']);
        $vacancy = Vacancy::factory()->hasAttached($contact)->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['Контакти', 'Олена Коваль', 'LinkedIn', 'https://www.linkedin.com/in/olena-koval/', 'Telegram', 'Умови'])
            ->assertSeeHtml('href="https://www.linkedin.com/in/olena-koval/"');

        $html = (string) $this->get(VacancyResource::getUrl('view', ['record' => $vacancy]))->getContent();

        $this->assertSame(1, substr_count($html, 'target="_blank"'));
        $this->assertSame(1, substr_count($html, 'href="https://'));
    }

    /**
     * @return void
     */
    public function testShowsDashForVacancyWithoutContacts(): void
    {
        $vacancy = Vacancy::factory()
            ->hasAttached(VacancySource::factory()->state(['name' => 'DOU']), ['url' => 'https://jobs.dou.ua/vacancies/123/'])
            ->createOne(['salary_min' => 4000, 'salary_max' => 5500, 'currency' => Currency::USD]);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->assertSeeInOrder(['DOU', 'Контакти', '—', 'Умови', '4 000–5 500 USD']);
    }

    /**
     * @return void
     */
    public function testEditShowsCurrentContacts(): void
    {
        $olena = Contact::factory()->createOne(['name' => 'Олена Коваль']);
        $andrii = Contact::factory()->createOne(['name' => 'Андрій Мельник']);
        $vacancy = Vacancy::factory()->hasAttached($olena)->hasAttached($andrii)->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('edit'))
            ->assertSchemaStateSet(['contacts' => [$andrii->id, $olena->id]]);
    }

    /**
     * @return void
     */
    public function testEditRemovesContactAndKeepsItInDirectory(): void
    {
        $olena = Contact::factory()->createOne(['name' => 'Олена Коваль']);
        $andrii = Contact::factory()->createOne(['name' => 'Андрій Мельник']);
        $vacancy = Vacancy::factory()->hasAttached($olena)->hasAttached($andrii)->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('edit'), data: ['contacts' => [$olena->id]])
            ->assertHasNoFormErrors()
            ->assertDontSee('Андрій Мельник');

        $this->assertSame([$olena->id], $vacancy->contacts()->pluck('contacts.id')->all());
        $this->assertModelExists($andrii);
    }

    /**
     * @return void
     */
    public function testDeletingVacancyKeepsItsContacts(): void
    {
        $contact = Contact::factory()->createOne(['name' => 'Олена Коваль']);
        $vacancy = Vacancy::factory()->hasAttached($contact)->createOne(['title' => 'PHP Developer']);

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('delete'));

        $this->assertModelMissing($vacancy);
        $this->assertModelExists($contact);
        $this->assertDatabaseMissing('contact_vacancy', ['contact_id' => $contact->id]);
    }

    /**
     * @return void
     */
    public function testDeletingVacancyDeletesOnlyItsNotes(): void
    {
        $vacancy = Vacancy::factory()->createOne(['title' => 'PHP Developer']);
        $notes = VacancyNote::factory()->count(2)->create(['vacancy_id' => $vacancy->id]);
        $foreignNote = VacancyNote::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('delete'));

        $this->assertModelMissing($vacancy);
        $notes->each(fn (VacancyNote $note) => $this->assertModelMissing($note));
        $this->assertModelExists($foreignNote);
    }

    /**
     * @return void
     */
    public function testDeletesVacancyAndRedirectsToTable(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->callAction(TestAction::make('delete'))
            ->assertRedirect(VacancyResource::getUrl('index'));

        $this->assertModelMissing($vacancy);
    }

    /**
     * @return void
     */
    public function testCancellingDeleteKeepsVacancy(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        Livewire::test(ViewVacancy::class, ['record' => $vacancy->id])
            ->mountAction(TestAction::make('delete'))
            ->assertActionMounted(TestAction::make('delete'))
            ->unmountAction()
            ->assertNoRedirect();

        $this->assertModelExists($vacancy);
    }

    /**
     * @param Vacancy $vacancy
     * @param string|null $sentAt
     *
     * @return VacancyResume
     */
    private function createCopy(Vacancy $vacancy, string|null $sentAt = null): VacancyResume
    {
        return VacancyResume::factory()->createOne([
            'vacancy_id' => $vacancy->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $this->user->id])->id,
            'sent_at' => $sentAt,
        ]);
    }
}
