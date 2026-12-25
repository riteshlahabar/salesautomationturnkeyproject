<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Str;
use Modules\Catalogue\Models\Component;
use Modules\Solution\Data\ActiveCatalogue;
use Modules\Solution\Data\Flags;
use Modules\Solution\Enums\Fit;
use Modules\Solution\Enums\FlagKind;
use Modules\Solution\Enums\Role;
use Modules\Solution\Support\Reference;

/** Checks one module against the catalogue. What the catalogue says wins over the AI. */
class ModuleChecker
{
    /** For one role in one module; more than this is a mistake. */
    private const int MOST_HOURS = 1000;

    public function __construct(
        private readonly ClientText $text,
        private readonly ClientName $name,
    ) {}

    /**
     * @param  array<string, mixed>  $answer
     * @param  string  $fallbackName  When the name is not fit to be shown
     * @param  list<string>  $needKeys  Checked needs that it answers
     * @return array<string, mixed> Fields of a SolutionModule
     */
    public function check(array $answer, string $fallbackName, array $needKeys, ActiveCatalogue $catalogue, Flags $flags): array
    {
        $name = $this->name->clean($answer['name'], 150) ?: $fallbackName;
        $serviceId = $this->knownId('S', $answer['service'], $catalogue->services->has(...), $name, $flags);
        $componentId = $this->knownId('K', $answer['component'], $catalogue->components->has(...), $name, $flags);
        [$fit, $note] = $this->fit(Fit::from($answer['fit']), $catalogue->components->get($componentId));

        if ($note !== null) {
            $flags->add(FlagKind::Readiness, "{$name}: {$note}");
        }

        if ($serviceId === null && $catalogue->services->isNotEmpty()) {
            $flags->add(FlagKind::NoService, "{$name}: no active service in the catalogue covers it.");
        }

        return [
            'name' => $name,
            'description' => $this->text->clean($answer['description']),
            'need_keys' => $needKeys,
            'fit' => $fit,
            'fit_note' => $note,
            'service_id' => $serviceId,
            'component_id' => $componentId,
            'integrations' => $this->integrations($answer['integrations'], $fit, $name, $catalogue, $flags),
            'hours' => $this->hours($answer['hours'], $name, $flags),
        ];
    }

    /** @param  callable(int): bool  $isKnown */
    private function knownId(string $prefix, string $reference, callable $isKnown, string $name, Flags $flags): ?int
    {
        if (trim($reference) === '') {
            return null;
        }

        $id = Reference::read($prefix, $reference);

        if ($id !== null && $isKnown($id)) {
            return $id;
        }

        $flags->add(FlagKind::RefusedId, "{$name}: \"".Str::limit(trim($reference), 20).'" is not in the catalogue or is switched off, so it was refused.');

        return null;
    }

    /** @return array{Fit, string|null} How it is made, and why that differs from what the AI said */
    private function fit(Fit $claimed, ?Component $component): array
    {
        if ($component === null) {
            return in_array($claimed, [Fit::ThirdParty, Fit::NewWork], true)
                ? [$claimed, null]
                : [Fit::NewWork, 'No component in the catalogue backs it, so it counts as new work.'];
        }

        $best = Fit::bestFor($component->readiness);

        // An outside service can do the work of a component that is a real product, not of one that is only an idea.
        if ($claimed === Fit::ThirdParty && $best !== Fit::NewWork) {
            return [$claimed, null];
        }

        return $best->isMoreWorkThan($claimed)
            ? [$best, "The component \"{$component->name}\" is \"{$component->readiness->getLabel()}\", so it counts as {$best->label()}."]
            : [$claimed, null];
    }

    /**
     * @param  list<array{name: string, component: string}>  $answer
     * @return list<array{name: string, is_supported: bool}>
     */
    private function integrations(array $answer, Fit $fit, string $moduleName, ActiveCatalogue $catalogue, Flags $flags): array
    {
        $integrations = [];

        foreach ($answer as $integration) {
            $name = $this->text->clean($integration['name'], 100);

            if ($name !== '') {
                $id = $this->knownId('K', $integration['component'], $catalogue->components->has(...), $name, $flags);
                $integrations[Str::lower($name)] = ['name' => $name, 'is_supported' => $this->isUsable($catalogue->components->get($id))];
            }
        }

        if ($integrations === [] && $fit === Fit::ThirdParty) {
            $integrations[] = ['name' => $moduleName, 'is_supported' => false];
        }

        foreach ($integrations as $integration) {
            if (! $integration['is_supported']) {
                $flags->add(FlagKind::UnsupportedIntegration, "{$integration['name']}: no usable component in the catalogue connects it. Check that it can be done.");
            }
        }

        return array_values($integrations);
    }

    private function isUsable(?Component $component): bool
    {
        return $component !== null && Fit::bestFor($component->readiness) !== Fit::NewWork;
    }

    /**
     * @param  array<string, int>  $answer
     * @return array<string, int> By role
     */
    private function hours(array $answer, string $name, Flags $flags): array
    {
        $hours = [];

        foreach (Role::cases() as $role) {
            $hours[$role->value] = max(0, min(self::MOST_HOURS, $answer[$role->value]));

            if ($hours[$role->value] !== $answer[$role->value]) {
                $flags->add(FlagKind::Hours, "{$name}: the AI's hours for the {$role->label()} were not realistic and were changed to {$hours[$role->value]}.");
            }
        }

        if (array_sum($hours) === 0) {
            $flags->add(FlagKind::Hours, "{$name}: it has no hours of work.");
        }

        return $hours;
    }
}
