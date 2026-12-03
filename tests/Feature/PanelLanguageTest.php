<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Library;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Library panel language (Library settings → Panel language, libraries.panel_language):
 * the owner saves it, the panel then renders in it, and only known codes are accepted.
 * Runs on the configured database inside a rolled back transaction.
 */
class PanelLanguageTest extends TestCase
{
    use DatabaseTransactions;

    private Library $library;

    protected function setUp(): void
    {
        parent::setUp();

        $row = DB::table('hour')->join('branches', 'branches.id', '=', 'hour.branch_id')
            ->whereNull('branches.deleted_at')->select('branches.library_id')->first();
        if (!$row) {
            $this->markTestSkipped('Needs a branch with operating hours.');
        }
        $this->library = Library::find($row->library_id);
        $this->withMiddleware()->withoutMiddleware([
            \App\Http\Middleware\LicenseCheck::class,
            \App\Http\Middleware\LoggerMiddleware::class,
            \App\Http\Middleware\EnsureLibraryEmailIsVerified::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
        ]);
        $this->actingAs($this->library, 'library');
        $this->app->useStoragePath(sys_get_temp_dir() . '/libraro-test-storage');
    }

    public function test_owner_saves_language_and_the_panel_switches(): void
    {
        $this->post(route('library.settings.language'), ['panel_language' => 'hi'])
            ->assertRedirect(route('library.settings'));
        $this->assertSame('hi', $this->library->fresh()->panel_language);

        $this->actingAs($this->library->fresh(), 'library');
        $this->get(route('library.settings'))->assertOk()
            ->assertSee('<html lang="hi"', false)
            ->assertSee('पैनल की भाषा', false);
    }

    public function test_unknown_language_is_refused(): void
    {
        $this->post(route('library.settings.language'), ['panel_language' => 'fr'])->assertSessionHasErrors('panel_language');
        $this->assertNotSame('fr', $this->library->fresh()->panel_language);
    }

    public function test_english_is_the_default(): void
    {
        $this->library->forceFill(['panel_language' => 'en'])->save();
        $this->get(route('library.settings'))->assertOk()->assertSee('<html lang="en"', false);
    }
}
