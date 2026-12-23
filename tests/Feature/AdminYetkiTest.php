<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminYetkiTest extends TestCase
{
    use RefreshDatabase;

    private Product $urun;
    private Product $silinmis;

    protected function setUp(): void
    {
        parent::setUp();
        $bilgi = ['description' => 'Test', 'price' => 100, 'image' => 'placeholder.jpg'];
        $this->urun = Product::create(['name' => 'Kreatin'] + $bilgi);
        $this->silinmis = Product::create(['name' => 'Protein'] + $bilgi);
        $this->silinmis->delete();
    }

    public static function yoneticiRotalari(): array
    {
        return [
            'panel' => ['GET', '/admin'],
            'ekleme formu' => ['GET', '/urun-ekle'],
            'kaydet' => ['POST', '/urun-kaydet'],
            'düzenleme formu' => ['GET', '/urun-duzenle/{urun}'],
            'güncelle' => ['PUT', '/urun-guncelle/{urun}'],
            'sil' => ['DELETE', '/urun-sil/{urun}'],
            'çöp kutusu' => ['GET', '/cop-kutusu'],
            'kurtar' => ['POST', '/urun-kurtar/{silinmis}'],
            'kalıcı sil' => ['DELETE', '/urun-kalici-sil/{silinmis}'],
        ];
    }

    private function istek(string $metod, string $yol)
    {
        $yol = str_replace(['{urun}', '{silinmis}'], [$this->urun->id, $this->silinmis->id], $yol);

        return $this->call($metod, $yol, ['name' => 'Yeni', 'description' => 'Yeni', 'price' => 50]);
    }

    #[DataProvider('yoneticiRotalari')]
    public function test_musteri_yonetici_islemi_yapamaz(string $metod, string $yol): void
    {
        $this->actingAs(User::factory()->create());

        $this->istek($metod, $yol)->assertForbidden();

        $this->assertSame(2, Product::withTrashed()->count());
        $this->assertSame('Kreatin', $this->urun->fresh()->name);
        $this->assertFalse($this->urun->fresh()->trashed());
        $this->assertTrue($this->silinmis->fresh()->trashed());
    }

    #[DataProvider('yoneticiRotalari')]
    public function test_ziyaretci_girise_yonlendirilir(string $metod, string $yol): void
    {
        $this->istek($metod, $yol)->assertRedirect('/login');
    }

    #[DataProvider('yoneticiRotalari')]
    public function test_yonetici_erisebilir(string $metod, string $yol): void
    {
        $this->actingAs(User::factory()->create()->forceFill(['is_admin' => true]));

        $this->assertContains($this->istek($metod, $yol)->status(), [200, 302]);
    }

    public function test_kayit_olurken_yonetici_olunamaz(): void
    {
        $this->post('/kayit-ol', [
            'name' => 'Deneme', 'email' => 'deneme@example.com', 'password' => 'gizli123', 'is_admin' => 1,
        ]);

        $this->assertFalse((bool) User::where('email', 'deneme@example.com')->firstOrFail()->is_admin);
    }
}
