<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Models;

use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use Illuminate\Database\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CareerReference::class)]
final class CareerReferenceTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFactoryCreatesReferenceOfUser(): void
    {
        $reference = CareerReference::factory()->createOne();

        $this->assertSame($reference->user_id, $reference->user->id);
        $this->assertNotSame('', $reference->refresh()->content);
    }

    /**
     * @return void
     */
    public function testUserHasAtMostOneReference(): void
    {
        $reference = CareerReference::factory()->createOne();

        $this->expectException(UniqueConstraintViolationException::class);

        CareerReference::factory()->createOne(['user_id' => $reference->user_id]);
    }

    /**
     * @return void
     */
    public function testDeletingUserDeletesItsReference(): void
    {
        $reference = CareerReference::factory()->createOne();
        $other = CareerReference::factory()->createOne();

        $reference->user->delete();

        $this->assertModelMissing($reference);
        $this->assertModelExists($other);
    }

    /**
     * @return void
     */
    public function testWhitespaceOnlyReferenceIsBlank(): void
    {
        $this->assertTrue(CareerReference::factory()->makeOne(['content' => " \n\t "])->isBlank());
        $this->assertFalse(CareerReference::factory()->makeOne(['content' => '# Acme'])->isBlank());
    }
}
