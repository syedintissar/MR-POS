<?php

namespace Tests\Feature;

use App\Actions\Sales\CompleteSale;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\DeveloperCredit;
use App\Support\SettingsCatalogue;
use Illuminate\Support\Str;
use Tests\Concerns\MakesStock;
use Tests\Concerns\RefreshesSeededDatabase;
use Tests\TestCase;

/** The developer's credit is printed on every receipt and document, and nobody in the shop can switch it off. */
class DeveloperCreditPrintTest extends TestCase
{
    use MakesStock;
    use RefreshesSeededDatabase;

    /** Every document that is printed and handed to a customer or a supplier. */
    private const DOCUMENTS = [
        'sales/print/thermal', 'sales/print/a4', 'sale-returns/print', 'service/print/thermal', 'service/print/a4',
        'customer-payments/receipt', 'quotations/print', 'customers/statement', 'purchases/print', 'purchase-returns/print', 'suppliers/statement',
    ];

    public function test_every_printed_document_includes_the_credit(): void
    {
        foreach (self::DOCUMENTS as $view) {
            $this->assertStringContainsString("@include('partials.print-credit')", file_get_contents(resource_path("views/{$view}.blade.php")), "{$view} prints the credit");
        }
        $this->assertSame('Software Designed and Developed by Engr. Syed Intissar Mehdi · Contact No 0319-0855540', DeveloperCredit::line());
    }

    public function test_it_is_not_a_setting_and_still_prints_when_the_shop_empties_its_own_footer(): void
    {
        foreach (array_keys(SettingsCatalogue::all()) as $key) {
            $this->assertStringNotContainsStringIgnoringCase('credit_line', $key);
            $this->assertStringNotContainsStringIgnoringCase('developer', $key);
        }

        $p = $this->stocked('5', '100', ['name' => 'Canon ink', 'sale_price' => '300']);
        $sale = app(CompleteSale::class)->execute([
            'idempotency_key' => (string) Str::uuid(), 'lines' => [['product_id' => $p->id, 'quantity' => '1']],
            'payments' => [['payment_method_id' => PaymentMethod::query()->where('code', 'cash')->value('id'), 'amount' => '300']],
        ], User::factory()->withRole('Manager')->create());

        $admin = User::factory()->withRole('Admin')->create();
        app(SettingsService::class)->set('receipt.footer', '', $admin);
        $this->actingAs($admin);

        foreach (['thermal', 'a4'] as $format) {
            $this->get("/sales/{$sale->id}/reprint/{$format}")->assertOk()
                ->assertSee(DeveloperCredit::BY)->assertSee(DeveloperCredit::NAME)->assertSee('Contact No '.DeveloperCredit::PHONE);
        }
        $this->get("/sales/{$sale->id}/pdf")->assertOk();
    }
}
