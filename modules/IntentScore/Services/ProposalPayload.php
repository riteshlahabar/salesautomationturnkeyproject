<?php

namespace Modules\IntentScore\Services;

use JsonException;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Exceptions\ProposalRefused;
use Modules\Shared\Support\Money;

/** Writes a proposal the way the portal wants it. */
class ProposalPayload
{
    /** @throws ProposalRefused */
    public function json(ProposalToPublish $proposal, string $externalId): string
    {
        $data = [
            'external_id' => $externalId,
            'business_name' => $proposal->businessName,
            ...$this->rupees([
                'essentials_price' => $proposal->essentialsPricePaise,
                'plus_price' => $proposal->plusPricePaise,
            ]),
            'html_page' => $proposal->htmlPage,
            ...array_filter($proposal->details, filled(...)),
        ];

        try {
            return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            throw new ProposalRefused(['proposal' => 'The page or a text holds characters that are not correct UTF-8.']);
        }
    }

    /**
     * The portal takes whole rupees. Rounding would change the price without anyone knowing.
     *
     * @param  array<string, int>  $paise
     * @return array<string, int>
     */
    private function rupees(array $paise): array
    {
        $broken = array_filter($paise, fn (int $amount): bool => $amount % 100 !== 0);

        if ($broken !== []) {
            throw new ProposalRefused(array_map(
                fn (int $amount): string => 'The price '.Money::format($amount).' is not a whole number of rupees.',
                $broken,
            ));
        }

        return array_map(fn (int $amount): int => intdiv($amount, 100), $paise);
    }
}
