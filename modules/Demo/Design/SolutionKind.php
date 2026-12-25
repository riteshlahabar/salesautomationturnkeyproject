<?php

namespace Modules\Demo\Design;

use Modules\Research\Enums\OpportunityCategory;

/** What most people do with the solution: that decides which styles fit. */
enum SolutionKind: string
{
    /** Visitors look around and order. */
    case Shopfront = 'shopfront';

    /** Known customers, dealers or suppliers come back to their own place. */
    case Portal = 'portal';

    /** Staff work in it all day. */
    case Office = 'office';

    /** @param  list<string>  $categories  Kinds of opportunity the solution answers, the strongest first */
    public static function of(array $categories): self
    {
        return match (OpportunityCategory::tryFrom($categories[0] ?? '')) {
            OpportunityCategory::Website, OpportunityCategory::Ecommerce, OpportunityCategory::Marketplace => self::Shopfront,
            OpportunityCategory::CustomerPortal, OpportunityCategory::DealerPortal, OpportunityCategory::SupplierPortal,
            OpportunityCategory::AndroidApp, OpportunityCategory::IosApp => self::Portal,
            default => self::Office,
        };
    }
}
