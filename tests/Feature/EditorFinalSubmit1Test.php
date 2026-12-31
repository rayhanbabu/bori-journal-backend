<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * POST {school}/editor/final-submit1/{id}
 *
 * Uses its own in-memory database, so the development database is never touched.
 * Staff login is not tested here, so middleware is off.
 */
class EditorFinalSubmit1Test extends TestCase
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

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->timestamps();
        });
        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedInteger('review_step');
            $table->string('review_status');
            $table->string('editor_status1')->default('Pending');
            $table->timestamp('editor_status1_at')->nullable();
            $table->timestamps();
        });

        foreach ([10, 20] as $id) {
            DB::table('submissions')->insert(['id' => $id, 'school_username' => self::SCHOOL]);
        }

        $this->withoutMiddleware();
    }

    /** @dataProvider unfinishedStatuses */
    public function test_cannot_forward_while_another_reviewer_of_the_step_is_unfinished(string $status): void
    {
        $id = $this->assignment(10, 1, 'Completed');
        $this->assignment(10, 1, $status);

        $this->forward($id)
            ->assertStatus(422)
            ->assertJson(['message' => 'All reviewers of this step must complete their review first (1 not completed)']);

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'editor_status1' => 'Pending']);
    }

    public static function unfinishedStatuses(): array
    {
        return [['Pending'], ['Acknowledge']];
    }

    public function test_can_forward_when_all_reviewers_of_the_step_completed(): void
    {
        $id = $this->assignment(10, 1, 'Completed');
        $this->assignment(10, 1, 'Completed');

        $this->forward($id)->assertOk();

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'editor_status1' => 'ForwardToAuthor']);
    }

    public function test_canceled_reviewer_does_not_block(): void
    {
        $id = $this->assignment(10, 1, 'Completed');
        $this->assignment(10, 1, 'Canceled');

        $this->forward($id)->assertOk();
    }

    public function test_unfinished_review_of_another_step_or_submission_does_not_block(): void
    {
        $id = $this->assignment(10, 1, 'Completed');
        $this->assignment(10, 2, 'Pending');
        $this->assignment(20, 1, 'Pending');

        $this->forward($id)->assertOk();
    }

    private function assignment(int $submissionId, int $step, string $status): int
    {
        return DB::table('submissionreviewers')->insertGetId([
            'school_username' => self::SCHOOL,
            'submission_id' => $submissionId,
            'review_step' => $step,
            'review_status' => $status,
        ]);
    }

    private function forward(int $id): TestResponse
    {
        return $this->postJson('/api/' . self::SCHOOL . '/editor/final-submit1/' . $id, [
            'editor_status1' => 'ForwardToAuthor',
        ]);
    }
}
