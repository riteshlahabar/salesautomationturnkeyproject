<?php

namespace Modules\Solution\Filament\Resources\Solutions\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Actions\SavePricingSettings;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Filament\FieldMessages;
use Modules\Solution\Filament\Resources\Solutions\CostSettingsForm;
use Modules\Solution\Filament\Resources\Solutions\SolutionResource;
use Modules\Solution\Repositories\PricingSettingRepository;
use Modules\Solution\Services\PriceRights;
use Modules\Solution\Support\SettingText;

/** What a price is worked out from. Internal, and only for a Super Administrator. */
class EditCostSettings extends Page
{
    protected static string $resource = SolutionResource::class;

    protected static ?string $title = 'Cost settings';

    protected static ?string $breadcrumb = 'Cost settings';

    protected ?string $subheading = 'Internal, never shown to a client. Changes count only for new solutions and for prices you change by hand later. '
        .'Prices that were given before stay as they are.';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && app(PriceRights::class)->allows(Filament::auth()->user());
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(CostSettingsForm::sections());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $typed = $this->form->getState();
        $values = [];

        foreach (PricingKey::cases() as $key) {
            $values[$key->value] = SettingText::read($key, (string) $typed[$key->value]);
        }

        try {
            app(SavePricingSettings::class)->handle(Filament::auth()->user(), $values);
        } catch (ActionRefused $refused) {
            Notification::make()->title($refused->getMessage())->danger()->persistent()->send();

            return;
        } catch (ValidationException $wrong) {
            throw FieldMessages::under($this->form, $wrong);
        }

        $this->fillForm();
        Notification::make()->title('The cost settings were saved.')->success()->send();
    }

    private function fillForm(): void
    {
        $saved = app(PricingSettingRepository::class)->saved();
        $texts = [];

        foreach (PricingKey::cases() as $key) {
            $texts[$key->value] = SettingText::from($key, $saved[$key->value] ?? $key->startingValue());
        }

        $this->form->fill($texts);
    }
}
