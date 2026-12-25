<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum Topic: string implements HasLabel
{
    use LabelFromValue;

    case BusinessProfile = 'business_profile';
    case Industry = 'industry';
    case Location = 'location';
    case BusinessModel = 'business_model';
    case ProductsServices = 'products_services';
    case CustomerSegments = 'customer_segments';
    case RevenueModel = 'revenue_model';
    case MarketPosition = 'market_position';
    case BusinessScale = 'business_scale';
    case DecisionMaker = 'decision_maker';
    case GrowthSignal = 'growth_signal';
    case WebsiteQuality = 'website_quality';
    case MobileExperience = 'mobile_experience';
    case SocialMedia = 'social_media';
    case ContactChannel = 'contact_channel';
    case OrderingBooking = 'ordering_booking';
    case SelfService = 'self_service';
    case Workflow = 'workflow';
    case Competitor = 'competitor';

    public function section(): DossierSection
    {
        return match ($this) {
            self::WebsiteQuality, self::MobileExperience, self::SocialMedia, self::ContactChannel,
            self::OrderingBooking, self::SelfService => DossierSection::DigitalPresence,
            self::Workflow => DossierSection::Workflows,
            self::Competitor => DossierSection::Competitors,
            default => DossierSection::Overview,
        };
    }

    /** @return list<self> Topics every dossier should cover; a gap is written down as missing */
    public static function expected(): array
    {
        return [
            self::BusinessProfile, self::Industry, self::Location, self::BusinessModel, self::ProductsServices,
            self::CustomerSegments, self::RevenueModel, self::MarketPosition, self::BusinessScale, self::DecisionMaker,
            self::GrowthSignal, self::Workflow,
        ];
    }
}
