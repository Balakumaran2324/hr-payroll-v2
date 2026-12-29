<?php
namespace App\Models;
class Employee extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded = ['id'];
    public function department() { return $this->belongsTo(Department::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function documents() { return $this->hasMany(EmployeeDocument::class); }
}
