<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Pages;

use App\Containers\AppSection\Resume\Actions\UpdateCareerReferenceAction;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Pages\EditCareerReference;
use App\Containers\AppSection\User\Models\User;
use Filament\Forms\Components\MarkdownEditor;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(EditCareerReference::class)]
final class EditCareerReferenceTest extends FunctionalTestCase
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
    }

    /**
     * @return void
     */
    public function testNavigationLeadsToPageRightAfterResumes(): void
    {
        $this->actingAs($this->user);

        $this->assertSame(url('/admin/career-reference'), EditCareerReference::getUrl());

        $this->get('/admin/career-reference')
            ->assertOk()
            ->assertSeeInOrder(['Резюме', 'Довідник досвіду'])
            ->assertSee('Зберегти');
    }

    /**
     * @return void
     */
    public function testEditorIsFilledWithOwnReferenceOnly(): void
    {
        $this->actingAs($this->user);
        CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '# Acme']);
        CareerReference::factory()->createOne(['content' => '# Globex']);

        Livewire::test(EditCareerReference::class)
            ->assertSchemaStateSet(['content' => '# Acme'])
            ->assertFormFieldExists('content', static fn (mixed $field): bool => $field instanceof MarkdownEditor)
            ->assertDontSee('# Globex');
    }

    /**
     * @return void
     */
    public function testEditorIsEmptyWithoutReference(): void
    {
        $this->actingAs($this->user);

        Livewire::test(EditCareerReference::class)
            ->assertSchemaStateSet(['content' => '']);
    }

    /**
     * @return void
     */
    public function testSavesReferenceWithNotificationKeepingForeignReference(): void
    {
        $this->actingAs($this->user);
        $foreign = CareerReference::factory()->createOne(['content' => '# Globex']);

        Livewire::test(EditCareerReference::class)
            ->fillForm(['content' => '## Project Equally'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Збережено');

        $this->assertSame('## Project Equally', CareerReference::query()->where('user_id', $this->user->id)->sole()->content);
        $this->assertSame('# Globex', $foreign->refresh()->content);
    }

    /**
     * @return void
     */
    public function testClearingEditorSavesEmptyReference(): void
    {
        $this->actingAs($this->user);
        $reference = CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '# Acme']);

        Livewire::test(EditCareerReference::class)
            ->fillForm(['content' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('', $reference->refresh()->content);
    }

    /**
     * @return void
     */
    public function testTooLongTextIsRejectedWithFieldError(): void
    {
        $this->actingAs($this->user);
        $reference = CareerReference::factory()->createOne(['user_id' => $this->user->id, 'content' => '# Acme']);

        Livewire::test(EditCareerReference::class)
            ->fillForm(['content' => str_repeat('a', UpdateCareerReferenceAction::MAX_LENGTH + 1)])
            ->call('save')
            ->assertHasFormErrors(['content'])
            ->assertNotNotified('Збережено');

        $this->assertSame('# Acme', $reference->refresh()->content);
    }

    /**
     * @return void
     */
    public function testGuestIsRedirectedToLogin(): void
    {
        $this->get('/admin/career-reference')
            ->assertRedirect('/admin/login');
    }
}
