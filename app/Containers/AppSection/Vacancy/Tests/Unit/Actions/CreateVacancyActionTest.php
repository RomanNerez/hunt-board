<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Actions;

use App\Containers\AppSection\Company\Models\Company;
use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Actions\CreateVacancyAction;
use App\Containers\AppSection\Vacancy\Enums\Currency;
use App\Containers\AppSection\Vacancy\Enums\WorkFormat;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use App\Containers\AppSection\VacancySource\Models\VacancySource;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CreateVacancyAction::class)]
final class CreateVacancyActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testCreatesVacancyWithRequiredAttributesOnly(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $macPaw = Company::factory()->createOne(['name' => 'MacPaw']);
        $applied = Status::factory()->createOne(['name' => 'Applied']);

        $vacancy = app(CreateVacancyAction::class)->run([
            'company_id' => $macPaw->id,
            'status_id' => $applied->id,
            'title' => 'Senior PHP Developer',
        ]);

        $this->assertSame('Senior PHP Developer', $vacancy->title);
        $this->assertTrue($vacancy->relationLoaded('company'));
        $this->assertTrue($vacancy->relationLoaded('status'));
        $this->assertTrue($vacancy->relationLoaded('vacancySources'));
        $this->assertSame('MacPaw', $vacancy->company->name);
        $this->assertSame('Applied', $vacancy->status->name);
        $this->assertCount(0, $vacancy->vacancySources);
        $this->assertDatabaseHas('vacancies', [
            'id' => $vacancy->id,
            'description' => null,
            'work_format' => null,
            'salary_min' => null,
            'currency' => null,
            'event_at' => null,
            'next_action_at' => null,
        ]);
        $this->assertSame('2026-12-10 10:00:00', $vacancy->status_changed_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testCreatesVacancyWithEventDateAndSuggestedNextAction(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->followUpDays(3)->createOne(['name' => 'Screening']);

        $vacancy = app(CreateVacancyAction::class)->run([
            'company_id' => Company::factory()->createOne()->id,
            'status_id' => $screening->id,
            'title' => 'PHP Developer',
            'event_at' => '2026-12-12 14:00:00',
        ]);

        $this->assertSame('2026-12-12 14:00:00', $vacancy->event_at?->toDateTimeString());
        $this->assertSame('2026-12-15 14:00:00', $vacancy->next_action_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testRejectsVacancyWithoutRequiredEventDate(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->createOne(['name' => 'Screening']);

        try {
            app(CreateVacancyAction::class)->run([
                'company_id' => Company::factory()->createOne()->id,
                'status_id' => $screening->id,
                'title' => 'PHP Developer',
            ]);
            $this->fail('Vacancy without required event date was created.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('event_at', $exception->errors());
        }

        $this->assertDatabaseMissing('vacancies', ['title' => 'PHP Developer']);
    }

    /**
     * @return void
     */
    public function testIgnoresStatusChangedAtFromInput(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));

        $vacancy = app(CreateVacancyAction::class)->run([
            'company_id' => Company::factory()->createOne()->id,
            'status_id' => Status::factory()->createOne()->id,
            'title' => 'PHP Developer',
            'status_changed_at' => '2020-01-01 00:00:00',
        ]);

        $this->assertSame('2026-12-10 10:00:00', $vacancy->status_changed_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testCreatesVacancyWithAllAttributes(): void
    {
        $macPaw = Company::factory()->createOne(['name' => 'MacPaw']);
        $applied = Status::factory()->createOne(['name' => 'Applied']);
        $dou = VacancySource::factory()->createOne(['name' => 'DOU']);

        $vacancy = app(CreateVacancyAction::class)->run([
            'company_id' => $macPaw->id,
            'status_id' => $applied->id,
            'title' => 'Senior PHP Developer',
            'sources' => [['vacancy_source_id' => $dou->id, 'url' => 'https://jobs.dou.ua/companies/macpaw/vacancies/123/']],
            'description' => "Про проєкт.\n\nВимоги.",
            'location' => 'Київ',
            'work_format' => WorkFormat::HYBRID,
            'salary_min' => 4000,
            'salary_max' => 5500,
            'currency' => Currency::USD,
            'next_action_at' => '2026-11-25 10:00:00',
        ]);

        $vacancy->refresh();

        $this->assertSame(['DOU'], $vacancy->vacancySources->pluck('name')->all());
        $this->assertDatabaseHas('vacancy_vacancy_source', ['vacancy_id' => $vacancy->id, 'vacancy_source_id' => $dou->id, 'url' => 'https://jobs.dou.ua/companies/macpaw/vacancies/123/']);
        $this->assertSame("Про проєкт.\n\nВимоги.", $vacancy->description);
        $this->assertSame('Київ', $vacancy->location);
        $this->assertSame(WorkFormat::HYBRID, $vacancy->work_format);
        $this->assertSame(4000, $vacancy->salary_min);
        $this->assertSame(5500, $vacancy->salary_max);
        $this->assertSame(Currency::USD, $vacancy->currency);
        $this->assertSame('2026-11-25 10:00:00', $vacancy->next_action_at?->toDateTimeString());
    }
}
