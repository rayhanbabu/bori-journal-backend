<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Services\AuthorAuthService\AuthorTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * GET {school}/author/submission-file-download/{id}
 *
 * Uses its own in-memory database, so the development database is never touched.
 */
class SubmissionFileDownloadTest extends TestCase
{
    private const SCHOOL = 'test-school';
    private const OWNER = 1;
    private const REVIEWER = 2;
    private const OTHER = 3;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'author_jwt.secret' => str_repeat('t', 64),
        ]);
        DB::purge('sqlite');

        $this->createTables();
        Storage::fake('local');

        foreach ([self::OWNER, self::REVIEWER, self::OTHER] as $id) {
            DB::table('authors')->insert(['id' => $id, 'school_username' => self::SCHOOL]);
        }

        // Submission 10 is assigned to the reviewer, submission 20 is not
        foreach ([10, 20] as $id) {
            DB::table('submissions')->insert([
                'id' => $id, 'school_username' => self::SCHOOL, 'author_id' => self::OWNER,
            ]);
        }
        DB::table('submissionreviewers')->insert([
            'school_username' => self::SCHOOL, 'submission_id' => 10, 'reviewer_author_id' => self::REVIEWER,
        ]);
    }

    public function test_submission_author_can_download_any_file_category(): void
    {
        $this->download(self::OWNER, $this->file(10, 'Cover'))->assertOk()->assertDownload();
    }

    /** @dataProvider blindCategories */
    public function test_assigned_reviewer_can_download_anonymous_manuscript(string $category): void
    {
        $this->download(self::REVIEWER, $this->file(10, $category))->assertOk()->assertDownload();
    }

    public static function blindCategories(): array
    {
        return [['AnyManuscript'], ['AnyManuscript1'], ['AnyManuscript2']];
    }

    /** @dataProvider identifyingCategories */
    public function test_assigned_reviewer_cannot_download_file_that_can_identify_the_author(string $category): void
    {
        $this->download(self::REVIEWER, $this->file(10, $category))->assertNotFound();
    }

    public static function identifyingCategories(): array
    {
        return [['Cover'], ['Manuscript'], ['Manuscript1'], ['Manuscript2'], ['Supplementary']];
    }

    public function test_reviewer_cannot_download_file_of_unassigned_submission(): void
    {
        $this->download(self::REVIEWER, $this->file(20, 'AnyManuscript'))->assertNotFound();
    }

    public function test_unrelated_author_cannot_download(): void
    {
        $this->download(self::OTHER, $this->file(10, 'AnyManuscript'))->assertNotFound();
    }

    public function test_assigned_reviewer_cannot_download_file_of_another_school(): void
    {
        $id = $this->file(10, 'AnyManuscript', 'other-school');

        $this->download(self::REVIEWER, $id)->assertNotFound();
    }

    private function file(int $submissionId, string $category, string $school = self::SCHOOL): int
    {
        Storage::disk('local')->put('submission/test.pdf', 'content');

        return DB::table('submissionfiles')->insertGetId([
            'school_username' => $school,
            'submission_id' => $submissionId,
            'file_category' => $category,
            'file_name' => 'submission/test.pdf',
        ]);
    }

    private function download(int $authorId, int $fileId): TestResponse
    {
        $tokens = app(AuthorTokenService::class);
        $author = Author::findOrFail($authorId);
        $session = (string) Str::uuid();
        $tokens->createRefreshToken($author, $session, Request::create('/'));
        $token = $tokens->issueAccessToken($author, $session)['token'];

        return $this->withToken($token)
            ->getJson('/api/' . self::SCHOOL . '/author/submission-file-download/' . $fileId);
    }

    private function createTables(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->boolean('status')->default(true);
            $table->unsignedInteger('token_version')->default(1);
            $table->timestamps();
        });
        Schema::create('author_refresh_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('author_id');
            $table->uuid('family_id');
            $table->string('token_hash', 64);
            $table->unsignedInteger('token_version');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('author_id');
            $table->timestamps();
        });
        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('reviewer_author_id');
            $table->timestamps();
        });
        Schema::create('submissionfiles', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id');
            $table->string('file_category');
            $table->string('file_name');
            $table->string('file_title')->nullable();
            $table->timestamps();
        });
    }
}
