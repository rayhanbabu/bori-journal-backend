<?php

namespace Tests\Feature;

use App\Models\Archive;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Authors of a published article, linked by archive_id.
 *
 * Uses its own in-memory database, so the development database is never touched.
 * Staff login is not tested here, so middleware is off.
 */
class ArchiveauthorTest extends TestCase
{
    private const SCHOOL = 'test-school';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
        });
        foreach (['authors', 'contributions'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('school_username');
                $table->string('title')->nullable();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('contribution_name')->nullable();
            });
        }
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->string('school_username');
            $table->unsignedBigInteger('submission_id')->nullable();
            $table->unsignedBigInteger('archiveauthor_id')->nullable();
            $table->unsignedBigInteger('volume_id')->nullable();
            $table->unsignedBigInteger('issue_id')->nullable();
            $table->string('title');
            $table->text('abstract')->nullable();
            $table->text('keywords')->nullable();
            $table->string('submission_file')->nullable();
            $table->string('page_number')->nullable();
            $table->date('publish_date')->nullable();
            $table->string('publish_status');
        });
        foreach (['volumes' => 'volume_name', 'issues' => 'issue_name'] as $name => $column) {
            Schema::create($name, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
            });
        }

        // The real migration
        (require database_path('migrations/2026_11_30_130000_create_archiveauthors_table.php'))->up();

        DB::table('users')->insert([['username' => self::SCHOOL], ['username' => 'other-school']]);

        // Articles without a submission; 3 belongs to another school
        foreach ([1 => self::SCHOOL, 2 => self::SCHOOL, 3 => 'other-school'] as $id => $school) {
            DB::table('archives')->insert([
                'id' => $id, 'school_username' => $school, 'title' => "Article {$id}", 'publish_status' => 'Published',
            ]);
        }

        $this->withoutMiddleware();
    }

    public function test_adds_author_to_an_archive_with_the_next_serial(): void
    {
        $this->add(1, 'a@example.com')->assertOk()->assertJsonPath('data.archive_id', 1)->assertJsonPath('data.serial', 1);
        $this->add(1, 'b@example.com')->assertOk()->assertJsonPath('data.serial', 2);
        $this->add(2, 'a@example.com')->assertOk()->assertJsonPath('data.serial', 1);
    }

    public function test_same_email_only_once_per_archive(): void
    {
        $this->add(1, 'a@example.com')->assertOk();

        $this->add(1, 'a@example.com')->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_archive_of_another_school_is_rejected(): void
    {
        $this->add(3, 'a@example.com')->assertStatus(422)->assertJsonValidationErrors('archive_id');
    }

    public function test_list_filters_by_archive_and_shows_the_article(): void
    {
        $this->add(1, 'a@example.com');
        $this->add(2, 'b@example.com');

        $this->getJson('/api/' . self::SCHOOL . '/archiveauthor?archive_id=2')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.email', 'b@example.com')
            ->assertJsonPath('data.0.archive.title', 'Article 2');
    }

    /** @dataProvider archiveLists */
    public function test_archive_list_shows_only_its_own_authors(string $path): void
    {
        $this->add(1, 'a@example.com');
        $this->add(2, 'b@example.com');

        $this->getJson('/api/' . self::SCHOOL . $path . '?viewById=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.archiveauthors')
            ->assertJsonPath('data.0.archiveauthors.0.archive_id', 2);
    }

    public static function archiveLists(): array
    {
        return ['admin' => ['/archive'], 'public' => ['/web/archive']];
    }

    public function test_deleting_an_archive_deletes_its_authors(): void
    {
        $this->add(1, 'a@example.com')->assertOk();

        Archive::findOrFail(1)->delete();

        $this->assertDatabaseCount('archiveauthors', 0);
    }

    private function add(int $archiveId, string $email): TestResponse
    {
        return $this->postJson('/api/' . self::SCHOOL . '/archiveauthor-add', [
            'archive_id' => $archiveId,
            'name' => 'Test Author',
            'email' => $email,
            'institution' => 'Test University',
        ]);
    }
}
