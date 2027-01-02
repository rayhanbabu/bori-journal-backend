<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * POST {school}/editor/submission-status/{id}
 *
 * Uses its own in-memory database, so the development database is never touched.
 * Staff permissions are not tested here, so middleware is off.
 */
class EditorSubmissionStatusTest extends TestCase
{
    private const SCHOOL = 'test-school';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $this->createTables();

        $user = new User();
        $user->id = 7;
        Cache::put('user_info_7', $user); // where the user() helper looks first
        $this->actingAs($user, 'sanctum')->actingAs($user, 'web');
        $this->withoutMiddleware();

        foreach (['first@example.com', 'second@example.com'] as $i => $email) {
            DB::table('submissionauthors')->insert([
                'school_username' => self::SCHOOL, 'submission_id' => 4, 'author_id' => $i ? null : 2,
                'name' => "Author {$i}", 'email' => $email, 'institution' => 'Test University', 'contribution_id' => 3,
            ]);
        }
    }

    /** @dataProvider decidableStatuses */
    public function test_accepted_copies_submission_and_authors_to_the_archive(string $current): void
    {
        $this->submission($current);

        $this->decide('Accepted')
            ->assertOk()
            ->assertJsonPath('data.submission_status', 'Accepted')
            ->assertJsonPath('data.archive.archiveauthors.1.email', 'second@example.com');

        $this->assertDatabaseHas('submissions', ['id' => 4, 'submission_status' => 'Accepted']);
        $this->assertDatabaseHas('archives', [
            'school_username' => self::SCHOOL, 'submission_id' => 4, 'volume_id' => 1, 'issue_id' => 2,
            'title' => 'Title', 'abstract' => 'Abstract', 'keywords' => 'key', 'publish_status' => 'Unpublished', 'created_by' => 7,
        ]);
        $archiveId = DB::table('archives')->value('id');
        $common = ['school_username' => self::SCHOOL, 'archive_id' => $archiveId, 'institution' => 'Test University', 'contribution_id' => 3];
        $this->assertDatabaseHas('archiveauthors', $common + ['serial' => 1, 'name' => 'Author 0', 'email' => 'first@example.com', 'author_id' => 2]);
        $this->assertDatabaseHas('archiveauthors', $common + ['serial' => 2, 'name' => 'Author 1', 'email' => 'second@example.com', 'author_id' => null]);
    }

    public static function decidableStatuses(): array
    {
        return [['Submitted'], ['Review']];
    }

    /** @dataProvider rejections */
    public function test_rejection_only_updates_the_status(string $status): void
    {
        $this->submission('Review');

        $this->decide($status)->assertOk();

        $this->assertDatabaseHas('submissions', ['id' => 4, 'submission_status' => $status]);
        $this->assertDatabaseCount('archives', 0);
        $this->assertDatabaseCount('archiveauthors', 0);
    }

    public static function rejections(): array
    {
        return [['Rejected'], ['Primary_Rejected']];
    }

    /** @dataProvider undecidableStatuses */
    public function test_draft_or_decided_submission_cannot_be_changed(string $current): void
    {
        $this->submission($current);

        $this->decide('Accepted')->assertStatus(422);

        $this->assertDatabaseHas('submissions', ['id' => 4, 'submission_status' => $current]);
        $this->assertDatabaseCount('archives', 0);
    }

    public static function undecidableStatuses(): array
    {
        return [['Draft'], ['Accepted'], ['Rejected'], ['Primary_Rejected']];
    }

    public function test_existing_archive_is_kept_and_gets_the_authors(): void
    {
        $this->submission('Review');
        DB::table('archives')->insert([
            'id' => 1, 'school_username' => self::SCHOOL, 'submission_id' => 4, 'title' => 'Typed by hand',
            'publish_status' => 'Published', 'created_by' => 1,
        ]);

        $this->decide('Accepted')->assertOk();

        $this->assertDatabaseCount('archives', 1);
        $this->assertDatabaseHas('archives', ['id' => 1, 'title' => 'Typed by hand', 'publish_status' => 'Published']);
        $this->assertDatabaseCount('archiveauthors', 2);
    }

    public function test_status_is_not_changed_when_the_transfer_fails(): void
    {
        $this->submission('Review');
        Schema::drop('archiveauthors');

        $this->decide('Accepted')->assertStatus(500);

        $this->assertDatabaseHas('submissions', ['id' => 4, 'submission_status' => 'Review']);
        $this->assertDatabaseCount('archives', 0);
    }

    public function test_submission_of_another_school_is_not_found(): void
    {
        $this->submission('Review', 'other-school');

        $this->decide('Accepted')->assertNotFound();
    }

    public function test_only_one_valid_status_is_accepted(): void
    {
        $this->submission('Review');

        $this->decide('Accepted,Rejected,Primary_Rejected')->assertStatus(422)->assertJsonValidationErrors('submission_status');
        $this->decide('Draft')->assertStatus(422)->assertJsonValidationErrors('submission_status');
    }

    private function submission(string $status, string $school = self::SCHOOL): void
    {
        DB::table('submissions')->insert([
            'id' => 4, 'school_username' => $school, 'volume_id' => 1, 'issue_id' => 2,
            'title' => 'Title', 'abstract' => 'Abstract', 'keywords' => 'key', 'submission_status' => $status,
        ]);
    }

    private function decide(string $status): TestResponse
    {
        return $this->postJson('/api/' . self::SCHOOL . '/editor/submission-status/4', ['submission_status' => $status]);
    }

    private function createTables(): void
    {
        foreach (['submissions', 'archives'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('school_username');
                $table->unsignedBigInteger('volume_id')->nullable();
                $table->unsignedBigInteger('issue_id')->nullable();
                $table->string('title');
                $table->text('abstract')->nullable();
                $table->text('keywords')->nullable();
                $table->timestamps();

                if ($name === 'submissions') {
                    $table->string('submission_status');
                    return;
                }
                $table->unsignedBigInteger('submission_id')->nullable()->unique();
                $table->string('submission_file')->nullable();
                $table->string('publish_status');
                $table->unsignedBigInteger('created_by');
            });
        }
        foreach (['submissionauthors' => 'submission_id', 'archiveauthors' => 'archive_id'] as $name => $parent) {
            Schema::create($name, function (Blueprint $table) use ($parent) {
                $table->id();
                $table->string('school_username');
                $table->unsignedBigInteger($parent);
                $table->unsignedInteger('serial')->default(1);
                $table->unsignedBigInteger('author_id')->nullable();
                $table->string('name');
                $table->string('email');
                $table->string('institution');
                $table->unsignedBigInteger('contribution_id')->nullable();
                $table->timestamps();
                $table->unique([$parent, 'email']);
            });
        }
    }
}
