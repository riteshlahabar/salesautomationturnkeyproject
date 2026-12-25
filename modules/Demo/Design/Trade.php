<?php

namespace Modules\Demo\Design;

/** The kind of business, found in its uploaded type. It gives the colours when its website gives none. */
enum Trade: string
{
    case Health = 'health';
    case Education = 'education';
    case Food = 'food';
    case Hospitality = 'hospitality';
    case Beauty = 'beauty';
    case Farming = 'farming';
    case Transport = 'transport';
    case Building = 'building';
    case Factory = 'factory';
    case Professional = 'professional';
    case Shop = 'shop';
    case General = 'general';

    public static function of(?string $businessType): self
    {
        foreach (self::cases() as $trade) {
            if ($trade !== self::General && preg_match('/\b(?:'.$trade->words().')/iu', (string) $businessType) === 1) {
                return $trade;
            }
        }

        return self::General;
    }

    /** Work with machines, goods and sites: these businesses get the more compact styles. */
    public function isIndustrial(): bool
    {
        return in_array($this, [self::Farming, self::Transport, self::Building, self::Factory], true);
    }

    /** @return list<array{string, string}> Main colour and second colour */
    public function colours(): array
    {
        return match ($this) {
            self::Health => [['#0f766e', '#f2a65a'], ['#1d5fa8', '#3fb8a5']],
            self::Education => [['#1e3a8a', '#f5b700'], ['#6d28d9', '#f59e8b']],
            self::Food => [['#9a3412', '#f2b632'], ['#166534', '#f0a04b']],
            self::Hospitality => [['#7c2d12', '#d9a441'], ['#134e4a', '#e0b469']],
            self::Beauty => [['#9d174d', '#e9b8c9'], ['#6b2d5c', '#d8a47f']],
            self::Farming => [['#3f6212', '#e3b23c'], ['#14532d', '#c98b3a']],
            self::Transport => [['#1e40af', '#f59e0b'], ['#b91c1c', '#64748b']],
            self::Building => [['#b45309', '#475569'], ['#334155', '#f0a202']],
            self::Factory => [['#1f4e79', '#f28c28'], ['#374151', '#2a9d8f']],
            self::Professional => [['#1e3a5f', '#c8a45c'], ['#0f4c5c', '#e08e45']],
            self::Shop => [['#be123c', '#f2b134'], ['#5b21b6', '#2bb5a0']],
            self::General => [['#1d4ed8', '#f2a541'], ['#0f766e', '#f4845f']],
        };
    }

    /** Beginnings of words, so "manufactur" also finds "manufacturer". */
    private function words(): string
    {
        return match ($this) {
            self::Health => 'clinic|hospital|doctor|dent|pharma|medic|diagnos|physio|patholog|ayurved|health|nursing|optic',
            self::Education => 'school|college|coaching|class(?:es)?\b|tuition|institut|academ|educat|training|teach|library|playgroup',
            self::Food => 'dairy|milk|food|sweets?\b|baker|cakes?\b|grocer|kirana|spice|masala|snack|cater|juice|meat|fish|tea\b|coffee|farsan',
            self::Hospitality => 'restaurant|hotel|caf[eé]|resort|lodg|travel|tour|banquet|event|wedding|hall\b',
            self::Beauty => 'salon|beaut|spa\b|parlou?r|cosmetic|gym|fitness|yoga|jewel|fashion|boutique|garment|cloth|textile|saree',
            self::Farming => 'agri|farm|seed|fertili|nursery|poultry|tractor|irrigat',
            self::Transport => 'transport|logistic|courier|cargo|tanker|fleet|cars?\b|auto(?:mobile|motive)?s?\b|garage|vehicle|tyre|taxi|warehous',
            self::Building => 'construct|build|contractor|cement|tiles?\b|hardware|paint|plumb|electric|interior|furnitur|architect|real estate|propert',
            self::Factory => 'manufactur|factor|industr|engineer|machin|steel|metal|plastic|chemical|packag|fabricat|foundry|tools?\b',
            self::Professional => 'account|tax|legal|law|advocate|consult|financ|insur|software|it\b|agenc|market|print|securit|service',
            self::Shop => 'shop|store|mart\b|retail|wholesale|trad|distribut|supermarket|electronic|mobile|gift|book',
            self::General => '',
        };
    }
}
