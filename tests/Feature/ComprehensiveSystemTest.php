<?php

namespace Tests\Feature;

use App\Mail\BookingApprovedMail;
use App\Mail\BookingConfirmationMail;
use App\Mail\BookingRejectedMail;
use App\Models\BookingPayment;
use App\Models\PaymentMethod;
use App\Models\PriceKamar;
use App\Models\ProductImageKosan;
use App\Models\ProductKamarImageKosan;
use App\Models\ProductKamarKosan;
use App\Models\ProductKosan;
use App\Models\Tamu;
use App\Models\User;
use App\Rules\TurnstileRule;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ComprehensiveSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $operationalAdmin;
    protected ProductKosan $kosan;
    protected ProductKamarKosan $kamarA;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->superAdmin = User::create([
            'name'     => 'Super Administrator',
            'email'    => 'superadmin@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'super_admin',
        ]);

        $this->operationalAdmin = User::create([
            'name'     => 'Admin Operasional',
            'email'    => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'admin',
        ]);

        $this->kosan = ProductKosan::jumala();

        $this->kamarA = ProductKamarKosan::create([
            'product_kosan_id'    => $this->kosan->id,
            'room'                => 'Kamar 101 Deluxe',
            'tipe_kamar'          => 'Deluxe',
            'luas_kamar'          => '3x4 m',
            'lantai'              => 'Lantai 1',
            'status_ketersediaan' => 'tersedia',
            'description'         => 'Kamar lantai 1 menghadap taman',
            'fasilitas'           => 'AC, Kasur Springbed, Lemari Pakaian',
            'cumulative_discount' => 10,
            'views'               => 0,
        ]);

        PriceKamar::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'kategori'               => 'bulan',
            'price'                  => 1000000,
            'discount'               => 10,
        ]);

        PriceKamar::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'kategori'               => 'tahun',
            'price'                  => 11000000,
            'discount'               => 10,
        ]);
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_booking_total_price_is_strictly_computed_server_side(): void
    {
        $startDate = now()->addDays(5)->format('Y-m-d');
        $file = UploadedFile::fake()->image('bukti_transfer.jpg');

        $payload = [
            'name'              => 'Siti Aisyah',
            'email'             => 'siti@example.com',
            'telp'              => '081234567890',
            'start_date'        => $startDate,
            'start_time'        => '09:00',
            'bulan'             => 2, // 2 * 1,000,000 - 10% = 1,800,000 + 12% PPN = 2,016,000
            'tahun'             => 0,
            'payment_method'    => 'transfer',
            'proof_of_transfer' => $file,
            'total_price'       => 500,
        ];

        $response = $this->post(route('tamu.booking', $this->kamarA->id), $payload);
        $response->assertRedirect();

        $tamu = Tamu::where('email', 'siti@example.com')->first();
        $this->assertNotNull($tamu);
        $this->assertEquals(2016000, (float) $tamu->total_price);
        $this->assertEquals('pending', $tamu->status);
    }

    public function test_proof_of_transfer_is_required_for_transfer_and_stored_privately(): void
    {
        $startDate = now()->addDays(10)->format('Y-m-d');

        $payloadNoProof = [
            'name'           => 'Rina Melati',
            'email'          => 'rina@example.com',
            'telp'           => '081987654321',
            'start_date'     => $startDate,
            'start_time'     => '10:00',
            'bulan'          => 1,
            'tahun'          => 0,
            'payment_method' => 'transfer',
        ];

        $this->post(route('tamu.booking', $this->kamarA->id), $payloadNoProof)
            ->assertSessionHasErrors(['proof_of_transfer']);

        $file = UploadedFile::fake()->image('struk_atm.png');
        $this->post(route('tamu.booking', $this->kamarA->id), array_merge($payloadNoProof, ['proof_of_transfer' => $file]))
            ->assertRedirect();

        $tamu = Tamu::where('email', 'rina@example.com')->first();
        $this->assertNotNull($tamu);
        $this->assertNotEmpty($tamu->proof_of_transfer);

        Storage::disk('local')->assertExists($tamu->proof_of_transfer);
        Storage::disk('public')->assertMissing($tamu->proof_of_transfer);
    }

    public function test_operational_admin_cannot_access_super_admin_only_modules(): void
    {
        $this->actingAs($this->operationalAdmin);

        $this->get(route('admin.users.index'))->assertStatus(403);
        $this->get(route('admin.sosial.media.index'))->assertStatus(403);
        $this->get(route('admin.payment-methods.index'))->assertStatus(403);

        $this->actingAs($this->superAdmin);
        $this->get(route('admin.users.index'))->assertStatus(200);
        $this->get(route('admin.sosial.media.index'))->assertStatus(200);
        $this->get(route('admin.payment-methods.index'))->assertStatus(200);
    }

    public function test_soft_deletes_preserves_tenant_records_when_room_is_deleted(): void
    {
        $this->actingAs($this->superAdmin);

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Dewi Lestari',
            'email'                  => 'dewi@example.com',
            'telp'                   => '081233445566',
            'start_date'             => now()->subMonths(2)->format('Y-m-d'),
            'end_date'               => now()->subMonth()->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'approved',
        ]);

        $response = $this->delete(route('admin.kamar.destroy', $this->kamarA->id));
        $response->assertRedirect(route('admin.kamar.index'));

        $this->assertSoftDeleted('product_kamar_kosans', ['id' => $this->kamarA->id]);
        $this->assertDatabaseHas('tamus', ['id' => $tamu->id]);
    }

    public function test_cannot_delete_room_with_active_occupant(): void
    {
        $this->actingAs($this->superAdmin);

        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penyewa Aktif',
            'email'                  => 'aktif@example.com',
            'telp'                   => '08111222333',
            'start_date'             => now()->subDays(5)->format('Y-m-d'),
            'end_date'               => now()->addDays(20)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'approved',
        ]);

        $response = $this->delete(route('admin.kamar.destroy', $this->kamarA->id));
        $response->assertSessionHas('failed');
        $this->assertNotSoftDeleted('product_kamar_kosans', ['id' => $this->kamarA->id]);
    }

    public function test_approving_booking_auto_rejects_colliding_pending_bookings(): void
    {
        $this->actingAs($this->superAdmin);

        $booking1 = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Pemohon Utama',
            'email'                  => 'utama@example.com',
            'telp'                   => '08122334455',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);

        $booking2 = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Pemohon Bertabrakan',
            'email'                  => 'tabrakan@example.com',
            'telp'                   => '08199887766',
            'start_date'             => now()->addDays(10)->format('Y-m-d'),
            'end_date'               => now()->addDays(40)->format('Y-m-d'),
            'start_time'             => '14:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);

        $this->put(route('admin.booking.approve', $booking1->id))->assertSessionHas('success');

        $booking1->refresh();
        $booking2->refresh();

        $this->assertEquals('approved', $booking1->status);
        $this->assertEquals('reject', $booking2->status);
        $this->assertStringContainsString('Kamar telah disetujui untuk pemohon booking lain', $booking2->rejection_reason);
    }

    public function test_expire_pending_command_cleans_stale_bookings(): void
    {
        $staleBooking = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Pemohon Menggantung',
            'email'                  => 'gantung@example.com',
            'telp'                   => '08133221100',
            'start_date'             => now()->addDays(5)->format('Y-m-d'),
            'end_date'               => now()->addDays(35)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $staleBooking->id)->update(['created_at' => now()->subHours(3)]);

        $freshBooking = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Pemohon Baru',
            'email'                  => 'baru@example.com',
            'telp'                   => '08177665544',
            'start_date'             => now()->addDays(60)->format('Y-m-d'),
            'end_date'               => now()->addDays(90)->format('Y-m-d'),
            'start_time'             => '11:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'pending',
            'created_at'             => now()->subMinutes(30),
        ]);

        Artisan::call('kosan:expire-pending', ['--hours' => 2]);

        $staleBooking->refresh();
        $freshBooking->refresh();

        $this->assertEquals('reject', $staleBooking->status);
        $this->assertEquals('pending', $freshBooking->status);
    }

    public function test_room_full_crud_frontend_sync_and_deactivation_rules(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. Create room with specs, photo, and price
        $photo = UploadedFile::fake()->image('kamar_vip.jpg');
        $storeRes = $this->post(route('admin.kamar.store'), [
            'room'                => 'Suite Anggrek 09',
            'tipe_kamar'          => 'VIP Suite',
            'luas_kamar'          => '4x5 m',
            'lantai'              => 'Lantai 2',
            'status_ketersediaan' => 'tersedia',
            'price_bulan'         => 2000000,
            'cumulative_discount' => 25,
            'fasilitas'           => ['AC', 'Kamar Mandi Dalam'],
            'fasilitas_tambahan'  => 'Smart Lock',
            'description'         => '<p>Kamar VIP nyaman untuk mahasiswi.</p>',
            'catatan'             => 'Include air bersih.',
            'images'              => [$photo],
        ]);
        $storeRes->assertRedirect();

        $suite = ProductKamarKosan::where('room', 'Suite Anggrek 09')->first();
        $this->assertNotNull($suite);
        $this->assertEquals('VIP Suite', $suite->tipe_kamar);
        $this->assertEquals('4x5 m', $suite->luas_kamar);
        $this->assertEquals('tersedia', $suite->status_ketersediaan);
        $this->assertEquals(1, $suite->productKamarImageKosan()->count());

        // 2. Verify appears on homepage & detail page with consistent discounted price (1.500.000)
        Cache::flush();
        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertSee('Suite Anggrek 09');
        $homeRes->assertSee('Rp 1.500.000');

        $detailRes = $this->get(route('kamar.detail', $suite->id));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Suite Anggrek 09');
        $detailRes->assertSee('Rp 1.500.000');
        $detailRes->assertSee('VIP Suite');
        $detailRes->assertSee('Smart Lock');

        // 3. Update room price & facilities -> verify immediately synced to frontend
        $this->put(route('admin.kamar.update', $suite->id), [
            'room'                => 'Suite Anggrek 09 Updated',
            'tipe_kamar'          => 'Executive',
            'luas_kamar'          => '4x5 m',
            'lantai'              => 'Lantai 2',
            'status_ketersediaan' => 'tersedia',
            'price_bulan'         => 2400000,
            'cumulative_discount' => 0,
            'fasilitas'           => ['AC', 'TV / Smart TV'],
            'description'         => '<p>Kamar Executive diperbarui.</p>',
        ])->assertRedirect(route('admin.kamar.show', $suite->id));

        Cache::flush();
        $homeUpdated = $this->get('/');
        $homeUpdated->assertSee('Suite Anggrek 09 Updated');
        $homeUpdated->assertSee('Rp 2.400.000');

        // 4. Toggle room to tidak_tersedia -> hidden from homepage & blocked from booking
        $this->patch(route('admin.kamar.toggle-status', $suite->id))->assertRedirect();
        $suite->refresh();
        $this->assertEquals('tidak_tersedia', $suite->status_ketersediaan);

        Cache::flush();
        auth()->logout();
        session()->flush();
        $this->get('/')->assertDontSee('Suite Anggrek 09 Updated');
        $this->get(route('form.booking.kamar', $suite->id))->assertRedirect();
        $this->post(route('tamu.booking', $suite->id), [
            'name'           => 'Tamu Test',
            'email'          => 'tamutest@example.com',
            'telp'           => '081234567890',
            'start_date'     => now()->addDays(3)->format('Y-m-d'),
            'start_time'     => '12:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ])->assertSessionHas('failed');
    }

    public function test_multi_room_generator_creates_units_and_annual_price(): void
    {
        $this->actingAs($this->superAdmin);

        $res = $this->post(route('admin.kamar.store'), [
            'is_multiple_rooms' => 1,
            'room_prefix'       => 'Unit ',
            'room_start_number' => 201,
            'room_quantity'     => 3,
            'price_bulan'       => 850000,
        ]);
        $res->assertRedirect(route('admin.kamar.index'));

        $this->assertDatabaseHas('product_kamar_kosans', ['room' => 'Unit 201']);
        $this->assertDatabaseHas('product_kamar_kosans', ['room' => 'Unit 202']);
        $this->assertDatabaseHas('product_kamar_kosans', ['room' => 'Unit 203']);

        $unit201 = ProductKamarKosan::where('room', 'Unit 201')->first();
        $yearly = PriceKamar::where('product_kamar_kosan_id', $unit201->id)->where('kategori', 'tahun')->first();
        $this->assertEquals(850000 * 12, (float) $yearly->price);
    }

    public function test_artikel_routes_are_completely_removed(): void
    {
        $this->get('/news')->assertStatus(404);
        $this->get('/news/detail/tips-kos')->assertStatus(404);
        $this->actingAs($this->superAdmin)->get('/admin/artikel/index')->assertStatus(404);
    }

    public function test_properti_profile_update_and_video_safety(): void
    {
        $this->actingAs($this->superAdmin);

        $videoFile = UploadedFile::fake()->create('tour_jumala.mp4', 512, 'video/mp4');
        $res = $this->put(route('admin.properti.update'), [
            'title'       => 'Jumala Living Residence',
            'wilayah'     => 'Jl. Kenanga No. 3, Lowokwaru, Malang',
            'fasilitas'   => ['Wi-Fi / Internet', 'CCTV 24 Jam'],
            'description' => '<p>Hunian nyaman khusus putri di Malang.</p>',
            'video_mode'  => 'upload',
            'video_file'  => $videoFile,
        ]);
        $res->assertSessionHas('success');

        $this->kosan->refresh();
        $this->assertEquals('Jumala Living Residence', $this->kosan->title);
        $this->assertNotNull($this->kosan->video_path);
        Storage::disk('public')->assertExists($this->kosan->video_path);

        // Reject javascript: XSS video URL on room
        $this->assertNull(ProductKosan::parseVideoMedia(null, 'javascript:alert(1)'));
        $this->put(route('admin.kamar.update', $this->kamarA->id), [
            'room'        => $this->kamarA->room,
            'price_bulan' => 1000000,
            'video_mode'  => 'link',
            'video_url'   => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['video_url']);
    }

    public function test_wilayah_indonesia_api_returns_hierarchy(): void
    {
        $resProv = $this->getJson(route('api.wilayah.provinces'));
        $resProv->assertStatus(200);
        $this->assertGreaterThanOrEqual(38, count($resProv->json()));
    }

    public function test_active_lease_renewal_preserves_active_occupancy_and_accumulates_total_price(): void
    {
        $this->actingAs($this->superAdmin);

        $origStart = now()->subDays(10)->format('Y-m-d');
        $origEnd = now()->addDays(15)->format('Y-m-d');
        $expectedNewEnd = now()->addDays(15)->addMonth()->format('Y-m-d');

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Nadia Putri',
            'email'                  => 'nadia@example.com',
            'telp'                   => '081234567899',
            'start_date'             => $origStart . ' 12:00:00',
            'end_date'               => $origEnd . ' 12:00:00',
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1008000, // 1 bulan (1jt - 10% = 900rb + 12% PPN = 1.008.000)
            'status'                 => 'approved',
        ]);

        $res = $this->put(route('admin.kamar.tamu.renew', [$this->kamarA->id, $tamu->id]), [
            'bulan' => 1,
        ]);
        $res->assertSessionHas('success');

        $tamu->refresh();
        $this->kamarA->refresh();

        $this->assertEquals('approved', $tamu->status);
        $this->assertEquals($origStart, \Carbon\Carbon::parse($tamu->start_date)->format('Y-m-d'));
        $this->assertEquals($expectedNewEnd, \Carbon\Carbon::parse($tamu->end_date)->format('Y-m-d'));
        $this->assertEquals(2016000, (float) $tamu->total_price);
        $this->assertEquals('terisi', $this->kamarA->room_status);
    }

    public function test_html_sanitizer_blocks_advanced_xss_vectors(): void
    {
        $dirty = '<p><strong>Hunian Nyaman</strong></p>'
            . '<img/src=x/onerror=alert(1)>'
            . '<svg onload=alert(1)></svg>'
            . '<a href=javascript:alert(1)>Klik1</a>'
            . '<a href="jav&#x09;ascript:alert(1)" target="_blank">Klik2</a>'
            . '<script>window.hacked=1;</script>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<strong>Hunian Nyaman</strong>', $clean);
        $this->assertStringNotContainsString('onerror', strtolower($clean));
        $this->assertStringNotContainsString('onload', strtolower($clean));
        $this->assertStringNotContainsString('<svg', strtolower($clean));
        $this->assertStringNotContainsString('<img', strtolower($clean));
        $this->assertStringNotContainsString('<script', strtolower($clean));
        $this->assertStringNotContainsString('javascript:', preg_replace('/\s+/', '', strtolower(html_entity_decode($clean))));
        $this->assertStringContainsString('href="#"', $clean);

        // Unclosed <svg> tag also must not leave executable markup
        $unclosedClean = HtmlSanitizer::clean('<p>Aman</p><svg onload=alert(1)>');
        $this->assertStringContainsString('<p>Aman</p>', $unclosedClean);
        $this->assertStringNotContainsString('onload', strtolower($unclosedClean));
        $this->assertStringNotContainsString('<svg', strtolower($unclosedClean));
    }

    public function test_configurable_ppn_percentage_updates_backend_calculation_and_frontend_views(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. Set PPN menjadi 0% (harga all-in)
        $this->patch(route('admin.payment-methods.tax'), [
            'ppn_percentage' => 0,
        ])->assertRedirect(route('admin.payment-methods.index'));

        $this->kosan->refresh();
        $this->assertEquals(0.0, (float) $this->kosan->effective_ppn);

        // Pastikan frontend sidebar & booking form sinkron
        auth()->logout();
        session()->flush();
        $detailHtml = $this->get(route('kamar.detail', $this->kamarA->id));
        $detailHtml->assertStatus(200);
        $detailHtml->assertSee('Harga bersih all-in (bebas PPN tambahan)');

        $bookingPageZero = $this->get(route('form.booking.kamar', $this->kamarA->id));
        $bookingPageZero->assertStatus(200);
        $bookingPageZero->assertSee('const ppnRateVal = parseFloat(0) || 0;', false);

        // Booking 2 bulan: 2 * 1jt - 10% = 1.800.000 + 0% PPN = 1.800.000
        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Budi Santoso',
            'email'          => 'budi0ppn@example.com',
            'telp'           => '081234500001',
            'start_date'     => now()->addDays(4)->format('Y-m-d'),
            'start_time'     => '10:00',
            'bulan'          => 2,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $tamuZero = Tamu::where('email', 'budi0ppn@example.com')->first();
        $this->assertNotNull($tamuZero);
        $this->assertEquals(1800000.0, (float) $tamuZero->total_price);

        // 2. Ubah PPN menjadi 11% via profil properti
        $this->actingAs($this->superAdmin)->put(route('admin.properti.update'), [
            'title'          => $this->kosan->title,
            'wilayah'        => $this->kosan->wilayah,
            'ppn_percentage' => 11,
        ])->assertSessionHas('success');

        auth()->logout();
        session()->flush();

        // Booking 2 bulan di periode berbeda: 1.800.000 + 11% = 1.998.000
        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Sari Dewi',
            'email'          => 'sari11ppn@example.com',
            'telp'           => '081234500002',
            'start_date'     => now()->addMonths(4)->format('Y-m-d'),
            'start_time'     => '10:00',
            'bulan'          => 2,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $tamuEleven = Tamu::where('email', 'sari11ppn@example.com')->first();
        $this->assertNotNull($tamuEleven);
        $this->assertEquals(1998000.0, (float) $tamuEleven->total_price);
    }

    public function test_dynamic_property_data_syncs_to_homepage_and_footer(): void
    {
        $this->actingAs($this->superAdmin);

        $this->put(route('admin.properti.update'), [
            'title'       => 'Jumala Living Exclusive',
            'wilayah'     => 'Jl. Soekarno Hatta No. 88, Malang',
            'description' => '<p>Hunian eksklusif baru dekat kampus ternama Malang.</p>',
            'gmaps'       => 'https://www.google.com/maps?q=-7.9467,112.6156',
            'video_mode'  => 'link',
            'video_url'   => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertSessionHas('success');

        Cache::flush();
        $res = $this->get('/');
        $res->assertStatus(200);
        $res->assertSee('Jumala Living Exclusive');
        $res->assertSee('Jl. Soekarno Hatta No. 88, Malang');
        $res->assertSee('Hunian eksklusif baru dekat kampus ternama Malang.');
        $res->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
        $res->assertSee('https://www.google.com/maps?q=-7.9467%2C112.6156&amp;output=embed', false);
    }

    public function test_unconfigured_qris_without_image_never_renders_fake_qrserver_barcode(): void
    {
        PaymentMethod::create([
            'code'      => 'qris',
            'name'      => 'QRIS Kos',
            'type'      => 'qris',
            'bank_code' => 'QRIS',
            'qr_image'  => null,
            'is_active' => true,
        ]);

        $res = $this->get(route('form.booking.kamar', $this->kamarA->id));
        $res->assertStatus(200);
        $res->assertDontSee('api.qrserver.com');
        $res->assertDontSee('SCL-qris');
        $res->assertSee('Kode QRIS Belum Diunggah Pengelola');

        $postRes = $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'              => 'Calon Tamu',
            'email'             => 'qrisfail@example.com',
            'telp'              => '081234567890',
            'start_date'        => now()->addDays(5)->format('Y-m-d'),
            'start_time'        => '12:00',
            'bulan'             => 1,
            'payment_method'    => 'qris',
            'proof_of_transfer' => UploadedFile::fake()->image('bukti.jpg'),
        ]);
        $postRes->assertSessionHas('failed');
    }

    public function test_rejected_booking_displays_rejected_status_and_reason_on_eticket_and_pdf(): void
    {
        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Putri Maharani',
            'email'                  => 'putrireject@example.com',
            'telp'                   => '081222333444',
            'start_date'             => now()->addDays(3)->format('Y-m-d'),
            'end_date'               => now()->addDays(33)->format('Y-m-d'),
            'start_time'             => '13:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1008000,
            'status'                 => 'reject',
            'rejection_reason'       => 'Nominal bukti transfer belum sesuai.',
        ]);

        $ticketRes = $this->get(route('booking.success', $tamu->access_token));
        $ticketRes->assertStatus(200);
        $ticketRes->assertSee('Ditolak / Batal');
        $ticketRes->assertSee('DITOLAK / DIBATALKAN');
        $ticketRes->assertSee('Nominal bukti transfer belum sesuai.');
        $ticketRes->assertDontSee('MENUNGGU VERIFIKASI');

        $pdfHtml = view('pdf.booking_invoice', ['tamu' => $tamu->load('productKamarKosan.productKosan')])->render();
        $this->assertStringContainsString('DITOLAK', $pdfHtml);
        $this->assertStringContainsString('Nominal bukti transfer belum sesuai.', $pdfHtml);

        $this->get(route('booking.download.invoice', $tamu->access_token))->assertStatus(200);
    }

    public function test_soft_deleting_room_preserves_images_and_tamu_room_relationship(): void
    {
        $this->actingAs($this->superAdmin);

        Storage::disk('public')->put('kosan/kamar/preserve_test.jpg', 'fake-image-bytes');
        ProductKamarImageKosan::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'image'                  => 'kosan/kamar/preserve_test.jpg',
        ]);

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Alumni Penyewa',
            'email'                  => 'alumni@example.com',
            'telp'                   => '081333444555',
            'start_date'             => now()->subMonths(2)->format('Y-m-d'),
            'end_date'               => now()->subMonth()->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 950000,
            'status'                 => 'approved',
        ]);

        $this->delete(route('admin.kamar.destroy', $this->kamarA->id))
            ->assertRedirect(route('admin.kamar.index'));

        $this->assertSoftDeleted('product_kamar_kosans', ['id' => $this->kamarA->id]);
        Storage::disk('public')->assertExists('kosan/kamar/preserve_test.jpg');

        $tamuFresh = Tamu::with('productKamarKosan')->find($tamu->id);
        $this->assertNotNull($tamuFresh->productKamarKosan);
        $this->assertEquals('Kamar 101 Deluxe', $tamuFresh->productKamarKosan->room);
    }

    public function test_first_available_date_does_not_skip_open_gap_before_distant_future_booking(): void
    {
        $currentEnd = now()->addDays(10)->format('Y-m-d');
        $expectedFirstAvailable = now()->addDays(11)->format('Y-m-d');

        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penghuni Sekarang',
            'email'                  => 'nowtenant@example.com',
            'telp'                   => '081444555666',
            'start_date'             => now()->subDays(5)->format('Y-m-d'),
            'end_date'               => $currentEnd,
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'approved',
        ]);

        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penghuni Masa Depan',
            'email'                  => 'futuretenant@example.com',
            'telp'                   => '081444555777',
            'start_date'             => now()->addMonths(4)->format('Y-m-d'),
            'end_date'               => now()->addMonths(5)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'approved',
        ]);

        $res = $this->get(route('form.booking.kamar', $this->kamarA->id));
        $res->assertStatus(200);
        $res->assertViewHas('isTodayBooked', true);
        $res->assertViewHas('latestBookedEnd', $currentEnd);
        $res->assertViewHas('firstAvailableDate', $expectedFirstAvailable);
    }

    public function test_detail_kamar_syncs_discounted_price_and_future_booking_cta_when_occupied(): void
    {
        $kamarB = ProductKamarKosan::create([
            'product_kosan_id'    => $this->kosan->id,
            'room'                => 'Kamar 102 Superior',
            'tipe_kamar'          => 'Superior',
            'luas_kamar'          => '3x3.5 m',
            'lantai'              => 'Lantai 1',
            'status_ketersediaan' => 'tersedia',
            'cumulative_discount' => 20,
            'views'               => 0,
        ]);

        PriceKamar::create([
            'product_kamar_kosan_id' => $kamarB->id,
            'kategori'               => 'bulan',
            'price'                  => 1000000,
            'discount'               => 20,
        ]);

        // Kamar A terisi aktif (tarif Rp 1.000.000 - 10% = Rp 900.000)
        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penghuni Kamar A',
            'email'                  => 'penghunia@example.com',
            'telp'                   => '081555666777',
            'start_date'             => now()->subDays(3)->format('Y-m-d'),
            'end_date'               => now()->addDays(20)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 900000,
            'status'                 => 'approved',
        ]);

        $detailRes = $this->get(route('kamar.detail', $this->kamarA->id));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Booking Periode Berikutnya');
        // Sibling room Kamar 102 Superior (diskon 20% -> Rp 800.000)
        $detailRes->assertSee('Rp 800.000');
        // Active room discounted price (Rp 900.000)
        $detailRes->assertSee('Rp 900.000');
    }

    public function test_approve_booking_is_idempotent_and_prevents_duplicate_processing(): void
    {
        Mail::fake();
        $this->actingAs($this->superAdmin);

        $booking = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Calon Penghuni Idempoten',
            'email'                  => 'idempoten@example.com',
            'telp'                   => '081666777888',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);

        $this->put(route('admin.booking.approve', $booking->id))->assertSessionHas('success');
        $this->put(route('admin.booking.approve', $booking->id))->assertSessionHas('success');

        Mail::assertQueued(\App\Mail\BookingApprovedMail::class, 1);
    }

    public function test_super_admin_cannot_demote_self_or_last_super_admin(): void
    {
        $this->actingAs($this->superAdmin);

        $res = $this->put(route('admin.users.update', $this->superAdmin->id), [
            'name'  => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role'  => 'admin',
        ]);
        $res->assertSessionHas('failed');

        $this->superAdmin->refresh();
        $this->assertEquals('super_admin', $this->superAdmin->role);
    }

    public function test_admin_can_record_manual_tenant_and_early_checkout_without_deleting_history(): void
    {
        $this->actingAs($this->superAdmin);

        $manualRes = $this->post(route('admin.kamar.tamu.manual', $this->kamarA->id), [
            'name'           => 'Tamu Walk-In Offline',
            'telp'           => '081999111222',
            'email'          => 'walkin@example.com',
            'start_date'     => now()->toDateString(),
            'bulan'          => 1,
            'tahun'          => 0,
            'payment_method' => 'cash',
        ]);
        $manualRes->assertSessionHas('success');

        $tamu = Tamu::where('email', 'walkin@example.com')->first();
        $this->assertNotNull($tamu);
        $this->assertEquals('approved', $tamu->status);
        $this->assertEquals(1008000.0, (float) $tamu->total_price);

        $this->kamarA->refresh();
        $this->assertEquals('terisi', $this->kamarA->room_status);

        // Early checkout: room immediately becomes tersedia/kosong, while Tamu & total_price stay intact
        $checkoutRes = $this->patch(route('admin.kamar.tamu.checkout', [$this->kamarA->id, $tamu->id]));
        $checkoutRes->assertSessionHas('success');

        $tamu->refresh();
        $this->kamarA->refresh();

        $this->assertEquals('kosong', $this->kamarA->room_status);
        $this->assertEquals('approved', $tamu->status);
        $this->assertEquals(1008000.0, (float) $tamu->total_price);
    }

    public function test_admin_alerts_partial_renders_warning_flash_and_main_layout_has_video_scripts(): void
    {
        session()->flash('warning', 'Tidak ada foto yang diunggah.');
        $alertHtml = view('backend.dashboard.kosan.kamar.partials.alerts')->render();
        $this->assertStringContainsString('alert-warning', $alertHtml);
        $this->assertStringContainsString('Tidak ada foto yang diunggah.', $alertHtml);

        $this->actingAs($this->superAdmin);
        $editKamarHtml = $this->get(route('admin.kamar.create'));
        $editKamarHtml->assertStatus(200);
        $editKamarHtml->assertSee('detectVideoProvider', false);
        $editKamarHtml->assertSee('video-file-input', false);
    }

    public function test_properti_multi_image_upload_renders_frontend_slider_and_supports_deletion(): void
    {
        $this->actingAs($this->superAdmin);

        $images = [
            UploadedFile::fake()->image('fasad.jpg', 1200, 900),
            UploadedFile::fake()->image('lobi.jpg', 1200, 900),
            UploadedFile::fake()->image('dapur.png', 1000, 1250),
        ];

        $uploadRes = $this->put(route('admin.properti.update'), [
            'title'   => $this->kosan->title,
            'wilayah' => $this->kosan->wilayah,
            'images'  => $images,
        ]);
        $uploadRes->assertSessionHas('success');

        $savedImages = ProductImageKosan::where('product_kosan_id', $this->kosan->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $savedImages);
        foreach ($savedImages as $img) {
            Storage::disk('public')->assertExists($img->image);
        }

        $editRes = $this->get(route('admin.properti.edit'));
        $editRes->assertStatus(200);
        $editRes->assertSee('Foto Utama');
        foreach ($savedImages as $img) {
            $editRes->assertSee($img->image, false);
        }

        Cache::flush();
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('data-prop-slider', false);
        $homeRes->assertSee('class="jl-slider-btn jl-slider-btn-next"', false);
        $homeRes->assertSee('1 / 3', false);
        foreach ($savedImages as $img) {
            $homeRes->assertSee($img->image, false);
        }

        // Delete 2 of 3 images and confirm single image renders statically without slider controls
        $toDelete = [$savedImages[1]->id, $savedImages[2]->id];
        $deletedPaths = [$savedImages[1]->image, $savedImages[2]->image];
        $remaining = $savedImages[0];

        $deleteRes = $this->put(route('admin.properti.update'), [
            'title'         => $this->kosan->title,
            'wilayah'       => $this->kosan->wilayah,
            'delete_images' => $toDelete,
        ]);
        $deleteRes->assertSessionHas('success');

        $this->assertEquals(1, ProductImageKosan::where('product_kosan_id', $this->kosan->id)->count());
        foreach ($deletedPaths as $deletedPath) {
            Storage::disk('public')->assertMissing($deletedPath);
        }
        Storage::disk('public')->assertExists($remaining->image);

        Cache::flush();
        $homeSingleRes = $this->get(route('home'));
        $homeSingleRes->assertStatus(200);
        $homeSingleRes->assertSee($remaining->image, false);
        $homeSingleRes->assertDontSee('class="jl-slider-btn jl-slider-btn-next"', false);
        $homeSingleRes->assertDontSee('1 / 3', false);
    }

    public function test_paid_or_cod_pending_booking_respects_24_hour_sla_while_unpaid_expires_in_2_hours(): void
    {
        Mail::fake();

        $unpaid3h = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Unpaid 3h',
            'email'                  => 'unpaid3h@example.com',
            'telp'                   => '08111111101',
            'start_date'             => now()->addDays(10)->format('Y-m-d'),
            'end_date'               => now()->addDays(40)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $unpaid3h->id)->update(['created_at' => now()->subHours(3)]);

        $paid3h = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Paid 3h',
            'email'                  => 'paid3h@example.com',
            'telp'                   => '08111111102',
            'start_date'             => now()->addDays(50)->format('Y-m-d'),
            'end_date'               => now()->addDays(80)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/paid3h.png',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $paid3h->id)->update(['created_at' => now()->subHours(3)]);

        $cod3h = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'COD 3h',
            'email'                  => 'cod3h@example.com',
            'telp'                   => '08111111103',
            'start_date'             => now()->addDays(90)->format('Y-m-d'),
            'end_date'               => now()->addDays(120)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'cash',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $cod3h->id)->update(['created_at' => now()->subHours(3)]);

        $paid25h = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Paid 25h',
            'email'                  => 'paid25h@example.com',
            'telp'                   => '08111111104',
            'start_date'             => now()->addDays(130)->format('Y-m-d'),
            'end_date'               => now()->addDays(160)->format('Y-m-d'),
            'start_time'             => '10:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/paid25h.png',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $paid25h->id)->update(['created_at' => now()->subHours(25)]);

        Artisan::call('kosan:expire-pending', ['--hours' => 2, '--paid-hours' => 24]);

        $this->assertEquals('reject', $unpaid3h->fresh()->status);
        $this->assertEquals('pending', $paid3h->fresh()->status);
        $this->assertEquals('pending', $cod3h->fresh()->status);
        $this->assertEquals('reject', $paid25h->fresh()->status);

        Mail::assertQueued(BookingRejectedMail::class, 2);
    }

    public function test_shared_room_image_path_is_kept_until_last_referencing_row_is_deleted(): void
    {
        Storage::fake('public');
        $sharedPath = 'kamar/shared-room-photo.jpg';
        Storage::disk('public')->put($sharedPath, 'fake-image-content');

        $kamarB = ProductKamarKosan::create([
            'product_kosan_id' => $this->kosan->id,
            'room'             => 'Kamar 102 Shared',
        ]);

        $img1 = ProductKamarImageKosan::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'image'                  => $sharedPath,
        ]);
        $img2 = ProductKamarImageKosan::create([
            'product_kamar_kosan_id' => $kamarB->id,
            'image'                  => $sharedPath,
        ]);

        $img1->delete();
        Storage::disk('public')->assertExists($sharedPath);

        $img2->delete();
        Storage::disk('public')->assertMissing($sharedPath);
    }

    public function test_proof_of_transfer_is_served_only_from_private_disk(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->superAdmin);

        Storage::disk('public')->put('tamu/proof-of-transfer/legacy-public.png', 'public-bytes');
        $publicTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Tamu Legacy Public',
            'email'                  => 'legacypub@example.com',
            'telp'                   => '08123456001',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/legacy-public.png',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);

        // Never fall back to public disk
        $this->get(route('admin.booking.proof', $publicTamu->id))->assertStatus(404);

        Storage::disk('local')->put('tamu/proof-of-transfer/private-proof.png', 'private-bytes');
        $privateTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Tamu Private Proof',
            'email'                  => 'privateproof@example.com',
            'telp'                   => '08123456002',
            'start_date'             => now()->addDays(40)->format('Y-m-d'),
            'end_date'               => now()->addDays(70)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/private-proof.png',
            'total_price'            => 1008000,
            'status'                 => 'pending',
        ]);

        $this->get(route('admin.booking.proof', $privateTamu->id))->assertStatus(200);
    }

    public function test_checkout_preserves_dates_and_reject_guard_blocks_approved_booking(): void
    {
        $this->actingAs($this->superAdmin);

        $origStart = now()->subDays(5)->format('Y-m-d');
        $origEnd = now()->addDays(25)->format('Y-m-d');

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penghuni Checkout Audit',
            'email'                  => 'checkout-audit@example.com',
            'telp'                   => '08123456780',
            'start_date'             => $origStart,
            'end_date'               => $origEnd,
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1008000,
            'status'                 => 'approved',
        ]);

        // Approved booking cannot be rejected directly
        $rejectRes = $this->put(route('admin.booking.reject', $tamu->id), [
            'rejection_reason' => 'Coba tolak',
        ]);
        $rejectRes->assertSessionHas('failed');
        $this->assertEquals('approved', $tamu->fresh()->status);

        // Non-destructive checkout sets checked_out_at while keeping start_date & end_date intact
        $this->patch(route('admin.kamar.tamu.checkout', [$this->kamarA->id, $tamu->id]))
            ->assertSessionHas('success');

        $tamu->refresh();
        $this->kamarA->refresh();

        $this->assertNotNull($tamu->checked_out_at);
        $this->assertEquals($origStart, $tamu->start_date->format('Y-m-d'));
        $this->assertEquals($origEnd, $tamu->end_date->format('Y-m-d'));
        $this->assertEquals('kosong', $this->kamarA->room_status);

        // New tenant can book immediately on freed dates
        Mail::fake();
        $newBookingRes = $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Penghuni Pengganti',
            'telp'           => '081234567899',
            'email'          => 'pengganti@example.com',
            'start_date'     => now()->addDays(1)->format('Y-m-d'),
            'start_time'     => '12:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ]);
        $newBookingRes->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('tamus', ['email' => 'pengganti@example.com']);
    }

    public function test_renewal_preserves_old_proof_records_booking_payments_and_dashboard_uses_paid_at(): void
    {
        Storage::fake('local');
        $this->actingAs($this->superAdmin);

        Storage::disk('local')->put('tamu/proof-of-transfer/old-proof.png', 'old-bytes');

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Penghuni Perpanjang',
            'email'                  => 'perpanjang@example.com',
            'telp'                   => '081234567888',
            'start_date'             => now()->subDays(10)->format('Y-m-d'),
            'end_date'               => now()->addDays(10)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/old-proof.png',
            'total_price'            => 1008000,
            'status'                 => 'approved',
        ]);

        BookingPayment::create([
            'tamu_id'        => $tamu->id,
            'type'           => 'initial',
            'payment_method' => 'transfer',
            'amount'         => 1008000,
            'paid_at'        => now()->subMonths(2),
        ]);

        $newProof = UploadedFile::fake()->image('new-renewal.png');
        $this->put(route('admin.kamar.tamu.renew', [$this->kamarA->id, $tamu->id]), [
            'bulan'             => 1,
            'payment_method'    => 'transfer',
            'proof_of_transfer' => $newProof,
        ])->assertSessionHas('success');

        // Old proof file is preserved rather than deleted
        Storage::disk('local')->assertExists('tamu/proof-of-transfer/old-proof.png');
        $renewalPayment = BookingPayment::where('tamu_id', $tamu->id)->where('type', 'renewal')->first();
        $this->assertNotNull($renewalPayment);
        $this->assertEquals(1008000.0, (float) $renewalPayment->amount);
        Storage::disk('local')->assertExists($renewalPayment->proof_of_transfer);

        // Dashboard reflects current month renewal payment separately from past month payment
        $dashRes = $this->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertViewHas('currentMonthRevenue', fn ($rev) => (float) $rev === 1008000.0);
        $dashRes->assertViewHas('totalRevenue', fn ($rev) => (float) $rev === 2016000.0);
    }

    public function test_booking_validates_past_date_telp_inclusive_overlap_and_stores_breakdown(): void
    {
        Mail::fake();

        // Past start_date rejected
        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Tamu Kemarin',
            'telp'           => '08123456789',
            'email'          => 'kemarin@example.com',
            'start_date'     => now()->subDay()->format('Y-m-d'),
            'start_time'     => '12:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('start_date');

        // Invalid phone rejected
        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Tamu Telp Salah',
            'telp'           => 'not-a-phone',
            'email'          => 'telp@example.com',
            'start_date'     => now()->addDays(2)->format('Y-m-d'),
            'start_time'     => '12:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('telp');

        // Valid booking persists full price breakdown
        $startStr = now()->addDays(5)->format('Y-m-d');
        $endStr = \Carbon\Carbon::parse($startStr)->addMonthsNoOverflow(1)->format('Y-m-d');

        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Tamu Breakdown',
            'telp'           => '081234567890',
            'email'          => 'breakdown@example.com',
            'start_date'     => $startStr,
            'start_time'     => '13:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $saved = Tamu::where('email', 'breakdown@example.com')->first();
        $this->assertNotNull($saved);
        $this->assertEquals(1000000.0, (float) $saved->base_price);
        $this->assertEquals(100000.0, (float) $saved->discount_amount);
        $this->assertEquals(12.0, (float) $saved->ppn_percentage);
        $this->assertEquals(108000.0, (float) $saved->ppn_amount);
        $this->assertEquals(1008000.0, (float) $saved->total_price);

        // Inclusive date boundary (starting on the exact end_date of an existing booking) is blocked
        $this->post(route('tamu.booking', $this->kamarA->id), [
            'name'           => 'Tamu Overlap Ujung',
            'telp'           => '081234567891',
            'email'          => 'overlap-ujung@example.com',
            'start_date'     => $endStr,
            'start_time'     => '13:00',
            'bulan'          => 1,
            'payment_method' => 'cash',
        ])->assertSessionHas('failed');
    }

    public function test_booking_mailables_are_queued_and_approved_mail_lazily_generates_pdf(): void
    {
        $this->assertTrue(in_array(ShouldQueue::class, class_implements(BookingConfirmationMail::class)));
        $this->assertTrue(in_array(ShouldQueue::class, class_implements(BookingApprovedMail::class)));
        $this->assertTrue(in_array(ShouldQueue::class, class_implements(BookingRejectedMail::class)));

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Tamu Lazy PDF',
            'email'                  => 'lazypdf@example.com',
            'telp'                   => '081234567811',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1008000,
            'status'                 => 'approved',
        ]);

        $mail = new BookingApprovedMail($tamu);
        $attachments = $mail->attachments();
        $this->assertCount(1, $attachments);

        $rawData = $attachments[0]->attachWith(fn ($path) => null, fn ($data) => $data());
        $this->assertIsString($rawData);
        $this->assertStringStartsWith('%PDF', $rawData);
    }

    public function test_turnstile_rule_rejects_http_400_and_production_dummy_keys(): void
    {
        // HTTP 400 client error must fail verification (not fail-open)
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 400),
        ]);

        config(['services.turnstile.enabled' => true]);
        config(['services.turnstile.secret_key' => 'real-secret-key-for-test']);

        $validator = Validator::make(
            ['cf-turnstile-response' => 'invalid-token'],
            ['cf-turnstile-response' => ['required', new TurnstileRule]]
        );
        $this->assertTrue($validator->fails());

        // Production environment must reject dummy Cloudflare test key
        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            config(['services.turnstile.secret_key' => '1x00000000000000000000000000000000AA']);
            $prodValidator = Validator::make(
                ['cf-turnstile-response' => 'any-token'],
                ['cf-turnstile-response' => ['required', new TurnstileRule]]
            );
            $this->assertTrue($prodValidator->fails());
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_admin_layout_uses_jl_design_system_and_lazy_stacks_summernote_only_for_editors(): void
    {
        $this->actingAs($this->superAdmin);

        $dashRes = $this->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('jl-admin.css', false);
        $dashRes->assertDontSee('adminlte', false);
        $dashRes->assertSee('data-jl-toggle-sidebar', false);
        $dashRes->assertDontSee('sweetalert2', false);
        $dashRes->assertDontSee('summernote-lite.min.js', false);
        $dashRes->assertDontSee('jquery-3.6.0.min.js', false);

        $createRes = $this->get(route('admin.kamar.create'));
        $createRes->assertStatus(200);
        $createRes->assertSee('summernote-lite.min.js', false);
        $createRes->assertSee('jquery-3.6.0.min.js', false);
        $createRes->assertSee('id="kamarImagesInput" class="d-none"', false);
        $createRes->assertSee('id="btnResetKamarImages"', false);

        $propRes = $this->get(route('admin.properti.edit'));
        $propRes->assertStatus(200);
        $propRes->assertSee('summernote-lite.min.js', false);
        $propRes->assertSee('jquery-3.6.0.min.js', false);
    }

    public function test_frontend_drops_dead_cdn_adds_reset_filter_and_throttles_kamar_detail_views(): void
    {
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertDontSee('sweetalert2', false);

        $emptySearchRes = $this->get(route('home', ['search' => 'kamar-tidak-ditemukan-xyz']));
        $emptySearchRes->assertStatus(200);
        $emptySearchRes->assertSee('Tidak Ada Kamar Sesuai Pencarian');
        $emptySearchRes->assertSee('Reset Filter');

        $initialViews = (int) $this->kamarA->views;
        $this->get(route('kamar.detail', $this->kamarA->id))->assertStatus(200);
        $this->get(route('kamar.detail', $this->kamarA->id))->assertStatus(200);

        $this->assertEquals($initialViews + 1, (int) $this->kamarA->fresh()->views);
    }

    public function test_approve_booking_rejects_rejected_and_unavailable_room_and_tamu_hides_secrets(): void
    {
        $this->actingAs($this->superAdmin);

        $rejectedTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Rejected Tenant',
            'email'                  => 'rejected-tenant@example.com',
            'telp'                   => '08111111191',
            'start_date'             => now()->addDays(5)->format('Y-m-d'),
            'end_date'               => now()->addDays(35)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'proof_of_transfer'      => 'tamu/proof-of-transfer/secret-proof.png',
            'total_price'            => 1000000,
            'status'                 => 'reject',
        ]);

        // Verify Tamu serialization hides secret fields
        $serialized = $rejectedTamu->toArray();
        $this->assertArrayNotHasKey('access_token', $serialized);
        $this->assertArrayNotHasKey('proof_of_transfer', $serialized);

        // Cannot re-approve rejected booking
        $resRejected = $this->put(route('admin.booking.approve', $rejectedTamu->id));
        $resRejected->assertSessionHas('failed');
        $this->assertEquals('reject', $rejectedTamu->fresh()->status);

        // Cannot approve pending booking if room is tidak_tersedia
        $pendingTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Unavailable Room Pending',
            'email'                  => 'unavail@example.com',
            'telp'                   => '08111111192',
            'start_date'             => now()->addDays(40)->format('Y-m-d'),
            'end_date'               => now()->addDays(70)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);
        $this->kamarA->update(['status_ketersediaan' => 'tidak_tersedia']);

        $resUnavailable = $this->put(route('admin.booking.approve', $pendingTamu->id));
        $resUnavailable->assertSessionHas('failed');
        $this->assertEquals('pending', $pendingTamu->fresh()->status);
    }

    public function test_non_seamless_renewal_preserves_history_and_blocks_non_approved_and_destroy_guards(): void
    {
        $this->actingAs($this->superAdmin);

        $pendingTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Pending Cannot Renew',
            'email'                  => 'pending-renew@example.com',
            'telp'                   => '08111111193',
            'start_date'             => now()->addDays(15)->format('Y-m-d'),
            'end_date'               => now()->addDays(45)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);

        // Room deletion is blocked while active pending booking exists
        $delPending = $this->delete(route('admin.kamar.destroy', $this->kamarA->id));
        $delPending->assertSessionHas('failed');
        $this->assertNotSoftDeleted('product_kamar_kosans', ['id' => $this->kamarA->id]);

        // Renewing a pending booking is blocked
        $renewPending = $this->put(route('admin.kamar.tamu.renew', [$this->kamarA->id, $pendingTamu->id]), [
            'bulan' => 1,
        ]);
        $renewPending->assertSessionHas('failed');
        $this->assertEquals('pending', $pendingTamu->fresh()->status);

        // Approve booking (upcoming booking on future date) -> room delete still blocked
        $pendingTamu->update(['status' => 'approved']);
        $delUpcoming = $this->delete(route('admin.kamar.destroy', $this->kamarA->id));
        $delUpcoming->assertSessionHas('failed');

        // Explicit start_date renewal (non-seamless) preserves historical Tamu row and creates new Tamu + payment
        $originalStart = $pendingTamu->start_date->toDateString();
        $originalTotal = (float) $pendingTamu->total_price;
        $newStart = now()->addDays(50)->toDateString();

        $renewRes = $this->put(route('admin.kamar.tamu.renew', [$this->kamarA->id, $pendingTamu->id]), [
            'start_date' => $newStart,
            'bulan'      => 1,
        ]);
        $renewRes->assertSessionHas('success');

        $pendingTamu->refresh();
        $this->assertEquals($originalStart, $pendingTamu->start_date->toDateString());
        $this->assertEquals($originalTotal, (float) $pendingTamu->total_price);

        $newTamu = Tamu::where('product_kamar_kosan_id', $this->kamarA->id)
            ->where('id', '!=', $pendingTamu->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($newTamu);
        $this->assertEquals($newStart, $newTamu->start_date->toDateString());
        $this->assertTrue(BookingPayment::where('tamu_id', $newTamu->id)->where('type', 'renewal')->exists());
    }

    public function test_kosan_available_rooms_count_and_public_route_throttles(): void
    {
        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Active Pending Consistency',
            'email'                  => 'pending-sync@example.com',
            'telp'                   => '08111111194',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);

        $synced = $this->kosan->syncAvailableCount();
        $unloadedCount = $this->kosan->fresh()->available_rooms_count;
        $loadedCount = ProductKosan::with('productKamarKosan.tamu')->findOrFail($this->kosan->id)->available_rooms_count;

        $this->assertEquals($loadedCount, $unloadedCount);
        $this->assertEquals($loadedCount, $synced);

        $router = app('router');
        foreach (['booking.success', 'booking.download.invoice', 'check.date.kamar', 'api.wilayah.provinces'] as $routeName) {
            $route = $router->getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Missing route {$routeName}");
            $hasThrottle = collect($route->gatherMiddleware())->contains(fn ($m) => str_starts_with((string) $m, 'throttle:'));
            $this->assertTrue($hasThrottle, "Route {$routeName} should have throttle middleware");
        }
    }

    public function test_batch2_ui_contact_helper_eticket_breakdown_and_admin_form_safety(): void
    {
        // ContactHelper normalization across leading 0, 8, +62 URLs, and international +1 US format
        $this->assertEquals('13106292286', \App\Support\ContactHelper::DEFAULT_WHATSAPP);
        $this->assertEquals('13106292286', \App\Support\ContactHelper::normalizeWhatsappNumber('+1 (310) 629-2286'));
        $this->assertEquals('6281234567890', \App\Support\ContactHelper::normalizeWhatsappNumber('0812-3456-7890'));
        $this->assertEquals('6281234567890', \App\Support\ContactHelper::normalizeWhatsappNumber('81234567890'));
        $this->assertEquals('6281234567890', \App\Support\ContactHelper::normalizeWhatsappNumber('https://wa.me/081234567890'));

        \App\Models\SosialMedia::create([
            'title' => 'WhatsApp Admin',
            'icon'  => 'bi-whatsapp',
            'url'   => 'https://wa.me/081299998888',
        ]);
        Cache::forget('global_sosial_media');

        $tamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Batch2 E-Ticket User',
            'email'                  => 'batch2@example.com',
            'telp'                   => '081234567891',
            'start_date'             => now()->addDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(32)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'base_price'             => 1000000,
            'discount_amount'        => 100000,
            'ppn_percentage'         => 11,
            'ppn_amount'             => 99000,
            'total_price'            => 999000,
            'status'                 => 'pending',
        ]);

        $successRes = $this->get(route('booking.success', $tamu->access_token));
        $successRes->assertStatus(200);
        $successRes->assertSee('fa-shield-halved', false);
        $successRes->assertDontSee('fa-shield-check', false);
        $successRes->assertSee('https://wa.me/6281299998888', false);
        $successRes->assertSee('Subtotal Sewa');
        $successRes->assertSee('1.000.000');
        $successRes->assertSee('99.000');

        $bookingFormRes = $this->get(route('form.booking.kamar', $this->kamarA->id));
        $bookingFormRes->assertStatus(200);
        $bookingFormRes->assertDontSee('fa-calendar-exclamation', false);

        $this->actingAs($this->superAdmin);
        $usersRes = $this->get(route('admin.users.index'));
        $usersRes->assertStatus(200);
        $usersRes->assertSee('name="_editing_user_id"', false);

        $propertiRes = $this->get(route('admin.properti.edit'));
        $propertiRes->assertStatus(200);
        $propertiRes->assertSee('form.dataset.submitLoading', false);
    }

    public function test_batch3_dashboard_sql_aggregation_sosmed_http_validation_and_gallery_a11y(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. SosialMedia rejects non-HTTP schemes like javascript:// and accepts https://
        $badSosmedRes = $this->post(route('admin.sosial.media.insert'), [
            'title' => 'Bad Link',
            'url'   => 'javascript://alert(1)',
        ]);
        $badSosmedRes->assertSessionHasErrors(['url']);

        $goodSosmedRes = $this->post(route('admin.sosial.media.insert'), [
            'title' => 'Instagram Official',
            'url'   => 'https://instagram.com/jumalaliving',
        ]);
        $goodSosmedRes->assertSessionHas('success');

        // 2. Dashboard SQL aggregation combines BookingPayment + legacy Tamu and filters activePending()
        $paidTamu = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'SQL Agg Payment',
            'email'                  => 'sqlagg@example.com',
            'telp'                   => '081234567892',
            'start_date'             => now()->subDays(2)->format('Y-m-d'),
            'end_date'               => now()->addDays(28)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1500000,
            'status'                 => 'approved',
            'processed_at'           => now(),
        ]);
        BookingPayment::create([
            'tamu_id'        => $paidTamu->id,
            'type'           => 'initial',
            'payment_method' => 'transfer',
            'amount'         => 1500000,
            'period_start'   => $paidTamu->start_date->toDateString(),
            'period_end'     => $paidTamu->end_date->toDateString(),
            'paid_at'        => now(),
        ]);

        // Legacy approved tenant without BookingPayment row
        Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'SQL Agg Legacy',
            'email'                  => 'sqllegacy@example.com',
            'telp'                   => '081234567893',
            'start_date'             => now()->addDays(35)->format('Y-m-d'),
            'end_date'               => now()->addDays(65)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'cash',
            'total_price'            => 500000,
            'status'                 => 'approved',
            'processed_at'           => now(),
        ]);

        // Stale unpaid pending booking (>2h) must NOT inflate dashboard active pending count
        $stalePending = Tamu::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'name'                   => 'Stale Unpaid Pending',
            'email'                  => 'stalepending@example.com',
            'telp'                   => '081234567894',
            'start_date'             => now()->addDays(70)->format('Y-m-d'),
            'end_date'               => now()->addDays(100)->format('Y-m-d'),
            'start_time'             => '12:00',
            'payment_method'         => 'transfer',
            'total_price'            => 1000000,
            'status'                 => 'pending',
        ]);
        Tamu::where('id', $stalePending->id)->update(['created_at' => now()->subHours(5)]);

        $dashRes = $this->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertViewHas('totalRevenue', 2000000.0);
        $dashRes->assertViewHas('currentMonthRevenue', 2000000.0);
        $dashRes->assertViewHas('pendingBookingsCount', 0);

        // 3. Frontend gallery keyboard accessibility & reduced motion on booking-success
        ProductKamarImageKosan::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'image'                  => 'kamar/test-img-1.jpg',
        ]);
        ProductKamarImageKosan::create([
            'product_kamar_kosan_id' => $this->kamarA->id,
            'image'                  => 'kamar/test-img-2.jpg',
        ]);
        Cache::flush();

        $detailRes = $this->get(route('kamar.detail', $this->kamarA->id));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('role="button"', false);
        $detailRes->assertSee('tabindex="0"', false);
        $detailRes->assertSee('onkeydown=', false);
        $detailRes->assertSee('loading="lazy"', false);

        $successRes = $this->get(route('booking.success', $stalePending->access_token));
        $successRes->assertStatus(200);
        $successRes->assertSee('motion-reduce:animate-none', false);
    }

    public function test_batch4_legacy_cleanup_and_pdf_brand_palette(): void
    {
        $this->assertFileDoesNotExist(public_path('assets-dashboard-admin/css/custom-admin.css'));
        $this->assertFileDoesNotExist(public_path('assets-dashboard-admin/css/adminlte.min.css'));
        $this->assertFileExists(public_path('assets-dashboard-admin/css/jl-admin.css'));

        $invoiceView = file_get_contents(resource_path('views/pdf/booking_invoice.blade.php'));
        $this->assertIsString($invoiceView);
        $this->assertStringContainsString('#C9A45C', $invoiceView);
        $this->assertStringNotContainsString('#E60049', $invoiceView);
        $this->assertStringNotContainsString('#F3A833', $invoiceView);
        $this->assertStringNotContainsString('📌', $invoiceView);

        $galleryPartial = file_get_contents(resource_path('views/frontend/kosan/kamar/partials/_gallery.blade.php'));
        $this->assertIsString($galleryPartial);
        $this->assertStringNotContainsString('unsplash.com', $galleryPartial);
    }
}
