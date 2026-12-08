<?php

namespace App\Models;

use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use App\Observers\MemberObserver;
use Illuminate\Support\Facades\Log;

class Member extends Model
{
    use SoftDeletes;
    use MemberObserver;

    public $with_details = true;
    public $apiCall = false;

    protected $appends = [
        'with_details'
    ];

    protected $fillable = [
        'name',
        'email_adfc',
        'email_private',
        'adfc_id',
        'phone_primary',
        'phone_secondary',
        'address',
        'admin_comments',
        'latest_contact',
        'latest_first_aid_training',
        'interests',
        'gender',
        'active',
        'status',
        'next_first_aid_training',
        'birthday',
        'first_name',
        'last_name',
        'responded_to_questionaire',
        'responded_to_questionaire_at',
        'dsgvo_signature',
        'police_certificate',
        'polcert_date',
        'sbsent'
    ];

    protected $restricted = [
        'email_adfc',
        'email_private',
        'adfc_id',
        'phone_primary',
        'phone_secondary',
        'address',
        'admin_comments',
        'latest_contact',
        'latest_first_aid_training',
        'interests',
        'created_at',
        'deleted_at',
        'gender',
        'status',
        'next_first_aid_training',
        'birthday',
        'updated_at',
        'user',
        'responded_to_questionaire',
        'responded_to_questionaire_at',
        'dsgvo_signature',
        'police_certificate',
        'polcert_date',
        'sbsent'
    ];

    protected $dates = [
        'deleted_at'
    ];

    public static $rules =
        [
            'email_adfc' => 'email',
            'email_private' => 'email',
            'dsgvo_signature' => 'nullable|in:0,1,2',
            'police_certificate' => 'nullable|in:0,1,2',
            'polcert_date' => 'nullable|date',
        ];


    public function getWithDetailsAttribute()
    {
        return Gate::allows('see-member-details', $this->id);
    }

    public static function create(array $attributes = [])
    {
        $model = static::query()->create($attributes);
        return $model;
    }

    // special code to not check permissions coming from Serienbrief form
    protected function isFromSerienbrief()
    {
        $pi = request()->getPathInfo();
        if (str_starts_with($pi, "/sb/")) {
            return true;
        }
        if (!str_starts_with($pi, "/update")) {
            return false;
        }
        $req = request()->all();
        if (isset($req["components"])) {
            $components = $req["components"];
            $snapshot = $components[0]["snapshot"];
            $snapshot = json_decode($snapshot);
            $name = $snapshot->memo->name;
        } else {
            $name = "";
        }
        return $name == 'pages::serienbrief';
    }



    public function toJson($options = 0)
    {
        if (Gate::denies('see-member-details', $this->id)) {
            $this->hidden = array_merge($this->hidden, $this->restricted);
            $this->with_details = false;
        } else {
            $this->with_details = true;
        }
        $j = parent::toJson($options);
        if ($this->apiCall) {
            $j = str_replace(
                ["teams", "team_member"],
                ["project_teams", "project_team_member"],
                $j
            );
        }
        return $j;

    }

    public function toArray()
    {
        if (!$this->isFromSerienbrief() && Gate::denies('see-member-details', $this->id)) {
            $this->hidden = array_merge($this->hidden, $this->restricted);
            $this->with_details = false;
        } else {
            $this->with_details = true;
        }
        return parent::toArray();
    }

    public function getAttribute($key)
    {
        if (in_array($key, $this->restricted) && Gate::denies('see-member-details', $this->id)) {
            return null;
        } else {
            return parent::getAttribute($key);
        }
    }

    // Relationships

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function teams()
    {
        return $this->belongsToMany(
            'App\Models\Team',
            'project_team_member',
            "member_id",
            "project_team_id"
        )
            ->whereNull('project_team_member.deleted_at')
            ->withPivot(['id', 'member_role_id', 'admin_comments'])
            ->using('App\Models\TeamMember')
            ->as('team_member');
    }
}
