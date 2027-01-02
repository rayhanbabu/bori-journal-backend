<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Archive add / update saves only what the form sends; nothing is copied
 * from the linked submission.
 *
 * Uses its own in-memory database, so the development database is never touched.
 * Staff permissions are not tested here, so middleware is off.
 */
class ArchiveManualTest extends TestCase
{
    private const SCHOOL = 'test-school';
    private const COPYABLE = ['archiveauthor_id', 'volume_id', 'issue_id', 'abstract', 'keywords'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        foreach (['submissions', 'archives'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('school_username');
                $table->unsignedBigInteger('volume_id')->nullable();
                $table->unsignedBigInteger('issue_id')->nullable();
                $table->string('title')->nullable();
                $table->text('abstract')->nullable();
                $table->text('keywords')->nullable();
                $table->timestamps();

                if ($name === 'submissions') {
                    $table->unsignedBigInteger('author_id');
                    return;
                }
                $table->unsignedBigInteger('submission_id')->nullable();
                $table->unsignedBigInteger('archiveauthor_id')->nullable();
                $table->string('submission_file')->nullable();
                $table->string('page_number')->nullable();
                $table->date('publish_date')->nullable();
                $table->string('publish_status');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
            });
        }

        DB::table('submissions')->insert([
            'id' => 5, 'school_username' => self::SCHOOL, 'author_id' => 2, 'volume_id' => 1, 'issue_id' => 1,
            'title' => 'Submission title', 'abstract' => 'Submission abstract', 'keywords' => 'submission',
        ]);

        $user = new User();
        $user->id = 1;
        Cache::put('user_info_1', $user); // where the user() helper looks first
        $this->actingAs($user, 'sanctum')->actingAs($user, 'web');
        $this->withoutMiddleware();
    }

    public function test_add_links_the_submission_without_copying_its_fields(): void
    {
        $this->postJson('/api/' . self::SCHOOL . '/archive-add', ['submission_id' => 5, 'title' => 'Typed title'])
            ->assertOk();

        $this->assertDatabaseHas('archives', ['submission_id' => 5, 'title' => 'Typed title'] + array_fill_keys(self::COPYABLE, null));
    }

    public function test_archiveauthor_id_is_ignored(): void
    {
        $this->postJson('/api/' . self::SCHOOL . '/archive-add', ['title' => 'Typed title', 'archiveauthor_id' => 999])
            ->assertOk();

        $this->assertDatabaseHas('archives', ['title' => 'Typed title', 'archiveauthor_id' => null]);
    }

    public function test_title_is_required_even_with_a_submission(): void
    {
        $this->postJson('/api/' . self::SCHOOL . '/archive-add', ['submission_id' => 5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_update_can_clear_fields_of_a_linked_archive(): void
    {
        DB::table('archives')->insert([
            'id' => 1, 'school_username' => self::SCHOOL, 'submission_id' => 5, 'title' => 'Old',
            'abstract' => 'Old abstract', 'volume_id' => 1, 'publish_status' => 'Published',
        ]);

        $this->postJson('/api/' . self::SCHOOL . '/archive-update/1', [
            'submission_id' => 5, 'title' => 'New', 'abstract' => null,
        ])->assertOk();

        $this->assertDatabaseHas('archives', [
            'id' => 1, 'submission_id' => 5, 'title' => 'New', 'publish_status' => 'Published',
        ] + array_fill_keys(self::COPYABLE, null));
    }
}
