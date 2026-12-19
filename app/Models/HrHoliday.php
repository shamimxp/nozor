<?php

namespace App\Models;

use App\Traits\TracksSoftDeletion;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrHoliday extends Model
{
    use HasFactory, TracksSoftDeletion;

    protected $table = 'hr_holidays';

    protected $fillable = [
        'branch_id',
        'title',
        'start_date',
        'end_date',
        'total_days',
        'description',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Return [dayOfMonth => holidayTitle] for a given year/month and optional branch.
     *
     * @return array<int, string>
     */
    public static function getHolidayDateMap(int $year, int $month, ?int $branchId = null): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = (clone $startOfMonth)->endOfMonth();

        $query = self::query()
            ->whereDate('start_date', '<=', $endOfMonth->toDateString())
            ->whereDate('end_date', '>=', $startOfMonth->toDateString());

        if ($branchId && $branchId > 0) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $map = [];
        foreach ($query->orderBy('start_date')->get() as $holiday) {
            $from = $holiday->start_date->gt($startOfMonth) ? $holiday->start_date : $startOfMonth;
            $to = $holiday->end_date->lt($endOfMonth) ? $holiday->end_date : $endOfMonth;
            foreach (CarbonPeriod::create($from, $to) as $dt) {
                $map[(int) $dt->day] = $holiday->title;
            }
        }

        return $map;
    }

    /**
     * Check if a specific date is a holiday for a branch.
     */
    public static function findForDate(string $date, ?int $branchId = null): ?self
    {
        $query = self::whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);

        if ($branchId && $branchId > 0) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        return $query->first();
    }
}
