<?php

namespace Modules\Solution\Enums;

enum ImpactMeasure: string
{
    case Revenue = 'revenue';
    case LeadConversion = 'lead_conversion';
    case AdministrativeWork = 'administrative_work';
    case HoursSaved = 'hours_saved';
    case ManualErrors = 'manual_errors';
    case OrderSpeed = 'order_speed';
    case CustomerExperience = 'customer_experience';
    case Retention = 'retention';
    case ManagementVisibility = 'management_visibility';
    case Scalability = 'scalability';
}
