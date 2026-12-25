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
            ->assertSee('button.form.noValidate = true', false)
            ->assertSee('[data-validation-error]', false);
    }

    public function test_the_header_row_is_highlighted(): void
    {
        $this->signInAsSuperAdministrator();

        $this->get('/admin/services')->assertSee('.fi-ta-table > thead > tr > th', false);
    }
}
