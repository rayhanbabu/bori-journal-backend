<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * POST {school}/editor/reviewer-remove
 *
 * Uses its own in-memory database, so the development database is never touched.
 * Staff login is not tested here, so middleware is off.
 */
class EditorReviewerRemoveTest extends TestCase
{
    private const SCHOOL = 'test-school';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('reviewer_author_id');
            $table->unsignedInteger('review_step');
            $table->string('review_status');
            $table->timestamps();
        });

        $this->withoutMiddleware();
    }

    /** @dataProvider removableStatuses */
    public function test_removes_only_the_matching_assignment(string $status): void
    {
        $id = $this->assignment(['review_status' => $status]);
        $this->assignment(['reviewer_author_id' => 3]);
        $this->assignment(['submission_id' => 6]);
        $this->assignment(['review_step' => 2]);

        $this->remove()->assertOk()->assertJsonPath('message', 'Reviewer removed successfully');

        $this->assertDatabaseMissing('submissionreviewers', ['id' => $id]);
        $this->assertDatabaseCount('submissionreviewers', 3);
    }

    public static function removableStatuses(): array
    {
        return [['Pending'], ['Canceled']];
    }

    /** @dataProvider lockedStatuses */
    public function test_cannot_remove_a_started_or_completed_review(string $status): void
    {
        $id = $this->assignment(['review_status' => $status]);

        $this->remove()
            ->assertStatus(422)
            ->assertJsonPath('message', "Only a Pending or Canceled reviewer can be removed (current status: {$status})");

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id]);
    }

    public static function lockedStatuses(): array
    {
        return [['Acknowledge'], ['Completed']];
    }

    public function test_cannot_remove_a_reviewer_of_another_school(): void
    {
        $id = $this->assignment(['school_username' => 'other-school']);

        $this->remove()->assertNotFound()->assertJsonPath('message', 'Review assignment not found');

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id]);
    }

    public function test_all_fields_are_required(): void
    {
        $this->postJson('/api/' . self::SCHOOL . '/editor/reviewer-remove')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['submission_id', 'reviewer_author_id', 'review_step']);
    }

    private function assignment(array $values = []): int
    {
        return DB::table('submissionreviewers')->insertGetId($values + [
            'school_username' => self::SCHOOL,
            'submission_id' => 5,
            'reviewer_author_id' => 2,
            'review_step' => 1,
            'review_status' => 'Pending',
        ]);
    }

    private function remove(): TestResponse
    {
        return $this->postJson('/api/' . self::SCHOOL . '/editor/reviewer-remove', [
            'submission_id' => 5,
            'reviewer_author_id' => 2,
            'review_step' => 1,
        ]);
    }
}
