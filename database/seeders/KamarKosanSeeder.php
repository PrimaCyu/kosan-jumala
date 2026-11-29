<?php

namespace Database\Seeders;

use App\Models\PriceKamar;
use App\Models\ProductKamarImageKosan;
use App\Models\ProductKamarKosan;
use App\Models\ProductKosan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class KamarKosanSeeder extends Seeder
{
    /**
     * Seed 5 unit kamar contoh Jumala Living secara idempoten.
     */
    public function run(): void
    {
        $kosan = ProductKosan::jumala();

        $rooms = [
            [
                'room'                => 'Kamar 101 — Standard Cozy',
                'tipe_kamar'          => 'Standard',
                'luas_kamar'          => '3x3 m',
                'lantai'              => 'Lantai 1',
                'status_ketersediaan' => 'tersedia',
                'cumulative_discount' => 0,
                'price_bulan'         => 950000,
                'price_tahun'         => 10500000,
                'fasilitas'           => 'Kasur Springbed, Lemari Pakaian, Meja & Kursi Belajar, Kipas Angin, Jendela / Ventilasi Bagus',
                'description'         => '<p>Unit nyaman di lantai 1 yang cocok untuk mahasiswi maupun pekerja. Dilengkapi pencahayaan alami yang baik serta perabotan kayu fungsional agar istirahat dan belajar tetap fokus.</p>',
                'catatan'             => 'Sudah termasuk Wi-Fi gedung dan air bersih. Akses langsung dekat area dapur bersama.',
                'image_file'          => 'kosan/kamar/seed-kamar-101.jpg',
                'views'               => 24,
            ],
            [
                'room'                => 'Kamar 102 — Superior Garden',
                'tipe_kamar'          => 'Superior',
                'luas_kamar'          => '3x3.5 m',
                'lantai'              => 'Lantai 1',
                'status_ketersediaan' => 'tersedia',
                'cumulative_discount' => 5,
                'price_bulan'         => 1350000,
                'price_tahun'         => 14800000,
                'fasilitas'           => 'AC, Kamar Mandi Dalam, Kasur Springbed, Lemari Pakaian, Meja & Kursi Belajar, Jendela / Ventilasi Bagus',
                'description'         => '<p>Kamar privat lantai 1 dengan kamar mandi dalam dan AC dingin. Menghadap area taman hijau yang tenang untuk kenyamanan tinggal jangka panjang.</p>',
                'catatan'             => 'Termasuk layanan kebersihan area luar rutin & akses Wi-Fi cepat.',
                'image_file'          => 'kosan/kamar/seed-kamar-102.jpg',
                'views'               => 38,
            ],
            [
                'room'                => 'Kamar 201 — Deluxe Balcony',
                'tipe_kamar'          => 'Deluxe',
                'luas_kamar'          => '3.5x4 m',
                'lantai'              => 'Lantai 2',
                'status_ketersediaan' => 'tersedia',
                'cumulative_discount' => 10,
                'price_bulan'         => 1750000,
                'price_tahun'         => 19200000,
                'fasilitas'           => 'AC, Kamar Mandi Dalam, Water Heater / Air Hangat, Kasur Springbed, Lemari Pakaian, Meja & Kursi Belajar, Balkon Kamar',
                'description'         => '<p>Unit Deluxe di lantai 2 dengan balkon pribadi dan pintu kaca lebar yang menghadirkan sirkulasi udara segar. Sudah dilengkapi water heater untuk kenyamanan setiap hari.</p>',
                'catatan'             => 'Promo potongan sewa 10% berlaku untuk booking langsung melalui website.',
                'image_file'          => 'kosan/kamar/seed-kamar-201.jpg',
                'views'               => 52,
            ],
            [
                'room'                => 'Kamar 202 — Deluxe Smart Suite',
                'tipe_kamar'          => 'Deluxe',
                'luas_kamar'          => '3.5x4 m',
                'lantai'              => 'Lantai 2',
                'status_ketersediaan' => 'tersedia',
                'cumulative_discount' => 10,
                'price_bulan'         => 1900000,
                'price_tahun'         => 20900000,
                'fasilitas'           => 'AC, Kamar Mandi Dalam, Water Heater / Air Hangat, Kasur Springbed, Lemari Pakaian, Meja & Kursi Belajar, TV / Smart TV, Wastafel',
                'description'         => '<p>Kamar modern dengan Smart TV, wastafel pribadi, serta area meja rias dan belajar yang lapang. Ideal untuk penghuni yang menginginkan suasana suite yang hangat dan privat.</p>',
                'catatan'             => 'Tersedia Smart TV siap pakai serta meja belajar ergonomis.',
                'image_file'          => 'kosan/kamar/seed-kamar-202.jpg',
                'views'               => 61,
            ],
            [
                'room'                => 'Kamar 203 — VIP Exclusive Suite',
                'tipe_kamar'          => 'VIP Suite',
                'luas_kamar'          => '4x5 m',
                'lantai'              => 'Lantai 2',
                'status_ketersediaan' => 'tersedia',
                'cumulative_discount' => 10,
                'price_bulan'         => 2450000,
                'price_tahun'         => 26800000,
                'fasilitas'           => 'AC, Kamar Mandi Dalam, Water Heater / Air Hangat, Kasur Springbed, Lemari Pakaian, Meja & Kursi Belajar, TV / Smart TV, Kulkas Mini, Wastafel, Balkon Kamar',
                'description'         => '<p>Tipe kamar paling luas di Jumala Living dengan fasilitas terlengkap: kulkas mini pribadi, Smart TV, balkon eksklusif, water heater, dan ruang gerak ekstra lega.</p>',
                'catatan'             => 'Prioritas parkir & unit sudut dengan pencahayaan pagi terbaik.',
                'image_file'          => 'kosan/kamar/seed-kamar-203.jpg',
                'views'               => 75,
            ],
        ];

        foreach ($rooms as $item) {
            $kamar = ProductKamarKosan::updateOrCreate(
                [
                    'product_kosan_id' => $kosan->id,
                    'room'             => $item['room'],
                ],
                [
                    'tipe_kamar'          => $item['tipe_kamar'],
                    'luas_kamar'          => $item['luas_kamar'],
                    'lantai'              => $item['lantai'],
                    'status_ketersediaan' => $item['status_ketersediaan'],
                    'cumulative_discount' => $item['cumulative_discount'],
                    'fasilitas'           => $item['fasilitas'],
                    'description'         => $item['description'],
                    'catatan'             => $item['catatan'],
                    'views'               => $item['views'],
                ]
            );

            PriceKamar::updateOrCreate(
                [
                    'product_kamar_kosan_id' => $kamar->id,
                    'kategori'               => 'bulan',
                ],
                [
                    'price'    => $item['price_bulan'],
                    'discount' => $item['cumulative_discount'],
                ]
            );

            PriceKamar::updateOrCreate(
                [
                    'product_kamar_kosan_id' => $kamar->id,
                    'kategori'               => 'tahun',
                ],
                [
                    'price'    => $item['price_tahun'],
                    'discount' => $item['cumulative_discount'],
                ]
            );

            $this->ensureFallbackRoomImage($item['image_file'], $item['room'], $item['tipe_kamar']);

            ProductKamarImageKosan::firstOrCreate([
                'product_kamar_kosan_id' => $kamar->id,
                'image'                  => $item['image_file'],
            ]);
        }

        $kosan->syncAvailableCount();
        Cache::forget('home_kamar_list');
        Cache::forget('home_kosan_list');
    }

    /**
     * Buat gambar fallback bernuansa Jumala Living via GD jika belum ada foto di storage.
     */
    private function ensureFallbackRoomImage(string $relativePath, string $roomName, string $roomType): void
    {
        $disk = Storage::disk('public');
        if ($disk->exists($relativePath) && $disk->size($relativePath) > 0) {
            return;
        }

        if (!function_exists('imagecreatetruecolor')) {
            return;
        }

        $width = 960;
        $height = 720;
        $img = imagecreatetruecolor($width, $height);

        $ivory = imagecolorallocate($img, 255, 248, 241);
        $brown = imagecolorallocate($img, 59, 35, 20);
        $gold  = imagecolorallocate($img, 201, 164, 92);
        $rose  = imagecolorallocate($img, 217, 154, 168);
        $cream = imagecolorallocate($img, 233, 221, 210);

        imagefill($img, 0, 0, $ivory);
        imagefilledrectangle($img, 0, 0, $width, 18, $brown);
        imagefilledrectangle($img, 0, $height - 18, $width, $height, $gold);
        imagefilledrectangle($img, 96, 130, $width - 96, $height - 130, $cream);
        imagefilledrectangle($img, 120, 154, $width - 120, $height - 154, $brown);
        imagefilledrectangle($img, 128, 162, 140, $height - 162, $rose);

        imagestring($img, 5, 180, 310, 'JUMALA LIVING - ' . strtoupper($roomType), $gold);
        imagestring($img, 5, 180, 355, preg_replace('/[^\x20-\x7E]/', '-', $roomName), $ivory);

        ob_start();
        imagejpeg($img, null, 88);
        $bytes = ob_get_clean();
        imagedestroy($img);

        if ($bytes !== false) {
            $disk->put($relativePath, $bytes);
        }
    }
}
