<?php

namespace App\Services\Pricing;

use App\Content\Club;
use App\Content\PriceList;
use App\Content\PricePlan;
use App\Enums\PriceUnit;
use App\Http\Presenters\PublicPresenter;
use Illuminate\Support\Collection;

/**
 * The One Pass offer of one club, built from its published price list:
 * the instalment plans (6 and 12 months, with commitment_months), the one
 * month with no commitment they are compared with, the 12 months paid at
 * once and the day pass. Totals and savings are computed here from the
 * prices in resources/content/pricing.php, so a price changes in one place.
 */
class OnePassOffer
{
    public const CATEGORY = 'one-pass';

    /** The student One Pass: its own category, so the regular plans alone set the savings above. */
    public const STUDENT_CATEGORY = 'studenti';

    /** Training type slugs One Pass can be taken for (one of them). Yoga is never part of it. */
    public const PROGRAMMES = ['teretana', 'tae-bo', 'hiit'];

    public function __construct(
        private readonly PublicPresenter $presenter,
        private readonly PriceList $prices,
    ) {}

    /**
     * Null when the club has no published One Pass plan.
     *
     * @return array<string, mixed>|null
     */
    public function for(?Club $club, string $locale): ?array
    {
        if ($club === null) {
            return null;
        }

        $plans = collect($this->prices->forClub($club));

        $instalments = $plans
            ->filter(fn (PricePlan $plan) => $plan->categorySlug() === self::CATEGORY && $plan->commitmentMonths !== null)
            ->sortByDesc('commitmentMonths')
            ->values();

        if ($instalments->isEmpty()) {
            return null;
        }

        // Paid once, with no commitment: the month, the 12 months at once and the day pass.
        $single = $plans->filter(fn (PricePlan $plan) => $plan->categorySlug() !== 'grupni' && $plan->commitmentMonths === null);
        $monthly = $single->first(fn (PricePlan $plan) => $plan->unit === PriceUnit::Month);
        $annual = $single->first(fn (PricePlan $plan) => $plan->unit === PriceUnit::Year);
        $day = $single->first(fn (PricePlan $plan) => $plan->unit === PriceUnit::Day);
        $group = $plans->filter(fn (PricePlan $plan) => $plan->categorySlug() === 'grupni')->values();

        $best = $instalments->first();
        $student = $plans->first(fn (PricePlan $plan) => $plan->categorySlug() === self::STUDENT_CATEGORY && $plan->commitmentMonths !== null);

        return [
            'location' => $club->name($locale),
            'plans' => $instalments->map(fn (PricePlan $plan) => $this->instalmentPlan($plan, $monthly, $locale))->all(),
            'best' => $this->instalmentPlan($best, $monthly, $locale),
            'student' => $student ? $this->studentPlan($student, $best, $monthly, $locale) : null,
            'monthly' => $monthly ? $this->presenter->pricePlan($monthly, $locale) : null,
            'annual' => $annual ? $this->annualPlan($annual, $monthly, $locale) : null,
            'day' => $day ? $this->presenter->pricePlan($day, $locale) : null,
            'group' => $group->map(fn (PricePlan $plan) => $this->presenter->pricePlan($plan, $locale, $this->presenter->onePassRates($instalments, $locale)))->all(),
            'yearly' => $this->yearlyComparison($instalments, $monthly, $annual, $locale),
            'demo' => $plans->contains(fn (PricePlan $plan) => $plan->demo),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function instalmentPlan(PricePlan $plan, ?PricePlan $monthly, string $locale): array
    {
        $months = (int) $plan->commitmentMonths;
        $total = $plan->price * $months;
        $saving = $monthly ? max(0, $monthly->price * $months - $total) : 0;

        return $this->presenter->pricePlan($plan, $locale) + [
            'months' => $months,
            'total' => $total,
            'totalFormatted' => $this->presenter->money($total, $locale),
            'monthlySaving' => $monthly ? max(0, $monthly->price - $plan->price) : 0,
            'monthlySavingFormatted' => $monthly ? $this->presenter->money(max(0, $monthly->price - $plan->price), $locale) : null,
            // Whole percent off the regular monthly price (3.000 instead of 5.000 is 40).
            'savingPercent' => $monthly && $monthly->price > 0 ? (int) round(max(0, $monthly->price - $plan->price) / $monthly->price * 100) : 0,
            'saving' => $saving,
            'savingFormatted' => $saving > 0 ? $this->presenter->money($saving, $locale) : null,
        ];
    }

    /**
     * The student plan, with how much less a month it is than the regular One Pass on the longest term.
     *
     * @return array<string, mixed>
     */
    private function studentPlan(PricePlan $plan, PricePlan $regular, ?PricePlan $monthly, string $locale): array
    {
        $belowRegular = max(0, $regular->price - $plan->price);

        return $this->instalmentPlan($plan, $monthly, $locale) + [
            'regularMonths' => (int) $regular->commitmentMonths,
            'belowRegular' => $belowRegular,
            'belowRegularFormatted' => $belowRegular > 0 ? $this->presenter->money($belowRegular, $locale) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function annualPlan(PricePlan $plan, ?PricePlan $monthly, string $locale): array
    {
        $perMonth = (int) round($plan->price / 12);
        $saving = $monthly ? max(0, $monthly->price * 12 - $plan->price) : 0;

        return $this->presenter->pricePlan($plan, $locale) + [
            'perMonthFormatted' => $this->presenter->money($perMonth, $locale),
            'saving' => $saving,
            'savingFormatted' => $saving > 0 ? $this->presenter->money($saving, $locale) : null,
        ];
    }

    /**
     * What a year of training costs on each option, cheapest last, with how much
     * less each one costs than the most expensive.
     *
     * @param  Collection<int, PricePlan>  $instalments
     * @return list<array{key: string, label: string, amount: int, formatted: string, savingFormatted: string|null}>
     */
    private function yearlyComparison(Collection $instalments, ?PricePlan $monthly, ?PricePlan $annual, string $locale): array
    {
        $rows = [];

        if ($monthly) {
            $rows[] = ['key' => 'monthly', 'label' => $monthly->name($locale), 'amount' => $monthly->price * 12];
        }

        $yearly = $instalments->first(fn (PricePlan $plan) => $plan->commitmentMonths === 12);
        if ($yearly) {
            $rows[] = ['key' => 'one-pass', 'label' => $yearly->name($locale), 'amount' => $yearly->price * 12];
        }

        if ($annual) {
            $rows[] = ['key' => 'annual', 'label' => $annual->name($locale), 'amount' => $annual->price];
        }

        usort($rows, fn (array $a, array $b) => $b['amount'] <=> $a['amount']);
        $max = $rows[0]['amount'] ?? 0;

        return array_map(fn (array $row) => $row + [
            'formatted' => $this->presenter->money($row['amount'], $locale),
            'savingFormatted' => $max > $row['amount'] ? $this->presenter->money($max - $row['amount'], $locale) : null,
        ], $rows);
    }
}
