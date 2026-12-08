<?php

namespace App\Containers\AppSection\Vacancy\Tests\Functional\Filament\Widgets;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\FunctionalTestCase;
use App\Containers\AppSection\Vacancy\UI\Filament\Widgets\ApplicationActivityWidget;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

use function Safe\preg_match_all;

#[CoversClass(ApplicationActivityWidget::class)]
final class ApplicationActivityWidgetTest extends FunctionalTestCase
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
        $this->travelTo('2026-12-12 10:00:00');
    }

    /**
     * @return void
     */
    public function testShowsEmptyMapWithoutApplications(): void
    {
        $widget = Livewire::test(ApplicationActivityWidget::class)
            ->assertSee('Активність відгуків')
            ->assertSee('0 відгуків за останній рік');

        $this->assertSame(0, $this->countActiveCells($widget->html()));
    }

    /**
     * @return void
     */
    public function testShowsSentApplication(): void
    {
        $this->createCopy($this->user, '2026-12-10');

        $widget = Livewire::test(ApplicationActivityWidget::class)
            ->assertSee('1 відгук за останній рік')
            ->assertSeeHtml('title="1 відгук · 10 груд. 2026"')
            ->assertSeeHtml('<li>10 груд. 2026: 1 відгук</li>');

        $this->assertSame(1, $this->countActiveCells($widget->html()));
    }

    /**
     * @return void
     */
    public function testShowsApplicationSentEarlierToday(): void
    {
        $this->createCopy($this->user, '2026-12-12 09:00:00');

        $widget = Livewire::test(ApplicationActivityWidget::class)
            ->assertSee('1 відгук за останній рік')
            ->assertSeeHtml('title="1 відгук · 12 груд. 2026"');

        $this->assertSame(1, $this->countActiveCells($widget->html()));
    }

    /**
     * @return void
     */
    public function testIgnoresApplicationsOfOtherUsers(): void
    {
        $this->createCopy(User::factory()->createOne(), '2026-12-10');

        Livewire::test(ApplicationActivityWidget::class)
            ->assertSee('0 відгуків за останній рік')
            ->assertDontSeeHtml('title="1 відгук · 10 груд. 2026"');
    }

    /**
     * @return void
     */
    public function testDashboardShowsWidget(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Активність відгуків');
    }

    /**
     * @param string $html
     *
     * @return int
     */
    private function countActiveCells(string $html): int
    {
        return preg_match_all('/data-level="[1-4]"\s+title=/', $html);
    }

    /**
     * @param User $user
     * @param string $sentAt
     *
     * @return VacancyResume
     */
    private function createCopy(User $user, string $sentAt): VacancyResume
    {
        return VacancyResume::factory()->createOne([
            'vacancy_id' => Vacancy::factory()->createOne()->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $user->id])->id,
            'sent_at' => $sentAt,
        ]);
    }
}
