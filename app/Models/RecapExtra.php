<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecapExtra extends Model
{
    protected $fillable = ['academic_year_id', 'class_id', 'student_id', 'points'];
}