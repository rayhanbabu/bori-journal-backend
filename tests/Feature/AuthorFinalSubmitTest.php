<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Services\SubmissionService\SubmissionAuthorFinalSubmit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Author final submit of the responses to one forwarded review.
 *
 * Uses its own in-memory database, so the development database is never touched.
 */
class AuthorFinalSubmitTest extends TestCase
{
    private const SCHOOL = 'test-school';
    private const AUTHOR = 1;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $this->createTables();

        DB::table('submissions')->insert([
            'id' => 10, 'school_username' => self::SCHOOL, 'author_id' => self::AUTHOR,
        ]);
        DB::table('questions')->insert(['id' => 1, 'question_name' => 'Is the method clear?']);
    }

    public function test_cannot_submit_while_comment_of_another_reviewer_is_unanswered(): void
    {
        $this->file('AnyManuscript1');
        $id = $this->review(1, 'Answered');
        $other = $this->review(1, null);

        $this->submit($id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Please write a response for all questions (1 of 2 not answered)')
            ->assertJsonCount(1, 'errors.questions')
            ->assertJsonPath('errors.questions.0.review_id', $other);

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'author_status' => 'Pending']);
    }

    public function test_can_submit_when_all_comments_are_answered_and_revised_file_is_uploaded(): void
    {
        $this->file('AnyManuscript1');
        $id = $this->review(1, 'Answered');
        $this->review(1, 'Answered');

        $this->submit($id)->assertOk();

        $this->assertDatabaseHas('submissionreviewers', ['id' => $id, 'author_status' => 'Completed']);
    }

    public function test_cannot_submit_without_revised_anonymous_manuscript(): void
    {
        $this->file('AnyManuscript');
        $id = $this->review(1, 'Answered');

        $this->submit($id)
            ->assertStatus(422)
            ->assertJsonPath('errors.file_category.0', 'AnyManuscript1 is missing. Upload Manuscript1 first.');
    }

    public function test_review_not_forwarded_to_the_author_does_not_block_or_leak(): void
    {
        $this->file('AnyManuscript1');
        $id = $this->review(1, 'Answered');
        $this->review(1, null, 'Pending');

        $this->submit($id)->assertOk();
    }

    public function test_unanswered_comment_of_another_step_does_not_block(): void
    {
        $this->file('AnyManuscript1');
        $id = $this->review(1, 'Answered');
        $this->review(2, null);

        $this->submit($id)->assertOk();
    }

    private function file(string $category): void
    {
        DB::table('submissionfiles')->insert(['submission_id' => 10, 'file_category' => $category]);
    }

    /** One review with one question */
    private function review(int $step, ?string $response, string $editorStatus = 'ForwardToAuthor'): int
    {
        $id = DB::table('submissionreviewers')->insertGetId([
            'school_username' => self::SCHOOL,
            'submission_id' => 10,
            'review_step' => $step,
            'editor_status1' => $editorStatus,
        ]);
        DB::table('submissionquestions')->insert([
            'submission_id' => 10,
            'submissionreviewer_id' => $id,
            'question_id' => 1,
            'author_response' => $response,
        ]);

        return $id;
    }

    private function submit(int $id): TestResponse
    {
        $author = new Author();
        $author->id = self::AUTHOR;

        $request = Request::create('/', 'POST', ['author_status' => 'Completed']);
        $request->attributes->set('author', $author); // normally set by AuthorJwtMiddleware

        return TestResponse::fromBaseResponse(
            app(SubmissionAuthorFinalSubmit::class)->handle($request, self::SCHOOL, $id)
        );
    }

    private function createTables(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('author_id');
        });
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('question_name');
        });
        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedInteger('review_step');
            $table->string('editor_status1');
            $table->timestamp('editor_status1_at')->nullable();
            $table->string('author_status')->default('Pending');
            $table->timestamp('author_status_at')->nullable();
            $table->string('editor_status2')->default('Pending');
            $table->timestamp('editor_status2_at')->nullable();
            $table->timestamps();
        });
        Schema::create('submissionquestions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('submissionreviewer_id');
            $table->unsignedBigInteger('question_id');
            $table->text('author_response')->nullable();
        });
        Schema::create('submissionfiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('submission_id');
            $table->string('file_category');
        });
    }
}
