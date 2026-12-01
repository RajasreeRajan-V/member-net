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
     * Generate any missing monthly SchemeFeeDue rows for ALL enrolled members
     * (both registered members and third-party members) across the scheme duration.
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

        $inserts = [];

        for ($m = 0; $m < $duration; $m++) {
            $monthDate = $startDate->copy()->addMonthsNoOverflow($m);
            $monthYear = $monthDate->format('Y-m');
            $dueDate   = $monthDate->copy()->startOfMonth()->addDays(9);
            $status    = $dueDate->lt($today) ? 'OVERDUE' : 'DUE';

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
     * Resolve member metadata and ordered dues list for a specific scheme member.
     */
    public function resolveMemberDuesDetail(string $type, int $memberId, ?int $unitIdFilter = null): ?array
    {
        $this->syncAllMemberDues($unitIdFilter);

        if ($type === 'third-party') {
            $tp = SchemeThirdPartyMember::with('unit')
                ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
                ->find($memberId);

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

        $profile = MemberProfile::with(['user', 'unit'])
            ->when($unitIdFilter, fn($q) => $q->where('unit_id', $unitIdFilter))
            ->find($memberId);

        if (!$profile) {
            return null;
        }

        $dues = $this->dues()
            ->where('member_profile_id', $profile->id)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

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