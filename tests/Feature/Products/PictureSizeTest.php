<?php

namespace Tests\Feature\Products;

use App\Services\SettingsService;
use Tests\Concerns\ActsAsRoles;
use Tests\Concerns\MakesStock;
use Tests\Concerns\RefreshesSeededDatabase;
use Tests\TestCase;

/** The administrator chooses how big product pictures are shown (Settings -> Product pictures). */
class PictureSizeTest extends TestCase
{
    use ActsAsRoles;
    use MakesStock;
    use RefreshesSeededDatabase;

    private const FORM = [
        'pictures_list_width' => 90, 'pictures_list_height' => 70, 'pictures_till_width' => 120, 'pictures_till_height' => 100,
        'pictures_page_width' => 250, 'pictures_page_height' => 400,
    ];

    public function test_the_sizes_start_as_they_were_before_the_setting_existed(): void
    {
        $p = $this->stocked('1', '10', ['image_path' => 'products/abc.jpg']);
        $this->as('Admin');

        $this->get('/products')->assertOk()->assertSee('style="width:44px;height:44px"', false);
        $this->get('/pos')->assertOk()->assertSee('style="width:56px;height:56px"', false);
        $this->get("/products/{$p->id}")->assertOk()->assertSee('style="width:320px;max-height:256px"', false);
    }

    public function test_the_admin_sets_width_and_height_for_the_list_the_till_and_the_product_page(): void
    {
        $p = $this->stocked('1', '10', ['image_path' => 'products/abc.jpg']);
        $this->stocked('1', '10', ['image_path' => null]);
        $this->as('Admin');

        $this->get('/admin/settings/pictures')->assertOk()->assertSee('Till quick picks: picture width (pixels)')->assertSee('picture-preview', false);
        $this->put('/admin/settings/pictures', self::FORM)->assertSessionHasNoErrors()->assertRedirect('/admin/settings/pictures');

        $html = $this->get('/products')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'style="width:90px;height:70px"'), 'the picture and the "no pic" box have the same size');
        $this->assertSame(2, substr_count($this->get('/pos')->assertOk()->getContent(), 'style="width:120px;height:100px"'));
        $this->get("/products/{$p->id}")->assertOk()->assertSee('style="width:250px;max-height:400px"', false);
    }

    public function test_sizes_that_would_break_the_page_are_refused_and_only_an_admin_may_change_them(): void
    {
        $this->as('Admin')->put('/admin/settings/pictures', array_merge(self::FORM, ['pictures_list_width' => 5, 'pictures_till_height' => 5000, 'pictures_page_width' => 'wide']))
            ->assertSessionHasErrors(['pictures_list_width', 'pictures_till_height', 'pictures_page_width']);
        $this->assertSame(44, app(SettingsService::class)->int('pictures.list_width'));

        $this->as('Manager')->put('/admin/settings/pictures', self::FORM)->assertForbidden();
    }
}
