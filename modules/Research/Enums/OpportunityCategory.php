<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasLabel;

enum OpportunityCategory: string implements HasLabel
{
    case Website = 'website';
    case Ecommerce = 'ecommerce';
    case AndroidApp = 'android_app';
    case IosApp = 'ios_app';
    case CustomerPortal = 'customer_portal';
    case DealerPortal = 'dealer_portal';
    case SupplierPortal = 'supplier_portal';
    case Crm = 'crm';
    case Erp = 'erp';
    case BusinessAutomation = 'business_automation';
    case WorkflowManagement = 'workflow_management';
    case Marketplace = 'marketplace';
    case Saas = 'saas';
    case AiSystem = 'ai_system';
    case IndustrySystem = 'industry_system';
    case BespokePlatform = 'bespoke_platform';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ecommerce => 'E-commerce',
            self::IosApp => 'iOS app',
            self::Crm => 'CRM',
            self::Erp => 'ERP',
            self::Saas => 'SaaS',
            self::AiSystem => 'AI system',
            default => ucfirst(str_replace('_', ' ', $this->value)),
        };
    }

    /** When the AI may suggest it. */
    public function rule(): string
    {
        return match ($this) {
            self::Website => 'no website, or one that is weak, insecure or hard to use on a phone',
            self::Ecommerce => 'sells products that can be ordered online, but has no online ordering',
            self::AndroidApp => 'customers or field staff act often and mostly on a phone',
            self::IosApp => 'as for Android, and customers are likely to use iPhones',
            self::CustomerPortal => 'repeat customers need status, documents, bookings or payments',
            self::DealerPortal => 'sells through dealers or distributors',
            self::SupplierPortal => 'buys often from many suppliers',
            self::Crm => 'many enquiries, quotations or follow-ups',
            self::Erp => 'stock, purchase, production, accounts or several branches to join together',
            self::BusinessAutomation => 'repeated manual work, messages, invoices or reports',
            self::WorkflowManagement => 'work passes between people or needs approval',
            self::Marketplace => 'can bring many buyers and sellers of its trade together',
            self::Saas => 'has know-how or a process that similar businesses would pay to use',
            self::AiSystem => 'much text, many documents, images or questions handled by hand',
            self::IndustrySystem => 'its trade has special steps that common software does not cover',
            self::BespokePlatform => 'several of the needs above belong in one system',
        };
    }
}
