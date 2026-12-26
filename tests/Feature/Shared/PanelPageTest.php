<?php

namespace Tests\Feature\Shared;

use Tests\PanelTestCase;

class PanelPageTest extends PanelTestCase
{
    public function test_forms_mark_required_fields_and_show_messages_inline(): void
    {
        $this->signInAsSuperAdministrator();

        $this->get('/admin/minimum-prices/create')
            ->assertOk()
            ->assertSee('fi-fo-field-label-required-mark', false)
            ->assertSee('button.form.noValidate = true', false);

        $this->assertStringContainsString('[data-validation-error]', $this->stylesheet('components'));
    }

    public function test_the_header_row_is_highlighted(): void
    {
        $this->assertStringContainsString('.fi-ta-table > thead > tr > th', $this->stylesheet('components'));
    }

    /** The version in the address is the time of the file, or browsers keep the old design after an update. */
    public function test_the_login_page_and_the_panel_load_the_design(): void
    {
        $this->assertLoadsTheDesign('/admin/login');

        $this->signInAsSuperAdministrator();
        $this->assertLoadsTheDesign('/admin/services');
    }

    private function assertLoadsTheDesign(string $page): void
    {
        $response = $this->get($page)->assertOk();

        foreach (['sidebar', 'layout', 'components'] as $sheet) {
            $response->assertSee("css/admin/{$sheet}.css?v=".filemtime(public_path("css/admin/{$sheet}.css")), false);
        }
    }

    private function stylesheet(string $name): string
    {
        return (string) file_get_contents(public_path("css/admin/{$name}.css"));
    }
}
