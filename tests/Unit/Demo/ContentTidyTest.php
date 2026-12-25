<?php

namespace Tests\Unit\Demo;

use Modules\Demo\Content\BlockTidy;
use Modules\Demo\Content\ContentTidy;
use PHPUnit\Framework\TestCase;
use Tests\Feature\Demo\DemoContent;

class ContentTidyTest extends TestCase
{
    public function test_unknown_and_repeated_parts_are_left_out_and_the_order_is_that_of_the_design(): void
    {
        $answer = DemoContent::answer();
        $answer['screens'] = [$answer['screens'][2], ['id' => 's1 '] + $answer['screens'][0], ['heading' => 'Again'] + $answer['screens'][0], ['id' => 'S9'] + $answer['screens'][1]];
        $answer['workflows'][0]['screen'] = 'S9';

        $content = (new ContentTidy(new BlockTidy))->tidy($answer, DemoContent::spec());

        $this->assertSame(['S1', 'S3'], array_keys($content['screens']));
        $this->assertSame(['Today at a glance', 'S1'], [$content['screens']['S1']['heading'], $content['workflows']['W1']['screen']]);
    }

    public function test_table_rows_fit_the_headings_and_the_statuses(): void
    {
        $table = (new BlockTidy)->tidy([
            'kind' => 'table',
            'title' => 'Orders',
            'columns' => ['Customer', 'status', 'Litres'],
            'statuses' => ['New', 'Done', 'New'],
            'rows' => [['cells' => ["Asha\n\u{0} P.", 'x', '5', 'too many'], 'status' => 'done'], ['cells' => ['Ravi'], 'status' => 'Lost']],
        ]);

        $this->assertSame(['Customer', 'Litres'], $table['columns']);
        $this->assertSame(['New', 'Done'], $table['statuses']);
        $this->assertSame([['cells' => ['Asha P.', '5'], 'status' => 'Done'], ['cells' => ['Ravi', ''], 'status' => 'New']], $table['rows']);
    }

    public function test_long_lists_and_texts_are_cut_and_empty_blocks_dropped(): void
    {
        $bar = ['label' => str_repeat('a', 500), 'amount' => -5];
        $chart = (new BlockTidy)->tidy(['kind' => 'chart', 'title' => 'x', 'unit' => 'x', 'bars' => array_fill(0, 50, $bar)]);

        $this->assertSame([12, 0, 0], [count($chart['bars']), $chart['bars'][0]['amount'], $chart['bars'][0]['percent']]);
        $this->assertLessThan(90, strlen($chart['bars'][0]['label']));
        $this->assertNull((new BlockTidy)->tidy(['kind' => 'cards', 'title' => 'x', 'action' => 'x', 'items' => []]));
    }

    public function test_a_choice_without_options_becomes_a_text_field(): void
    {
        $form = DemoContent::answer()['screens'][2]['blocks'][1];
        $form['fields'][1]['options'] = [' '];

        $this->assertSame('text', (new BlockTidy)->tidy($form)['fields'][1]['type']);
    }
}
