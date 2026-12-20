<?php

namespace Tests\Feature;

use App\Models\Anamnesis;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use App\Services\CustomerCreator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnamnesisTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $other;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sales = User::factory()->create(['role' => 'staff', 'status' => 'active', 'store_id' => Store::whereCode('ESY001')->firstOrFail()->id]);
        $this->other = User::factory()->create(['role' => 'staff', 'status' => 'active', 'store_id' => Store::whereCode('ESY002')->firstOrFail()->id]);
        $this->actingAs($this->sales);
        $customer = app(CustomerCreator::class)->create(['name' => 'Una', 'phone' => '087777777777'], $this->sales);
        $this->data = [
            'store_id' => $this->other->store_id,
            'customer_id' => $customer->getKey(),
            'product_id' => Product::factory()->create()->id,
            'refractionist_id' => Refractionist::factory()->create(['store_id' => $this->sales->store_id])->id,
            'input_date' => '2026-12-18', 'purpose' => ['New Glasses', 'RX Sunglasses'], 'prev_r_sph' => '-2.50', 'prev_l_add_cyl' => '-0.75', 'final_r_add_axis' => '75', 'final_add_pd' => '62', 'final_l_add' => '1.25', 'price_frame' => '100000',
        ];
    }

    public function test_history_numbering_and_soft_deletion(): void
    {
        $this->get(route('anamnesis.create'))->assertOk()->assertSee('Autoref');
        $this->post('/anamnesis', $this->data)->assertSessionHasNoErrors()->assertRedirect();
        $exam = Anamnesis::sole();
        $this->assertSame('ESY001-AN-261218-001', $exam->code);
        $this->get(route('anamnesis.edit', $exam))->assertForbidden();
        $this->assertEquals(250000, $exam->total_price);
        $this->get(route('anamnesis.create'))->assertDontSee('Add New')->assertSee('Una');
        $this->get(route('anamnesis.pdf', [$exam, 'format' => 'customer']))->assertOk()->assertDownload($exam->code.'-customer.pdf');
        $this->view('anamnesis.sheet', ['anamnesis' => $exam, 'compact' => true])->assertSee('Una')->assertSee('FINAL PRESCRIPTION')->assertDontSee('LENSOMETER')->assertDontSee('AUTOREF')->assertDontSee('PRICE');
        $this->get(route('anamnesis.show', $exam))->assertOk()->assertSeeInOrder(['DISTANCE', '-2.5', 'ADD', '-0.75', 'FINAL PRESCRIPTION', 'DISTANCE', 'ADD', '75', '62']);
        $this->assertDatabaseHas('anamneses', ['id' => $exam->id, 'prev_l_add_cyl' => -0.75, 'final_r_add_axis' => 75, 'final_add_pd' => '62']);
        $this->assertSame($this->data['purpose'], $exam->choices('purpose'));
        $data = $this->data;
        unset($data['new_customer']);
        $data['customer_id'] = $exam->customer_id;
        $this->post('/anamnesis', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('anamneses', ['code' => 'ESY001-AN-261218-002', 'customer_id' => $exam->customer_id]);
        $data['input_date'] = '2026-12-19';
        $data['purpose'] = ['New Glasses'];
        $data['store_id'] = $this->sales->store_id;
        $supervisor = User::factory()->create(['role' => 'supervisor', 'status' => 'active']);
        $this->actingAs($supervisor)->put(route('anamnesis.update', $exam), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('ESY001-AN-261218-001', $exam->refresh()->code);
        $this->assertSame(['New Glasses'], $exam->choices('purpose'));
        $this->post('/anamnesis', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('anamneses', ['code' => 'ESY001-AN-261219-001']);
        $this->get('/anamnesis?q=Una&date=2026-12-18')->assertOk()->assertSee('ESY001-AN-261218-002')->assertDontSee($exam->code);
        $this->actingAs($this->sales)->delete(route('anamnesis.destroy', $exam))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))->delete(route('anamnesis.destroy', $exam))->assertSessionHasErrors('delete');
        $this->assertNotSoftDeleted($exam);
    }

    public function test_print_and_download_fit_one_page_with_large_attachments(): void
    {
        $this->post('/anamnesis', $this->data + [
            'autoref' => UploadedFile::fake()->image('autoref.jpg', 800, 1400),
            'attachments' => [UploadedFile::fake()->image('extra.png', 1024, 1024), UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')],
        ])->assertSessionHasNoErrors();
        $exam = Anamnesis::sole();
        foreach ([false, true] as $print) {
            $pdf = $this->get(route('anamnesis.pdf', [$exam, 'print' => $print]))->assertOk();
            $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $pdf->getContent()));
            $exam->update(['discomfort' => str_repeat('Keluhan saat membaca. ', 180)]);
        }
    }

    public function test_attachments_signature_and_outlet_isolation(): void
    {
        $this->post('/anamnesis', $this->data + [
            'autoref' => UploadedFile::fake()->image('test.jpg'),
            'attachments' => [UploadedFile::fake()->image('extra.png')],
            'customer_signature' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('signature.png')->get()),
        ])->assertSessionHasNoErrors();
        $exam = Anamnesis::sole();
        $this->travelTo($exam->input_date);
        $this->get('/dashboard')->assertOk()->assertViewHas('counts', fn (array $counts): bool => $counts['Total Customer'] === 1 && $counts['Anamnesis Hari Ini'] === 1 && ! isset($counts['Total Outlet']));
        $this->assertCount(2, $exam->attachments);
        $file = route('anamnesis.file', [$exam, $exam->attachments->first()]);
        $this->get($file)->assertOk();
        $this->get(route('anamnesis.show', $exam))->assertOk()->assertSee('Una');
        $this->get(route('anamnesis.pdf', $exam))->assertOk()->assertHeader('content-type', 'application/pdf');
        $original = $exam->attachments->first();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))->put(route('anamnesis.update', $exam), [
            'customer_id' => $exam->customer_id,
            'autoref' => UploadedFile::fake()->image('replacement.png'),
            'remove_attachments' => [$exam->attachments->last()->id],
            'clear_signature' => 1,
        ] + $this->data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(1, $exam->refresh()->attachments);
        $this->assertNull($exam->customer_signature);
        Storage::disk('local')->assertMissing($original->file_path);
        $this->get($file)->assertNotFound();
        $file = route('anamnesis.file', [$exam, $exam->attachments->first()]);
        $this->actingAs($this->other)->get('/anamnesis')->assertOk()->assertDontSee('Una');
        $this->get('/dashboard')->assertOk()->assertViewHas('counts', fn (array $counts): bool => $counts['Total Customer'] === 0 && $counts['Total Anamnesis'] === 0);
        $this->get($file)->assertForbidden();
        foreach (['show', 'edit', 'pdf'] as $route) {
            $this->get(route('anamnesis.'.$route, $exam))->assertForbidden();
        }
        $this->put(route('anamnesis.update', $exam), $this->data)->assertForbidden();
        $this->post('/anamnesis', ['customer_id' => $exam->customer_id] + $this->data)->assertSessionHasErrors(['customer_id', 'refractionist_id']);
    }

    public function test_invalid_product_choices_and_signature_are_rejected(): void
    {
        $this->post('/anamnesis', [
            'product_id' => Product::factory()->create(['category' => 'Frame'])->id,
            'purpose' => ['invalid'],
            'customer_signature' => 'invalid',
        ] + $this->data)->assertSessionHasErrors(['product_id', 'purpose.0', 'customer_signature']);
        $this->assertDatabaseCount('anamneses', 0);
    }
}
