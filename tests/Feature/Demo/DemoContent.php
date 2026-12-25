<?php

namespace Tests\Feature\Demo;

use Modules\Demo\Data\DemoSpec;

/** A design and the AI's answer to it, as big as real ones. */
class DemoContent
{
    public static function spec(int $solutionId = 7, int $businessId = 1): DemoSpec
    {
        return new DemoSpec(
            $solutionId,
            $businessId,
            'Milk order app',
            'Takes the daily milk orders and plans the morning round.',
            [
                ['name' => 'Dashboard', 'purpose' => 'See the day', 'elements' => ['orders today', 'litres by area']],
                ['name' => 'Orders', 'purpose' => 'Handle orders', 'elements' => ['order list', 'status']],
                ['name' => 'New order', 'purpose' => 'Take an order', 'elements' => ['order form', 'products']],
            ],
            [['name' => 'Morning round', 'steps' => ['Order is taken', 'Milk is packed', 'Milk is delivered']]],
            ['Payment by UPI', 'WhatsApp messages'],
        );
    }

    /** @return array<string, mixed> */
    public static function answer(): array
    {
        return [
            'theme' => 'teal',
            'welcome' => 'See how Asha Dairy could take orders and plan the morning round on one screen.',
            'screens' => [
                [
                    'id' => 'S1',
                    'heading' => 'Today at a glance',
                    'intro' => 'Orders and deliveries of this morning.',
                    'blocks' => [
                        ['kind' => 'figures', 'items' => [
                            ['label' => 'Orders today', 'value' => '5'],
                            ['label' => 'Litres to deliver', 'value' => '31'],
                            ['label' => 'Delivered', 'value' => '2'],
                        ], 'title' => 'This morning'],
                        ['kind' => 'chart', 'bars' => [
                            ['label' => 'Kothrud', 'amount' => 14],
                            ['label' => 'Baner', 'amount' => 11],
                            ['label' => 'Aundh', 'amount' => 6],
                        ], 'unit' => 'litres', 'title' => 'Litres by area'],
                        ['kind' => 'note', 'text' => 'Numbers change when orders come in.', 'title' => 'How to read this'],
                    ],
                    'menu' => 'Dashboard',
                ],
                [
                    'id' => 'S2',
                    'heading' => 'Orders for the morning round',
                    'intro' => 'Search, filter and move orders along.',
                    'blocks' => [[
                        'kind' => 'table',
                        'columns' => ['Customer', 'Product', 'Litres', 'Delivery date'],
                        'statuses' => ['New', 'Packed', 'Delivered'],
                        'rows' => [
                            ['cells' => ['Asha P.', 'Cow milk', '6', '26/12/2026'], 'status' => 'New'],
                            ['cells' => ['Ravi K.', 'Buffalo milk', '8', '26/12/2026'], 'status' => 'Packed'],
                            ['cells' => ['Meena S.', 'Cow milk', '5', '26/12/2026'], 'status' => 'Delivered'],
                            ['cells' => ['Imran T.', 'Cow milk', '6', '26/12/2026'], 'status' => 'Delivered'],
                            ['cells' => ['Lata D.', 'Buffalo milk', '6', '26/12/2026'], 'status' => 'New'],
                        ],
                        'title' => 'Orders',
                    ]],
                    'menu' => 'Orders',
                ],
                [
                    'id' => 'S3',
                    'heading' => 'Take a new order',
                    'intro' => 'A customer or your staff can fill this in.',
                    'blocks' => [
                        ['kind' => 'cards', 'items' => [
                            ['title' => 'Cow milk', 'text' => 'Fresh every morning.', 'note' => 'Most ordered'],
                            ['title' => 'Buffalo milk', 'text' => 'Rich and thick.', 'note' => ''],
                        ], 'action' => 'Choose', 'title' => 'Products'],
                        ['kind' => 'form', 'fields' => [
                            ['label' => 'Customer', 'type' => 'text', 'options' => [], 'is_required' => true],
                            ['label' => 'Product', 'type' => 'choice', 'options' => ['Cow milk', 'Buffalo milk'], 'is_required' => true],
                            ['label' => 'Litres', 'type' => 'number', 'options' => [], 'is_required' => true],
                            ['label' => 'Delivery date', 'type' => 'date', 'options' => [], 'is_required' => false],
                            ['label' => 'Mobile', 'type' => 'phone', 'options' => [], 'is_required' => false],
                            ['label' => 'Remarks', 'type' => 'long_text', 'options' => [], 'is_required' => false],
                        ], 'result' => 'The order is in the list for the morning.', 'button' => 'Place order', 'adds_to' => 'Orders', 'title' => 'New order'],
                    ],
                    'menu' => 'New order',
                ],
            ],
            'workflows' => [[
                'id' => 'W1',
                'screen' => 'S2',
                'steps' => [
                    ['text' => 'A customer orders before six.', 'result' => 'The order is in the list.', 'title' => 'Order is taken'],
                    ['text' => 'Staff pack the litres.', 'result' => 'The order is marked as packed.', 'title' => 'Milk is packed'],
                    ['text' => 'The driver delivers.', 'result' => 'The customer gets a message.', 'title' => 'Milk is delivered'],
                ],
                'title' => 'Morning round',
            ]],
            'simulated' => [
                ['text' => 'Payment by UPI is only shown, nothing is paid.', 'id' => 'F1'],
                ['text' => 'WhatsApp messages are not sent.', 'id' => 'F2'],
            ],
        ];
    }

    /** @return array<string, mixed> An answer that changes nothing, to fill in for a repair */
    public static function repair(): array
    {
        return ['theme' => 'teal', 'welcome' => '', 'screens' => [], 'workflows' => [], 'simulated' => []];
    }
}
