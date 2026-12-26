<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SsmReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A reader that never calls the API: each model answers what it is given. */
class FakeSsmReader extends SsmReader
{
    public array $asked = [];

    public function __construct(public array $answers) {}

    public function enabled(): bool
    {
        return true;
    }

    protected function ask(string $model, string $contents, string $type): ?array
    {
        $this->asked[] = $model;
        $printed = $this->answers[$model] ?? null;

        return $printed === null ? null : ['printed' => $printed + [
            'company_name' => 'ANYSIO TECHNOLOGIES SDN. BHD.', 'registration_number_new' => '202301012345',
            'registration_number_old' => '1501234-A', 'registered_address' => 'Level 5, Jalan Ampang, Kuala Lumpur',
            'business_address' => '', 'is_ssm_document' => true, 'confidence' => 'high',
        ], 'model' => $model, 'input_tokens' => 1000, 'output_tokens' => 100];
    }
}

class SsmReadingTest extends TestCase
{
    use RefreshDatabase;

    private function reader(array $answers): FakeSsmReader
    {
        config(['services.anthropic.ssm_model' => 'haiku', 'services.anthropic.ssm_recheck_model' => 'sonnet']);
        $reader = new FakeSsmReader($answers);
        $this->app->instance(SsmReader::class, $reader);

        return $reader;
    }

    public function test_haiku_reads_and_sonnet_is_not_asked_when_haiku_is_sure(): void
    {
        $reader = $this->reader(['haiku' => []]);

        $reading = $reader->read('pdf', 'pdf');

        $this->assertSame(['haiku'], $reader->asked);
        $this->assertSame('202301012345', $reading['ssm_new_number']);
        $this->assertSame('haiku', $reading['model']);
    }

    public function test_sonnet_reads_again_when_haiku_is_unsure_or_a_check_fails(): void
    {
        $reader = $this->reader(['haiku' => ['confidence' => 'low'], 'sonnet' => []]);
        $this->assertSame('sonnet', $reader->read('pdf', 'pdf')['model']);
        $this->assertSame(['haiku', 'sonnet'], $reader->asked);

        $reader = $this->reader(['haiku' => ['registration_number_new' => '20230101234'], 'sonnet' => ['registration_number_new' => '202301012345']]);
        $reading = $reader->read('pdf', 'pdf');
        $this->assertSame(['202301012345', []], [$reading['ssm_new_number'], $reading['unsure']]);
        $this->assertSame(2000, $reading['input_tokens']);

        // Haiku failed outright: Sonnet tries.
        $reader = $this->reader(['sonnet' => []]);
        $this->assertSame('sonnet', $reader->read('pdf', 'pdf')['model']);

        // Not an SSM document: no second reading.
        $reader = $this->reader(['haiku' => ['is_ssm_document' => false]]);
        $reader->read('png', 'png');
        $this->assertSame(['haiku'], $reader->asked);
    }

    public function test_the_profile_page_reads_a_certificate_and_save_keeps_it_private(): void
    {
        Storage::fake('local');
        $this->reader(['haiku' => []]);
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('ssm.pdf', 100, 'application/pdf');

        $this->actingAs($user)->get(route('account.edit'))->assertOk()->assertSee('SSM certificate');

        $this->actingAs($user)->postJson(route('organisation.ssm.read'), ['ssm_cert' => $file])->assertOk()
            ->assertExactJson(['name' => 'ANYSIO TECHNOLOGIES SDN. BHD.', 'ssm_new_number' => '202301012345', 'ssm_old_number' => '1501234-A',
                'address' => 'Level 5, Jalan Ampang, Kuala Lumpur', 'unsure' => []]);
        $this->assertSame([], Storage::disk('local')->allFiles(), 'reading stores nothing');

        $this->actingAs($user)->post(route('organisation.update'), ['form' => 'company', 'name' => 'Anysio Technologies Sdn. Bhd.', 'ssm_cert' => $file])
            ->assertSessionHas('success');
        $path = $user->fresh()->ownedOrganisation()->ssm_cert_path;
        $this->assertStringStartsWith('ssm-certs/', $path);
        Storage::disk('local')->assertExists($path);

        $this->actingAs($user)->get(route('organisation.ssm.cert'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('organisation.ssm.cert'))->assertNotFound();
    }

    public function test_a_document_that_is_not_from_ssm_or_cannot_be_read_says_so(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('cat.jpg');

        $this->reader(['haiku' => ['is_ssm_document' => false]]);
        $this->actingAs($user)->postJson(route('organisation.ssm.read'), ['ssm_cert' => $file])->assertStatus(422)
            ->assertJson(['message' => 'This does not look like an SSM document.']);

        $this->reader([]);
        $this->actingAs($user)->postJson(route('organisation.ssm.read'), ['ssm_cert' => $file])->assertStatus(422);

        $this->actingAs($user)->postJson(route('organisation.ssm.read'), ['ssm_cert' => UploadedFile::fake()->create('a.docx', 10)])->assertStatus(422)
            ->assertJsonValidationErrors('ssm_cert');
    }

    public function test_the_profile_page_says_when_reading_is_off(): void
    {
        config(['services.anthropic.key' => null]);

        $this->actingAs(User::factory()->create())->get(route('account.edit'))->assertOk()
            ->assertSee('Automatic reading is off')->assertDontSee('ANTHROPIC_API_KEY');
        $this->actingAs(User::factory()->admin()->create())->get(route('account.edit'))->assertOk()
            ->assertSee('ANTHROPIC_API_KEY');
    }
}
