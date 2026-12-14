<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use App\Containers\AppSection\Resume\Actions\UpdateCareerReferenceAction;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UpdateCareerReferenceAction::class)]
final class UpdateCareerReferenceActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testSavesReferenceOfUser(): void
    {
        $user = User::factory()->createOne();
        $content = "## Project Equally\n\n- Laravel\n";

        $reference = app(UpdateCareerReferenceAction::class)->run($user->id, $content);

        $this->assertSame($user->id, $reference->user_id);
        $this->assertSame($content, $reference->refresh()->content);
    }

    /**
     * @return void
     */
    public function testEmptyTextClearsReference(): void
    {
        $reference = CareerReference::factory()->createOne(['content' => '# Acme']);

        app(UpdateCareerReferenceAction::class)->run($reference->user_id, '');

        $this->assertSame('', $reference->refresh()->content);
    }

    /**
     * @return void
     */
    public function testAcceptsTextAtLimit(): void
    {
        $reference = CareerReference::factory()->createOne();

        app(UpdateCareerReferenceAction::class)->run($reference->user_id, str_repeat('я', UpdateCareerReferenceAction::MAX_LENGTH));

        $this->assertSame(UpdateCareerReferenceAction::MAX_LENGTH, mb_strlen($reference->refresh()->content));
    }

    /**
     * @return void
     */
    public function testRejectsTooLongTextKeepingSavedReference(): void
    {
        $reference = CareerReference::factory()->createOne(['content' => '# Acme']);

        try {
            app(UpdateCareerReferenceAction::class)->run($reference->user_id, str_repeat('я', UpdateCareerReferenceAction::MAX_LENGTH + 1));
            $this->fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('content', $exception->errors());
        }

        $this->assertSame('# Acme', $reference->refresh()->content);
    }
}
