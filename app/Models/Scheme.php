<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Scheme extends Model
{
    protected $fillable = ['title', 'description', 'amount', 'duration_months', 'start_date', 'end_date', 'created_by', 'is_active'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'start_date' => 'date', 'end_date' => 'date'];
    }

    public function dues()
    {
        return $this->hasMany(SchemeFeeDue::class);
    }

    // Admin-selected members who should see/pay this scheme
    public function members()
    {
        return $this->belongsToMany(MemberProfile::class, 'scheme_members', 'scheme_id', 'member_profile_id');
    }

    // External third-party members associated with this scheme
    public function thirdPartyMembers()
    {
        return $this->belongsToMany(SchemeThirdPartyMember::class, 'scheme_third_party_member', 'scheme_id', 'third_party_member_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Query dues strictly for members currently enrolled in this scheme
     * (optionally scoped to a specific unit).
     */
    public function enrolledDuesQuery(?int $unitIdFilter = null)
    {
        $regIds = $this->members()
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->pluck('member_profiles.id')
            ->all();

        $tpIds = $this->thirdPartyMembers()
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->pluck('scheme_third_party_members.id')
            ->all();

        return $this->dues()->where(function ($q) use ($regIds, $tpIds) {
            if (empty($regIds) && empty($tpIds)) {
                $q->whereRaw('1 = 0');
                return;
            }

            if (!empty($regIds)) {
                $q->whereIn('member_profile_id', $regIds);
            }

            if (!empty($tpIds)) {
                $method = empty($regIds) ? 'whereIn' : 'orWhereIn';
                $q->{$method}('third_party_member_id', $tpIds);
            }
        });
    }

    /**
     * Dates become non-editable once the scheme has any overdue dues.
     */
    public function isDateLocked(): bool
    {
        return $this->dues()
            ->where(function ($q) {
                $q->where('status', 'OVERDUE')
                  ->orWhere(function ($sq) {
                      $sq->where('status', 'DUE')
                         ->whereDate('due_date', '<', Carbon::today());
                  });
            })
            ->exists();
    }

    /**
     * Compute the due date for a given month based on the scheme's start_date day
     * (clamped to the month's length and within [start_date, end_date]).
     */
    public function computeDueDateForMonth(Carbon $monthDate): Carbon
    {
        $startDate = $this->start_date ? Carbon::parse($this->start_date)->startOfDay() : $monthDate->copy()->startOfMonth();
        $day       = min($startDate->day, $monthDate->daysInMonth);
        $dueDate   = $monthDate->copy()->startOfMonth()->day($day);

        if ($dueDate->lt($startDate)) {
            $dueDate = $startDate->copy();
        }

        if ($this->end_date) {
            $endDate = Carbon::parse($this->end_date)->startOfDay();
            if ($dueDate->gt($endDate)) {
                $dueDate = $endDate->copy();
            }
        }

        return $dueDate;
    }

    /**
     * Generate any missing monthly SchemeFeeDue rows for ALL enrolled members
     * (both registered members and third-party members) across the scheme duration,
     * and remove unpaid dues belonging to members no longer enrolled.
     */
    public function syncAllMemberDues(?int $unitIdFilter = null): void
    {
        $regIds = $this->members()
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->pluck('member_profiles.id')
            ->all();

        $tpIds = $this->thirdPartyMembers()
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->pluck('scheme_third_party_members.id')
            ->all();

        // Remove unpaid dues for members who are no longer enrolled in this scheme
        $this->dues()
            ->whereIn('status', ['DUE', 'OVERDUE'])
            ->when($unitIdFilter, function ($q) use ($unitIdFilter) {
                $q->where(function ($sq) use ($unitIdFilter) {
                    $sq->whereHas('memberProfile', fn($q2) => $q2->where('unit_id', $unitIdFilter))
                       ->orWhereHas('thirdPartyMember', fn($q3) => $q3->where('unit_id', $unitIdFilter));
                });
            })
            ->where(function ($q) use ($regIds, $tpIds) {
                $q->where(function ($rq) use ($regIds) {
                    $rq->whereNotNull('member_profile_id');
                    if (!empty($regIds)) {
                        $rq->whereNotIn('member_profile_id', $regIds);
                    }
                })->orWhere(function ($tq) use ($tpIds) {
                    $tq->whereNotNull('third_party_member_id');
                    if (!empty($tpIds)) {
                        $tq->whereNotIn('third_party_member_id', $tpIds);
                    }
                });
            })
            ->delete();

        if (empty($regIds) && empty($tpIds)) {
            return;
        }

        $startDate = $this->start_date ? Carbon::parse($this->start_date) : Carbon::now();
        $duration  = max(1, (int) $this->duration_months);
        $now       = Carbon::now();
        $today     = Carbon::today();

        $existingRegKeys = SchemeFeeDue::where('scheme_id', $this->id)
            ->whereNotNull('member_profile_id')
            ->get(['member_profile_id', 'month_year'])
            ->mapWithKeys(fn($d) => [$d->member_profile_id . '|' . $d->month_year => true])
            ->all();

        $existingTpKeys = SchemeFeeDue::where('scheme_id', $this->id)
            ->whereNotNull('third_party_member_id')
            ->get(['third_party_member_id', 'month_year'])
            ->mapWithKeys(fn($d) => [$d->third_party_member_id . '|' . $d->month_year => true])
            ->all();

        $inserts         = [];
        $validMonthYears = [];

        for ($m = 0; $m < $duration; $m++) {
            $monthDate         = $startDate->copy()->addMonthsNoOverflow($m);
            $monthYear         = $monthDate->format('Y-m');
            $validMonthYears[] = $monthYear;
            $dueDate           = $this->computeDueDateForMonth($monthDate);
            $status    = $dueDate->lt($today) ? 'OVERDUE' : 'DUE';

            // Keep existing unpaid dues for this month_year aligned with the computed due_date
            SchemeFeeDue::where('scheme_id', $this->id)
                ->where('month_year', $monthYear)
                ->whereIn('status', ['DUE', 'OVERDUE'])
                ->whereDate('due_date', '!=', $dueDate->toDateString())
                ->update([
                    'due_date' => $dueDate->toDateString(),
                    'status'   => $status,
                ]);

            foreach ($regIds as $memberProfileId) {
                $key = $memberProfileId . '|' . $monthYear;
                if (!isset($existingRegKeys[$key])) {
                    $existingRegKeys[$key] = true;
                    $inserts[] = [
                        'scheme_id'             => $this->id,
                        'member_profile_id'     => $memberProfileId,
                        'third_party_member_id' => null,
                        'amount'                => $this->amount,
                        'due_date'              => $dueDate->toDateString(),
                        'status'                => $status,
                        'month_year'            => $monthYear,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ];
                }
            }

            foreach ($tpIds as $tpId) {
                $key = $tpId . '|' . $monthYear;
                if (!isset($existingTpKeys[$key])) {
                    $existingTpKeys[$key] = true;
                    $inserts[] = [
                        'scheme_id'             => $this->id,
                        'member_profile_id'     => null,
                        'third_party_member_id' => $tpId,
                        'amount'                => $this->amount,
                        'due_date'              => $dueDate->toDateString(),
                        'status'                => $status,
                        'month_year'            => $monthYear,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ];
                }
            }
        }

        if (!empty($inserts)) {
            foreach (array_chunk($inserts, 200) as $chunk) {
                SchemeFeeDue::insertOrIgnore($chunk);
            }
        }

        // Remove any unpaid dues whose month_year falls outside [start_date, start_date + duration_months)
        if (!empty($validMonthYears)) {
            SchemeFeeDue::where('scheme_id', $this->id)
                ->whereIn('status', ['DUE', 'OVERDUE'])
                ->whereNotIn('month_year', $validMonthYears)
                ->delete();
        }

        // Flip any past-due 'DUE' rows to 'OVERDUE'
        SchemeFeeDue::where('scheme_id', $this->id)
            ->where('status', 'DUE')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'OVERDUE']);
    }

    /**
     * Build a per-member summary from a collection of SchemeFeeDue records.
     */
    public static function buildMemberDuesSummary(Collection $dues): Collection
    {
        return $dues->groupBy(function ($due) {
            return $due->third_party_member_id
                ? 'third-party:' . $due->third_party_member_id
                : 'registered:' . $due->member_profile_id;
        })->map(function (Collection $memberDues) {
            $first = $memberDues->first();
            $isTp  = !empty($first->third_party_member_id);

            $memberId = $isTp ? $first->third_party_member_id : $first->member_profile_id;
            $name     = $isTp
                ? ($first->thirdPartyMember->name ?? '—')
                : ($first->memberProfile->user->name ?? '—');
            $subtitle = $isTp
                ? (($first->thirdPartyMember->phone ?? '') . ($first->thirdPartyMember->organization ? ' • ' . $first->thirdPartyMember->organization : ''))
                : ($first->memberProfile->user->email ?? $first->memberProfile->user->phone ?? '');
            $unitName = $isTp
                ? ($first->thirdPartyMember->unit->name ?? '—')
                : ($first->memberProfile->unit->name ?? '—');

            $paidDues    = $memberDues->where('status', 'PAID');
            $pendingDues = $memberDues->whereIn('status', ['DUE', 'OVERDUE']);

            return (object) [
                'member_id'       => $memberId,
                'member_type'     => $isTp ? 'third-party' : 'registered',
                'is_third_party'  => $isTp,
                'name'            => $name,
                'subtitle'        => $subtitle,
                'membership_id'   => $isTp ? null : ($first->memberProfile->membership_id ?? null),
                'unit_name'       => $unitName,
                'total_dues'      => $memberDues->count(),
                'paid_count'      => $paidDues->count(),
                'pending_count'   => $pendingDues->count(),
                'overdue_count'   => $memberDues->where('status', 'OVERDUE')->count(),
                'total_amount'    => (float) $memberDues->sum('amount'),
                'paid_amount'     => (float) $paidDues->sum('amount'),
                'pending_amount'  => (float) $pendingDues->sum('amount'),
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * Resolve member metadata and ordered dues list for a specific enrolled scheme member.
     */
    public function resolveMemberDuesDetail(string $type, int $memberId, ?int $unitIdFilter = null): ?array
    {
        $this->syncAllMemberDues($unitIdFilter);

        if ($type === 'third-party') {
            $tp = $this->thirdPartyMembers()
                ->with('unit')
                ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
                ->where('scheme_third_party_members.id', $memberId)
                ->first();

            if (!$tp) {
                return null;
            }

            $dues = $this->dues()
                ->where('third_party_member_id', $tp->id)
                ->orderBy('due_date')
                ->orderBy('id')
                ->get();

            $memberInfo = (object) [
                'id'             => $tp->id,
                'type'           => 'third-party',
                'is_third_party' => true,
                'name'           => $tp->name,
                'email'          => $tp->email,
                'phone'          => $tp->phone,
                'membership_id'  => null,
                'organization'   => $tp->organization,
                'address'        => $tp->address,
                'unit_name'      => $tp->unit->name ?? '—',
                'photo'          => $tp->photo ? asset('storage/' . $tp->photo) : null,
            ];

            return ['memberInfo' => $memberInfo, 'dues' => $dues];
        }

        $profile = $this->members()
            ->with(['user', 'unit'])
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->where('member_profiles.id', $memberId)
            ->first();

        if (!$profile) {
            return null;
        }

        $dues = $this->dues()
            ->where('member_profile_id', $profile->id)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        // Backfill display fields for legacy mobile app payments from PaymentTransaction if missing on SchemeFeeDue
        $paidDueIds = $dues->where('status', 'PAID')->pluck('id');
        if ($paidDueIds->isNotEmpty()) {
            $txByRef = PaymentTransaction::where('type', 4)
                ->where('status', 'SUCCESS')
                ->whereIn('reference_id', $paidDueIds->map(fn($id) => 'si' . $id)->all())
                ->get()
                ->keyBy('reference_id');

            foreach ($dues as $due) {
                if ($due->status !== 'PAID') {
                    continue;
                }
                $tx = $txByRef->get('si' . $due->id);
                if (!$due->paid_date) {
                    $due->paid_date = $tx?->paid_date ?? $due->updated_at;
                }
                if (!$due->payment_method && $tx?->method) {
                    $due->payment_method = $tx->method;
                }
                if (!$due->notes) {
                    $due->notes = $tx?->gateway_transaction_id
                        ? 'Txn Ref: ' . $tx->gateway_transaction_id
                        : ($tx ? 'Paid via Mobile App' : null);
                }
            }
        }

        $memberInfo = (object) [
            'id'             => $profile->id,
            'type'           => 'registered',
            'is_third_party' => false,
            'name'           => $profile->user->name ?? '—',
            'email'          => $profile->user->email ?? null,
            'phone'          => $profile->user->phone ?? null,
            'membership_id'  => $profile->membership_id,
            'organization'   => $profile->organization,
            'address'        => $profile->address,
            'unit_name'      => $profile->unit->name ?? '—',
            'photo'          => $profile->photo ? asset('storage/' . $profile->photo) : null,
        ];

        return ['memberInfo' => $memberInfo, 'dues' => $dues];
    }
}