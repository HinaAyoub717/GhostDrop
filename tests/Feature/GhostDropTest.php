<?php

namespace Tests\Feature;

use App\Models\Drop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class GhostDropTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function makeDrop(array $overrides = []): Drop
    {
        $path = 'drops/'.Str::random(24).'.txt';
        Storage::disk('local')->put($path, 'ghostdrop test file');

        return Drop::create(array_merge([
            'token' => Str::random(40),
            'original_name' => 'report.txt',
            'stored_path' => $path,
            'mime_type' => 'text/plain',
            'size' => 19,
            'max_downloads' => 3,
            'download_count' => 0,
            'password_hash' => null,
            'expires_at' => null,
        ], $overrides));
    }

    public function test_home_page_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('GhostDrop')
            ->assertSee('Create disappearing link');
    }

    public function test_uploading_a_file_creates_a_drop_and_redirects_to_the_success_page(): void
    {
        $file = UploadedFile::fake()->create('notes.pdf', 120, 'application/pdf');

        $response = $this->post('/drops', [
            'file' => $file,
            'max_downloads' => 2,
            'expiry' => '24h',
            'password' => 'secret',
        ]);

        $drop = Drop::first();

        $this->assertNotNull($drop);
        $response->assertRedirect('/drops/'.$drop->token.'/success');
        $this->assertSame('notes.pdf', $drop->original_name);
        $this->assertSame(2, $drop->max_downloads);
        $this->assertNotNull($drop->expires_at);
        $this->assertSame(40, strlen($drop->token));
        $this->assertTrue(Hash::check('secret', $drop->password_hash));
        Storage::disk('local')->assertExists($drop->stored_path);

        $this->get('/drops/'.$drop->token.'/success')
            ->assertOk()
            ->assertSee('/d/'.$drop->token);
    }

    public function test_upload_validation_rejects_missing_file_and_disallowed_types(): void
    {
        $this->post('/drops', [])
            ->assertSessionHasErrors('file');

        $badFile = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload');

        $this->post('/drops', ['file' => $badFile])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Drop::count());
    }

    public function test_download_returns_the_file_and_increments_the_counter(): void
    {
        $drop = $this->makeDrop(['max_downloads' => 2]);

        $response = $this->post('/d/'.$drop->token.'/download');

        $response->assertOk();
        $response->assertDownload('report.txt');
        $this->assertSame('ghostdrop test file', $response->getContent());

        $drop->refresh();
        $this->assertSame(1, $drop->download_count);
        $this->assertSame(1, $drop->downloads()->count());
        Storage::disk('local')->assertExists($drop->stored_path);
    }

    public function test_link_burns_out_after_the_last_allowed_download_and_file_is_deleted(): void
    {
        $drop = $this->makeDrop(['max_downloads' => 2]);

        $this->post('/d/'.$drop->token.'/download')->assertOk();
        $this->post('/d/'.$drop->token.'/download')->assertOk();

        $this->assertSame(2, $drop->fresh()->download_count);
        Storage::disk('local')->assertMissing($drop->stored_path);

        $this->post('/d/'.$drop->token.'/download')
            ->assertStatus(410)
            ->assertSee('burned out');

        $this->get('/d/'.$drop->token)
            ->assertStatus(410)
            ->assertSee('burned out');
    }

    public function test_expired_drop_is_blocked_and_its_file_removed(): void
    {
        $drop = $this->makeDrop(['expires_at' => now()->subMinute()]);

        $this->get('/d/'.$drop->token)
            ->assertStatus(410)
            ->assertSee('expired');

        Storage::disk('local')->assertMissing($drop->stored_path);

        $this->post('/d/'.$drop->token.'/download')
            ->assertStatus(410);

        $this->assertSame(0, $drop->fresh()->download_count);
    }

    public function test_unknown_token_returns_not_found_page(): void
    {
        $this->get('/d/does-not-exist')
            ->assertStatus(404)
            ->assertSee('Link not found');
    }

    public function test_password_protected_drop_requires_the_correct_password(): void
    {
        $drop = $this->makeDrop([
            'max_downloads' => 2,
            'password_hash' => Hash::make('open-sesame'),
        ]);

        $this->get('/d/'.$drop->token)
            ->assertOk()
            ->assertSee('password protected');

        $this->from('/d/'.$drop->token)
            ->post('/d/'.$drop->token.'/download', ['password' => 'wrong-password'])
            ->assertRedirect('/d/'.$drop->token)
            ->assertSessionHasErrors('password');

        $this->assertSame(0, $drop->fresh()->download_count);

        $this->post('/d/'.$drop->token.'/download', ['password' => 'open-sesame'])
            ->assertOk()
            ->assertDownload('report.txt');

        $this->assertSame(1, $drop->fresh()->download_count);
    }

    public function test_repeated_wrong_passwords_are_rate_limited(): void
    {
        $drop = $this->makeDrop([
            'password_hash' => Hash::make('correct-horse'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/d/'.$drop->token)
                ->post('/d/'.$drop->token.'/download', ['password' => 'nope'])
                ->assertSessionHasErrors('password');
        }

        $response = $this->from('/d/'.$drop->token)
            ->post('/d/'.$drop->token.'/download', ['password' => 'correct-horse']);

        $response->assertSessionHasErrors('password');
        $this->assertSame(0, $drop->fresh()->download_count);
    }

    public function test_my_drops_lists_only_session_drops_and_allows_deletion(): void
    {
        $mine = $this->makeDrop(['original_name' => 'mine.txt']);
        $someoneElse = $this->makeDrop(['original_name' => 'theirs.txt']);

        $this->withSession(['my_drops' => [$mine->token]])
            ->get('/my-drops')
            ->assertOk()
            ->assertSee('mine.txt')
            ->assertDontSee('theirs.txt');

        $this->withSession(['my_drops' => [$mine->token]])
            ->delete('/my-drops/'.$mine->token)
            ->assertRedirect('/my-drops');

        $this->assertNull($mine->fresh());
        Storage::disk('local')->assertMissing($mine->stored_path);
        Storage::disk('local')->assertExists($someoneElse->stored_path);
    }

    public function test_a_drop_cannot_be_deleted_or_viewed_from_another_session(): void
    {
        $drop = $this->makeDrop();

        $this->withSession(['my_drops' => []])
            ->delete('/my-drops/'.$drop->token)
            ->assertNotFound();

        $this->assertNotNull($drop->fresh());

        $this->withSession(['my_drops' => []])
            ->get('/drops/'.$drop->token.'/success')
            ->assertNotFound();
    }

    public function test_purge_command_deletes_files_of_expired_and_exhausted_drops_only(): void
    {
        $active = $this->makeDrop();
        $expired = $this->makeDrop(['expires_at' => now()->subMinute()]);
        $exhausted = $this->makeDrop(['max_downloads' => 1, 'download_count' => 1]);

        $this->artisan('ghostdrop:purge')
            ->expectsOutputToContain('Purged files for 2 inactive drop(s).')
            ->assertSuccessful();

        Storage::disk('local')->assertExists($active->stored_path);
        Storage::disk('local')->assertMissing($expired->stored_path);
        Storage::disk('local')->assertMissing($exhausted->stored_path);
    }
}
