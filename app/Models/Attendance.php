<?php
namespace App\Models;
class Attendance extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded = ['id'];
    public function employee() { return $this->belongsTo(Employee::class); }
}
