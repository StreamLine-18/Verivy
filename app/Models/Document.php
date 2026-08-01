<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'project_id',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
