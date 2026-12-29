<?php
namespace App\Models;
class Leave extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded = ['id'];
    public function employee() { return $this->belongsTo(Employee::class); }

    public function scopeOverlapping($query, int $employeeId, string $fromDate, string $toDate)
    {
        return $query
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('from_date', '<=', $toDate)
            ->where('to_date', '>=', $fromDate);
    }
}
