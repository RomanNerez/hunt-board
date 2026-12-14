<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tasks\FindUserCareerReferenceTask;
use App\Containers\AppSection\Resume\Tasks\SaveCareerReferenceTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\User\Models\User;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FindUserCareerReferenceTask::class)]
#[CoversClass(SaveCareerReferenceTask::class)]
final class CareerReferenceTasksTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFindsOnlyOwnReference(): void
    {
        $own = CareerReference::factory()->createOne();
        CareerReference::factory()->createOne();

        $this->assertTrue(app(FindUserCareerReferenceTask::class)->run($own->user_id)?->is($own));
        $this->assertNull(app(FindUserCareerReferenceTask::class)->run(User::factory()->createOne()->id));
    }

    /**
     * @return void
     */
    public function testFirstSaveCreatesReference(): void
    {
        $user = User::factory()->createOne();

        $reference = app(SaveCareerReferenceTask::class)->run($user->id, '# Acme');

        $this->assertSame($user->id, $reference->user_id);
        $this->assertSame('# Acme', $reference->refresh()->content);
        $this->assertDatabaseCount(CareerReference::class, 1);
    }

    /**
     * @return void
     */
    public function testNextSaveReplacesContentAndKeepsForeignReference(): void
    {
        $own = CareerReference::factory()->createOne(['content' => '# Acme']);
        $foreign = CareerReference::factory()->createOne(['content' => '# Globex']);

        $saved = app(SaveCareerReferenceTask::class)->run($own->user_id, '# Initech');

        $this->assertTrue($saved->is($own));
        $this->assertSame('# Initech', $own->refresh()->content);
        $this->assertSame('# Globex', $foreign->refresh()->content);
        $this->assertDatabaseCount(CareerReference::class, 2);
    }
}
