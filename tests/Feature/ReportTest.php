<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    public function test_public_can_view_map_and_reports_landing(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
    }

    public function test_citizen_can_submit_valid_report(): void
    {
        $category = Category::where('slug', 'jalan-rusak')->first();
        $wilayah = Wilayah::where('tingkat', 'kelurahan')->first();

        $photo = UploadedFile::fake()->create('jalan_rusak.jpg', 100, 'image/jpeg');

        $response = $this->post(route('reports.store'), [
            'photos' => [$photo],
            'category_id' => $category->id,
            'lat' => -6.175392,
            'lng' => 106.827153,
            'address' => 'Jl. Kebon Sirih No. 10',
            'wilayah_id' => $wilayah->id,
            'title' => 'Lubang jalan parah membahayakan',
            'description' => 'Ada lubang jalan berdiameter 50cm cukup dalam yang membahayakan pengendara motor.',
            'reporter_name' => 'Warga Peduli',
            'reporter_contact' => '081234567890',
        ]);

        $this->assertDatabaseHas('reports', [
            'category_id' => $category->id,
            'status' => Report::STATUS_DITERIMA,
            'title' => 'Lubang jalan parah membahayakan',
        ]);

        $report = Report::where('title', 'Lubang jalan parah membahayakan')->first();
        $this->assertNotNull($report);
        $this->assertStringStartsWith('LPR-', $report->report_no);
        $this->assertCount(1, $report->photos);
        $this->assertCount(1, $report->statusLogs);

        $response->assertRedirect(route('reports.show', $report->report_no));
    }

    public function test_report_fails_if_mandatory_fields_missing(): void
    {
        $response = $this->post(route('reports.store'), []);

        $response->assertSessionHasErrors(['photos', 'category_id', 'lat', 'lng', 'description']);
    }

    public function test_public_can_track_report_status_without_login(): void
    {
        $report = Report::first();
        $this->assertNotNull($report);

        $response = $this->get(route('reports.show', $report->report_no));
        $response->assertStatus(200);
    }

    public function test_officer_can_view_dashboard_queue(): void
    {
        $officer = User::where('role', User::ROLE_PETUGAS)->first();
        $this->assertNotNull($officer);

        $response = $this->actingAs($officer)->get(route('dashboard'));
        $response->assertStatus(200);
    }

    public function test_officer_can_update_report_status(): void
    {
        $officer = User::where('role', User::ROLE_PETUGAS)->first();
        $report = Report::where('status', Report::STATUS_DITERIMA)->first();

        $response = $this->actingAs($officer)->patch(route('officer.reports.status', $report->id), [
            'status' => Report::STATUS_DIVERIFIKASI,
            'note' => 'Lokasi dan kategori laporan telah diperiksa dan dinyatakan valid.',
        ]);

        $response->assertSessionHasNoErrors();
        $report->refresh();

        $this->assertEquals(Report::STATUS_DIVERIFIKASI, $report->status);
        $this->assertNotNull($report->verified_at);
        $this->assertEquals(2, $report->statusLogs()->count());
    }

    public function test_officer_cannot_finish_report_without_proof_photo(): void
    {
        $officer = User::where('role', User::ROLE_PETUGAS)->first();
        $report = Report::where('status', Report::STATUS_DIVERIFIKASI)->first();

        $response = $this->actingAs($officer)->patch(route('officer.reports.status', $report->id), [
            'status' => Report::STATUS_SELESAI,
            'note' => 'Penanganan selesai tapi tanpa foto',
        ]);

        $response->assertSessionHasErrors(['proof_photos']);
    }

    public function test_officer_can_finish_report_with_proof_photo(): void
    {
        $officer = User::where('role', User::ROLE_PETUGAS)->first();
        $report = Report::where('status', Report::STATUS_DIVERIFIKASI)->first();
        $proofPhoto = UploadedFile::fake()->create('selesai.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($officer)->patch(route('officer.reports.status', $report->id), [
            'status' => Report::STATUS_SELESAI,
            'note' => 'Pekerjaan perbaikan aspal jalan telah rampung 100%.',
            'proof_photos' => [$proofPhoto],
        ]);

        $response->assertSessionHasNoErrors();
        $report->refresh();

        $this->assertEquals(Report::STATUS_SELESAI, $report->status);
        $this->assertNotNull($report->completed_at);
        $this->assertEquals(1, $report->photos()->where('type', 'penanganan')->count());
    }
}
