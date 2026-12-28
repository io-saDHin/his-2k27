<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PacsImage extends Model
{
    protected $guarded = [];

    public function study()
    {
        return $this->belongsTo(PacsStudy::class, 'pacs_study_id');
    }

    public function url(): string
    {
        return '/storage/'.ltrim($this->file_path, '/');
    }

    public function isViewable(): bool
    {
        return str_starts_with((string) $this->mime, 'image/') && $this->mime !== 'image/dicom';
    }
}
