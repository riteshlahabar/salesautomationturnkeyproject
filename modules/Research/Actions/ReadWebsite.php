<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\ResearchSource;
use Modules\Research\Repositories\DossierRepository;
use Modules\Research\Services\WebsiteSignals;
use Modules\Research\Web\WebsiteReader;

/** Step 1, free: keeps the text of the website as evidence, with the facts that code can see. */
class ReadWebsite
{
    /** Things the PDF asks for that a website alone cannot show. */
    private const NEVER_CHECKED = 'Search visibility and advertising were not checked: only the business\'s own website is read.';

    public function __construct(
        private readonly WebsiteReader $reader,
        private readonly WebsiteSignals $signals,
        private readonly DossierRepository $dossiers,
    ) {}

    public function handle(ResearchDossier $dossier): void
    {
        $reading = $this->reader->read($dossier->business->website);

        DB::transaction(function () use ($dossier, $reading): void {
            $sources = array_map(fn ($page): ResearchSource => $dossier->sources()->create([
                'url' => $page->url,
                'title' => $page->title,
                'content' => $page->text,
                'fetched_at' => $page->fetchedAt,
            ]), $reading->pages);

            foreach ($reading->pages === [] ? [] : $this->signals->facts($reading->pages) as $fact) {
                $dossier->claims()->create([
                    'source_id' => $sources[$fact['page']]->id,
                    'section' => $fact['topic']->section(),
                    'topic' => $fact['topic'],
                    'statement' => $fact['statement'],
                    'kind' => ClaimKind::VerifiedFact,
                    'confidence' => Confidence::High,
                ]);
            }

            $dossier->website_read_at = now();
            $dossier->website_colours = $reading->colours;
            $this->dossiers->addLimitations($dossier, [...$reading->limitations, self::NEVER_CHECKED]);
        });
    }
}
