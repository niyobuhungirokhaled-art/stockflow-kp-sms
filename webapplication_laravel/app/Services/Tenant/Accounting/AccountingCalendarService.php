<?php

namespace App\Services\Tenant\Accounting;

use App\Models\AccountingCalendarEvent;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingPeriod;
use App\Models\Business;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountingCalendarService
{
    public function create(User $actor, array $input): AccountingFiscalYear
    {
        abort_unless(app(AccountingAccess::class)->canManageCalendar($actor), 403);

        return DB::transaction(function () use ($actor, $input) {
            $this->lockBusiness($actor);
            $data = Validator::make($input, [
                'name' => ['required', 'string', 'max:100', Rule::unique('accounting_fiscal_years')->where('business_id', $actor->business_id)],
                'starts_on' => ['required', 'date_format:Y-m-d'],
                'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            ])->validate();
            $start = CarbonImmutable::parse($data['starts_on']);
            $end = CarbonImmutable::parse($data['ends_on']);
            if ($start->diffInDays($end) > 365) {
                $this->invalid('ends_on', 'year_too_long');
            }
            if (AccountingFiscalYear::where('business_id', $actor->business_id)
                ->whereDate('starts_on', '<=', $end->toDateString())->whereDate('ends_on', '>=', $start->toDateString())->exists()) {
                $this->invalid('starts_on', 'year_overlap');
            }
            $year = new AccountingFiscalYear;
            $year->forceFill($data + ['business_id' => $actor->business_id, 'created_by' => $actor->id, 'status' => 'open'])->save();
            $number = 1;
            for ($cursor = $start; $cursor->lte($end); $cursor = $periodEnd->addDay()) {
                $periodEnd = $cursor->endOfMonth()->startOfDay()->min($end);
                $period = new AccountingPeriod;
                $period->forceFill([
                    'business_id' => $actor->business_id, 'fiscal_year_id' => $year->id,
                    'period_number' => $number++, 'starts_on' => $cursor->toDateString(),
                    'ends_on' => $periodEnd->toDateString(), 'status' => 'open',
                ])->save();
            }
            $this->event($actor, $year, null, 'created', null, 'open', null);

            return $year;
        });
    }

    public function transition(User $actor, int $yearId, ?int $periodId, string $target, array $input): void
    {
        abort_unless(in_array($target, ['open', 'closed'], true), 422);
        $access = app(AccountingAccess::class);
        abort_unless($target === 'closed' ? $access->canCloseCalendar($actor) : $access->canReopenCalendar($actor), 403);
        $reason = Validator::make($input, ['reason' => ['required', 'string', 'max:1000']])->validate()['reason'];
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => __('validation.required', ['attribute' => __('accounting.reason')])]);
        }
        DB::transaction(function () use ($actor, $yearId, $periodId, $target, $reason) {
            $this->lockBusiness($actor);
            $year = AccountingFiscalYear::where('business_id', $actor->business_id)->findOrFail($yearId);
            $period = $periodId ? $year->periods()->where('business_id', $actor->business_id)->findOrFail($periodId) : null;
            $record = $period ?? $year;
            if ($record->status === $target) {
                return;
            }
            if ($period && $year->status !== 'open') {
                $this->invalid('status', 'year_must_be_open');
            }
            if (! $period && $target === 'closed' && (! $year->periods()->exists() || $year->periods()->where('status', '!=', 'closed')->exists())) {
                $this->invalid('status', 'close_periods_first');
            }
            $from = $record->status;
            $record->forceFill([
                'status' => $target, 'closed_at' => $target === 'closed' ? now() : null,
                'closed_by' => $target === 'closed' ? $actor->id : null,
            ])->save();
            $this->event($actor, $year, $period, $target === 'closed' ? 'closed' : 'reopened', $from, $target, trim($reason));
        });
    }

    private function lockBusiness(User $actor): void
    {
        Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
    }

    private function event(User $actor, AccountingFiscalYear $year, ?AccountingPeriod $period, string $action, ?string $from, string $to, ?string $reason): void
    {
        $event = new AccountingCalendarEvent;
        $event->forceFill([
            'business_id' => $actor->business_id, 'fiscal_year_id' => $year->id,
            'period_id' => $period?->id, 'actor_id' => $actor->id, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'reason' => $reason,
        ])->save();
    }

    private function invalid(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('accounting.'.$key)]);
    }
}
