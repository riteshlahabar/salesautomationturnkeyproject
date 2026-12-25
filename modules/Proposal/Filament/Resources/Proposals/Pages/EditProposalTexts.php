<?php

namespace Modules\Proposal\Filament\Resources\Proposals\Pages;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Modules\Proposal\Actions\EditProposal;
use Modules\Proposal\Data\Statement;
use Modules\Proposal\Filament\Resources\Proposals\ProposalResource;
use Modules\Proposal\Models\Proposal;
use Modules\Shared\Filament\EditPage;

/** Saving makes a new version, which waits for approval again. */
class EditProposalTexts extends EditPage
{
    protected static string $resource = ProposalResource::class;

    /** The version in the form. Somebody else can make a newer one while it is open. */
    #[Locked]
    public int $versionId;

    public function getTitle(): string
    {
        return 'Edit the proposal of '.$this->getRecord()->business->business_name;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $version = $this->getRecord()->latestVersion;
        $content = $version->writtenContent();
        abort_if($content === null, 404);
        $this->versionId = $version->id;

        return [
            ...$content->toArray(),
            'statements' => array_map(fn (Statement $statement): array => [
                'section' => $statement->section->value,
                'text' => $statement->text,
                'basis' => $statement->basis(),
            ], $content->statements),
        ];
    }

    /**
     * @param  Proposal  $record
     */
    protected function store(Model $record, array $data): Model
    {
        app(EditProposal::class)->handle($this->versionId, $data);

        return $record->refresh();
    }

    protected function getRedirectUrl(): string
    {
        return ProposalResource::getUrl('view', ['record' => $this->getRecord()->getKey()]);
    }
}
