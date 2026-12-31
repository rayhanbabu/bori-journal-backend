<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Services\SubmissionService\ReviewerReviewStart;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Reviewer answers an assignment: Acknowledge (start the review) or Canceled.
 *
 * Uses its own in-memory database, so the development database is never touched.
 */
class ReviewerReviewStartTest extends TestCase
{
    private const SCHOOL = 'test-school';
    private const REVIEWER = 3;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $this->createTables();

        DB::table('questions')->insert([
            'school_username' => self::SCHOOL, 'question_name' => 'Is the method clear?',
            'step_number' => 1, 'status' => 1,
        ]);
    }

    public function test_acknowledge_creates_the_questions(): void
    {
        $id = $this->assignment('Pending');

        $this->answer($id, 'Acknowledge')
            ->assertOk()
            ->assertJsonPath('data.review_status', 'Acknowledge')
            ->assertJsonPath('data.added', 1);

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'review_status' => 'Acknowledge']);
        $this->assertDatabaseCount('submissionquestions', 1);
    }

    public function test_canceled_only_updates_the_status(): void
    {
        $id = $this->assignment('Pending');

        $this->answer($id, 'Canceled')
            ->assertOk()
            ->assertJsonPath('message', 'Review canceled successfully')
            ->assertJsonPath('data.review_status', 'Canceled');

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'review_status' => 'Canceled']);
        $this->assertDatabaseCount('submissionquestions', 0);
    }

    public function test_canceled_works_when_the_step_has_no_questions(): void
    {
        DB::table('questions')->delete();

        $this->answer($this->assignment('Pending'), 'Canceled')->assertOk();
    }

    public function test_started_review_can_be_canceled(): void
    {
        $id = $this->assignment('Acknowledge');

        $this->answer($id, 'Canceled')->assertOk();

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'review_status' => 'Canceled']);
    }

    public function test_canceled_review_cannot_be_started(): void
    {
        $this->answer($this->assignment('Canceled'), 'Acknowledge')
            ->assertStatus(422)
            ->assertJsonPath('message', 'This review is already canceled');

        $this->assertDatabaseCount('submissionquestions', 0);
    }

    public function test_completed_review_cannot_be_canceled(): void
    {
        $this->answer($this->assignment('Completed'), 'Canceled')
            ->assertStatus(422)
            ->assertJsonPath('message', 'This review is already completed');
    }

    /** @dataProvider invalidStatuses */
    public function test_review_status_must_be_acknowledge_or_canceled(?string $status): void
    {
        $this->answer($this->assignment('Pending'), $status)
            ->assertStatus(422)
            ->assertJsonValidationErrors('review_status');
    }

    public static function invalidStatuses(): array
    {
        return [[null], ['Completed'], ['Canceled,Acknowledge']];
    }

    private function assignment(string $status): int
    {
        return DB::table('submissionreviewers')->insertGetId([
            'school_username' => self::SCHOOL,
            'submission_id' => 10,
            'reviewer_author_id' => self::REVIEWER,
            'review_step' => 1,
            'review_status' => $status,
        ]);
    }

    private function answer(int $id, ?string $status): TestResponse
    {
        $author = new Author();
        $author->id = self::REVIEWER;

        $request = Request::create('/', 'POST', array_filter([
            'submissionreviewer_id' => $id,
            'review_status' => $status,
        ]));
        $request->attributes->set('author', $author); // normally set by AuthorJwtMiddleware

        return TestResponse::fromBaseResponse(
            app(ReviewerReviewStart::class)->handle($request, self::SCHOOL)
        );
    }

    private function createTables(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->string('question_name');
            $table->unsignedInteger('step_number');
            $table->unsignedInteger('rating')->nullable();
            $table->integer('serial')->nullable();
            $table->boolean('status');
        });
        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('reviewer_author_id');
            $table->unsignedInteger('review_step');
            $table->string('review_status');
            $table->timestamps();
        });
        Schema::create('submissionquestions', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('submissionreviewer_id');
            $table->unsignedBigInteger('reviewer_author_id');
            $table->unsignedInteger('review_step');
            $table->unsignedBigInteger('question_id');
            $table->text('reviewer_comment')->nullable();
            $table->text('author_response')->nullable();
            $table->unsignedInteger('rating')->nullable();
            $table->timestamps();
        });
    }
}
