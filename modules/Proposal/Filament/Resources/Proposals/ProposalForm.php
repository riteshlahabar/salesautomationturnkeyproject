<?php

namespace Modules\Proposal\Filament\Resources\Proposals;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section as FormSection;
use Illuminate\Support\Str;
use Modules\Proposal\Enums\Section;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Services\ClientClaims;
use Modules\Research\Models\ResearchClaim;

/** The texts only. Prices and scope come from the solution, so they are not here. */
class ProposalForm
{
    /** @return list<Component> */
    public static function fields(): array
    {
        return [
            FormSection::make('What we say about the business')
                ->description('Each sentence needs the research it rests on. What is not a verified fact is shown to the client as our understanding.')
                ->columnSpanFull()
                ->schema([self::statements()]),
            FormSection::make('Texts')->columnSpanFull()->schema([
                Textarea::make('solution')->label('Why this solution')->required()->maxLength(1000)->rows(4)
                    ->validationMessages(['required' => 'Write why this solution fits.']),
                self::lines('benefits', 'Benefits', 'benefit'),
                self::lines('timeline', 'Steps of the work', 'step'),
                self::lines('next_steps', 'Next steps', 'next step'),
            ]),
        ];
    }

    private static function statements(): Repeater
    {
        return Repeater::make('statements')
            ->hiddenLabel()
            ->minItems(1)
            ->maxItems(30)
            ->addActionLabel('Add a sentence')
            ->columns(['lg' => 2])
            ->schema([
                Select::make('section')->label('Part')->options(Section::class)->required()
                    ->validationMessages(['required' => 'Choose the part of the proposal.']),
                Select::make('basis')->label('Based on')->multiple()->required()
                    ->options(fn (Proposal $record): array => self::claims($record))
                    ->validationMessages(['required' => 'Choose the research this rests on.']),
                Textarea::make('text')->label('Sentence')->required()->maxLength(400)->rows(2)->columnSpanFull()
                    ->validationMessages(['required' => 'Write the sentence.', 'max' => 'A sentence can have at most 400 characters.']),
            ]);
    }

    private static function lines(string $name, string $label, string $one): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->required()
            ->minItems(1)
            ->maxItems(10)
            ->addActionLabel("Add a {$one}")
            ->simple(Textarea::make('text')->required()->maxLength(400)->rows(2)
                ->validationMessages(['required' => "Write the {$one} or remove it.", 'max' => 'At most 400 characters.']));
    }

    /** @return array<string, string> "C12" => the claim */
    private static function claims(Proposal $proposal): array
    {
        // Every sentence of the form asks for the same list.
        return once(fn (): array => app(ClientClaims::class)->forSolution($proposal->latestVersion->solution_id)
            ->mapWithKeys(fn (ResearchClaim $claim): array => [
                "C{$claim->id}" => "{$claim->kind->getLabel()}: ".Str::limit($claim->statement, 120),
            ])
            ->put('U', 'The uploaded details of the business')
            ->all());
    }
}
