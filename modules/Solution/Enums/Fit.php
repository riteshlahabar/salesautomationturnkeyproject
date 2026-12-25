<?php

namespace Modules\Solution\Enums;

use Modules\Catalogue\Enums\Readiness;

/** How a module will be made. */
enum Fit: string
{
    case Ready = 'ready';
    case Configure = 'configure';
    case Customise = 'customise';
    case ThirdParty = 'third_party';
    case NewWork = 'new_work';

    /** The best a component can be used for. Something that is not a real product yet has to be built. */
    public static function bestFor(Readiness $readiness): self
    {
        return match ($readiness) {
            Readiness::ProductionReady => self::Ready,
            Readiness::Configurable => self::Configure,
            Readiness::RequiresCustomisation => self::Customise,
            Readiness::PrototypeOnly, Readiness::Simulated, Readiness::ResearchStage => self::NewWork,
        };
    }

    public function isMoreWorkThan(self $other): bool
    {
        $order = [self::Ready, self::Configure, self::Customise, self::ThirdParty, self::NewWork];

        return array_search($this, $order, true) > array_search($other, $order, true);
    }

    public function label(): string
    {
        return str_replace('_', ' ', $this->value);
    }
}
