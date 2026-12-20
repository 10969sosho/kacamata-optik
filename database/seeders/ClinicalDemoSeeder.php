<?php

namespace Database\Seeders;

use App\Models\Anamnesis;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use App\Services\CustomerCreator;
use App\Services\SaveAnamnesis;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ClinicalDemoSeeder extends Seeder
{
    public function run(CustomerCreator $customers, SaveAnamnesis $exams): void
    {
        $password = getenv('DEMO_SALES_PASSWORD');
        if (! $password || Product::where('code', 'DEMO-01')->exists()) {
            throw new \RuntimeException('Password belum diatur atau data demo sudah ada.');
        }
        DB::transaction(function () use ($customers, $exams, $password): void {
            $lenses = [];
            foreach ([
                ['Lens', 'Clear Single Vision', 280000], ['Lens', 'Blue Filter', 450000], ['Lens', 'Photochromic', 690000], ['Lens', 'Progressive Comfort', 1250000], ['Lens', 'High Index 1.67', 980000], ['Lens', 'Polarized Grey', 750000],
                ['Frame', 'Bali Round', 320000], ['Frame', 'Kuta Square', 480000], ['Frame', 'Sanur Titanium', 850000], ['Softlens', 'Daily Clear', 180000], ['Softlens', 'Hazel Monthly', 120000], ['Case', 'Hard Shell', 65000], ['Case', 'Travel Pouch', 45000], ['Other Items', 'Cleaning Kit', 55000], ['Other Items', 'Microfiber', 25000],
            ] as $index => [$category,$name,$price]) {
                $product = Product::create(compact('category', 'name', 'price') + ['code' => sprintf('DEMO-%02d', $index + 1), 'brand' => 'ESY Demo', 'type' => $name, 'notes' => 'Data simulasi', 'is_active' => true]);
                if ($category === 'Lens') {
                    $lenses[] = $product;
                }
            }
            foreach (['ESY001', 'ESY002'] as $branch => $code) {
                $store = Store::whereCode($code)->where('is_active', true)->firstOrFail();
                $city = $branch ? 'Kuta' : 'Denpasar';
                $sales = User::create(['name' => 'Demo Sales Person '.$city, 'email' => strtolower($city).'@example.test', 'role' => 'staff', 'store_id' => $store->getKey(), 'password' => $password, 'status' => 'active']);
                $staff = [];
                foreach (($branch ? ['Rani', 'Bima'] : ['Dewi', 'Ardi']) as $i => $name) {
                    $staff[] = Refractionist::create(['code' => sprintf('ESY-R-%s-%03d', today()->format('y'), $branch * 2 + $i + 1), 'name' => 'Demo '.$name, 'store_id' => $store->getKey(), 'is_active' => true, 'notes' => 'Data simulasi']);
                }
                $people = [];
                foreach (['Ayu', 'Bayu', 'Citra', 'Dimas', 'Eka', 'Farhan', 'Gita', 'Hendra', 'Indah', 'Jaya', 'Kirana', 'Lukas'] as $i => $name) {
                    $people[] = $customers->create(['name' => 'Demo '.$name.' '.($branch ? 'Wijaya' : 'Pratama'), 'phone' => sprintf('0000%02d%06d', $branch + 1, $i + 1), 'email' => strtolower($name.'.'.$city).'@example.test', 'address' => 'Jl. Simulasi '.($i + 1).', '.$city, 'gender' => $i % 2 ? 'Laki-laki' : 'Perempuan', 'birth_date' => sprintf('%d-%02d-12', 1970 + $i * 3, $i + 1), 'registered_at' => today()->subDays(60 - $i)->toDateString()], $sales);
                }
                foreach (range(0, 17) as $i) {
                    $date = today()->subDays(max(0, 15 - $i) * 2)->toDateString();
                    $sph = -0.5 - ($i % 8) * 0.25;
                    $add = $i % 12 < 6 ? 1.5 : 0;
                    $files = [];
                    try {
                        foreach (['autoref', 'extra'] as $kind) {
                            $path = tempnam(sys_get_temp_dir(), 'esy');
                            $files[$kind] = $path;
                            file_put_contents($path, $this->sample($kind, $code, $date, $sph));
                        }
                        $exams->save(new Anamnesis, [
                            'store_id' => $store->getKey(), 'customer_id' => $people[$i % 12]->getKey(), 'input_date' => $date, 'refractionist_id' => $staff[$i % 2]->getKey(), 'product_id' => $lenses[($i + intdiv($i, 12)) % 6]->getKey(),
                            'purpose' => [Anamnesis::OPTIONS['purpose'][$i % 3]], 'glasses_usage' => ['Distance', 'Reading'], 'lifestyle' => ['Everyday Wear', Anamnesis::OPTIONS['lifestyle'][1 + $i % 6]], 'health_history' => $i % 5 === 0 ? ['Hypertension'] : ['None'],
                            'discomfort' => $i % 2 ? 'Demo - kurang jelas saat melihat jauh' : 'Demo - mata lelah saat membaca',
                            'previous_lens_type' => Anamnesis::LENS_TYPES[$i % 4], 'usage_duration' => ($i + 3).' bulan', 'prescription_type' => Anamnesis::PRESCRIPTION_TYPES[$i % 2],
                            'prev_r_sph' => $sph + 0.25, 'prev_l_sph' => $sph, 'prev_r_cyl' => -0.5, 'prev_l_cyl' => -0.25, 'prev_r_axis' => 90, 'prev_l_axis' => 85, 'prev_r_add' => $add, 'prev_l_add' => $add, 'prev_pd' => '62', 'prev_add_pd' => '60',
                            'final_r_sph' => $sph, 'final_l_sph' => $sph - 0.25, 'final_r_cyl' => -0.5, 'final_l_cyl' => -0.25, 'final_r_axis' => 90, 'final_l_axis' => 85, 'final_r_add' => $add, 'final_l_add' => $add, 'final_pd' => '62', 'final_add_pd' => '60',
                            'frame' => ['Bali Round', 'Kuta Square', 'Sanur Titanium'][$i % 3], 'price_frame' => [320000, 480000, 850000][$i % 3],
                            'autoref' => new UploadedFile($files['autoref'], 'demo-autoref.png', 'image/png', null, true),
                            'attachments' => [new UploadedFile($files['extra'], 'demo-lampiran.png', 'image/png', null, true)],
                            'customer_signature' => 'data:image/png;base64,'.base64_encode($this->sample('signature', $code, $date, $sph)),
                        ], $sales);
                    } finally {
                        foreach ($files as $path) {
                            unlink($path);
                        }
                    }
                }
            }
        });
    }

    private function sample(string $kind, string $code, string $date, float $sph): string
    {
        $image = imagecreatetruecolor(320, $kind === 'signature' ? 80 : 280);
        imagefill($image, 0, 0, imagecolorallocate($image, 250, 250, 249));
        $ink = imagecolorallocate($image, 24, 36, 64);
        if ($kind === 'signature') {
            imagesetthickness($image, 2);
            for ($x = 1; $x < 202; $x++) {
                imageline($image, 12 + $x, (int) (40 + sin($x / 8) * 18), 13 + $x, (int) (40 + sin(($x + 1) / 8) * 18), $ink);
            }
            imagestring($image, 5, 235, 32, 'DEMO', $ink);
        } else {
            $lines = $kind === 'autoref' ? ['AUTOREF PRE-TEST', '    SPH     CYL    AXIS', sprintf('R  %5.2f   -0.50    90', $sph), sprintf('L  %5.2f   -0.25    85', $sph - 0.25), 'PD  62 mm'] : ['LAMPIRAN PEMERIKSAAN', 'Frame dan lensa', 'Contoh dokumen tambahan', 'Bukan data pasien'];
            foreach (['EYE SEE YOU   /   DEMO', $code.'   '.$date, '----------------------------', ...$lines] as $n => $text) {
                imagestring($image, 5, 24, 20 + $n * 30, $text, $ink);
            }
        }
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }
}
