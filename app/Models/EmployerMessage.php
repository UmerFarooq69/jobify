<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EmployerMessage extends Model {
    protected $table = 'employer_messages';
    protected $fillable = ['organization_id','candidate_profile_id','sender_type','body','read_at'];
    protected $casts = ['read_at' => 'datetime'];
    public function candidate() { return $this->belongsTo(CandidateProfile::class, 'candidate_profile_id'); }
    public function organization() { return $this->belongsTo(Organization::class); }
}
