<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\HarvestSignup;
use App\Support\IncomeReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IncomeOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(UserRole::Team, UserRole::Family) ?? false;
    }

    protected function getStats(): array
    {
        $report = IncomeReport::make();
        $bulkPrice = config('palm.bulk_price_aed_per_kg');
        $multiple = $report->multiple();

        return [
            Stat::make('Paid adoptions', $report->confirmed)
                ->description($report->pending.' waiting for payment'),
            Stat::make('Received by the family', 'AED '.number_format($report->receivedAed))
                ->description('Paid straight to the farm'),
            Stat::make('Same dates sold in bulk', 'AED '.number_format($report->bulkValueAed))
                ->description(number_format($report->datesKg, 1).' kg × AED '.$bulkPrice.'/kg'),
            Stat::make('Adoption vs bulk', $multiple ? number_format($multiple, 1).'×' : '—')
                ->description('Income per kg against the bulk price')
                ->color($multiple && $multiple > 1 ? 'success' : 'gray'),
            Stat::make('July harvest sign-ups', HarvestSignup::count())
                ->description(HarvestSignup::sum('guests').' people'),
        ];
    }
}
