<?php
namespace App\Models;
class Department extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded = ['id'];
    public function employees() { return $this->hasMany(Employee::class); }
}
