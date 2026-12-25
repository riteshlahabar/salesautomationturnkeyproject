<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\Topic;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\ResearchSource;
use Modules\Research\Prompts\ExtractPrompt;
use Modules\Research\Services\QuoteChecker;
use Modules\Research\Web\InjectionFilter;

/** Step 2, cheap model: facts from the pages. A fact is "verified" only when code finds its quote on a page. */
class ExtractFacts
{
    private const MOST_FACTS = 40;

    public function __construct(
        private readonly AiClient $ai,
        private readonly QuoteChecker $quotes,
        private readonly InjectionFilter $filter,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(ResearchDossier $dossier): void
    {
        $sources = $dossier->sources()->orderBy('id')->get()->filter(fn (ResearchSource $source): bool => $source->content !== '');
        $answer = $sources->isEmpty() ? null : $this->ai->structured(ExtractPrompt::request($dossier->business, $sources));

        DB::transaction(function () use ($dossier, $sources, $answer): void {
            foreach (array_slice($answer->data['facts'] ?? [], 0, self::MOST_FACTS) as $fact) {
                if (trim($this->filter->clean($fact['statement'])) !== '') {
                    $dossier->claims()->create($this->claim($fact, $sources));
                }
            }

            $dossier->update(['facts_extracted_at' => now()]);

            if ($answer !== null) {
                $this->audit->madeByAi($dossier, 'Facts', $answer->usageId);
            }
        });
    }

    /**
     * @param  array{topic: string, statement: string, quote: string, confidence: string}  $fact
     * @param  Collection<int, ResearchSource>  $sources
     * @return array<string, mixed>
     */
    private function claim(array $fact, Collection $sources): array
    {
        $topic = Topic::from($fact['topic']);
        $proof = $this->quotes->check($fact['statement'], $fact['quote'], $sources);
        $isProven = $proof instanceof ResearchSource;

        return [
            'source_id' => $isProven ? $proof->id : null,
            'section' => $topic->section(),
            'topic' => $topic,
            'statement' => Str::limit($fact['statement'], 500),
            'kind' => $isProven ? ClaimKind::VerifiedFact : ClaimKind::Assumption,
            'confidence' => $isProven ? Confidence::from($fact['confidence']) : Confidence::Low,
            'quote' => $isProven ? Str::limit($fact['quote'], 1000) : null,
            'downgrade_reason' => $isProven ? null : $proof,
        ];
    }
}
