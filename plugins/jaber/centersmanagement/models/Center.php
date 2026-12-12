<?php

namespace Jaber\CentersManagement\Models;

use BackendAuth;
use Backend\Models\User;
use Model;
use System\Models\File;
use Winter\Location\Models\State;

use Winter\Storm\Database\Builder;
use Lang;
use DB;

/**
 * Model
 */
class Center extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\Revisionable;

    use \Winter\Storm\Database\Traits\SoftDelete;

    use \Winter\Storm\Database\Traits\NestedTree;

    use \Jaber\Backendlocalization\Class\TranslateBackend;
    public $implement = ['Winter.Location.Behaviors.LocationModel', 'Winter.Translate.Behaviors.TranslatableModel', 'Jaber.SupportTranslateLocationWinter.Behaviors.SupportTranslateLocation'];

    public $translatable = ['name', 'address'];

    /**
     * @var int Maximum number of revision records to keep.
     */
    public $revisionableLimit = 5;

    protected $revisionable = ['name'];




    public $fillable = ['status', 'name', 'code', 'email', 'parent_id', 'user_id', 'deleted_at'];
    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_centersmanagement_centers';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required|string|max:255|unique:jaber_centersmanagement_centers,name',
        'email' => 'required|email|max:255|unique:jaber_centersmanagement_centers,email',
        'status' => 'boolean',
        'phone' => 'nullable|string|max:20',
        'address' => 'nullable|string|max:500',
        'poster' => 'nullable',
        'country_id' => 'required|exists:winter_location_countries,id',
        'state_id' => 'required|exists:winter_location_states,id',
        'user_id' => 'nullable|exists:backend_users,id',
        'parent_id' => 'nullable|exists:jaber_centersmanagement_centers,id',
        'nest_left' => 'nullable|integer',
        'nest_right' => 'nullable|integer',
        'nest_depth' => 'nullable|integer',
        'notes' => 'nullable',
    ];


    public $belongsTo = [
        'parent' => self::class,
        'user' => [User::class, 'key' => 'user_id'],
    ];

    public $hasMany = [
        'children' => [self::class, 'softDelete' => true],
        'users' => [User::class, 'softDelete' => true],
    ];

    public $morphMany = [
        'notes' => [\Winter\Notes\Models\Note::class, 'name' => 'target'],
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];

    /**
     * @var array Attach One relationship for file attachment
     */
    public $attachOne = [
        'poster' => File::class,
    ];



    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];



    /**
     * Scope a query to filter by state.
     *
     * This scope allows you to filter the query based on the state(s) provided.
     * It uses the `whereHas` method to check if the related `state` model has
     * a `state_id` that matches any of the provided state IDs.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array|int $state The state ID or array of state IDs to filter by.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeIsState($query, $state)
    {
        return $query->whereHas('state', function ($query) use ($state) {
            $query->whereIn('state_id', $state);
        });
    }

    public function scopeIsEnabled($query)
    {
        $user = BackendAuth::getUser();
        $query = $query->where('status', true)->whereNull('deleted_at');
        self::getQueryPermision($query, 'scope');
    }


    public static function getQueryPermision(&$query, $queryoptions = 'options')
    {
        $user = BackendAuth::getUser();
        if (!$user->hasAccess('all_center')) {
            $rootCenter = self::find($user->center_id);
            if ($rootCenter) {
                $descendants = $rootCenter->getAllChildren()->pluck('id')->toArray();
                $centers = array_merge([$rootCenter->id], $descendants);
                if ($queryoptions == 'options') {
                    return $query->whereIn('id', $centers)->lists('NameTranslate', 'id');
                } else {
                    return $query->whereIn('id', $centers);
                }
            }
            return [];
        } else {
            if ($queryoptions == 'options') {
                return $query->listsNested('NameTranslate', 'id');
            } else {
                return $query;
            }
        }
    }


    public function getNameTranslateAttribute()
    {
        $language = Lang::getLocale();
        $data = DB::table('winter_translate_attributes')->select('attribute_data')
            ->where('locale', $language)
            ->where('model_id', $this->id)->where('model_type', get_class())->get()->first();
            return (isset($data)) ? json_decode($data->attribute_data)->name : $this->attributes['name'];         
    }


    public function getParentIdOptions()
    {
        $query = self::get();
        $query = self::getQueryPermision($query, 'options');
        return $query;
    }

    public function getChildrenNested($id)
    {
        $rootCenter = self::find($id);
        $centers = null;
        if ($rootCenter) {
            $descendants = $rootCenter->getAllChildren()->pluck('id')->toArray();
            $centers = array_merge([$rootCenter->id], $descendants);
        }
        return $centers;
    }
    /**
     * Get state options filtered by the selected country.
     *
     * This method retrieves a list of states (id and name) for a given country.
     * If a country is provided in the `$scopes` parameter, it will return all
     * states associated with the country. If no country is selected, it returns an empty array.
     *
     * @param array|null $scopes Array of scopes which contains the selected country.
     * @return array Array of state names indexed by state IDs.
     */
    public function getStatesOptions($scopes = null)
    {
        if (!empty($scopes['country']->value)) {
            return State::whereIn('country_id', array_keys($scopes['country']->value))->lists('name', 'id');
        } else {
            return [];
        }
    }





    /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {

        // Check if there are associated records in any of the hasMany relationships
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                // If associated records exist, prevent deletion and throw a validation exception
                throw new \ValidationException(['name' => trans('jaber.centersmanagement::lang.models.center.message_delete')]);
            }
        }
    }


    /**
     * Hook into the model's creation event to automatically generate a unique code
     * before the record is created.
     *
     * @return void
     */
    public function beforeCreate()
    {
        // Generate the unique code and assign it to the 'code' attribute.
        $this->code = $this->generateUniqueCode($this);
    }

    public function beforeSave()
    {
        $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
    }

    /**
     * Hook into the model's update event to regenerate a unique code
     * before the record is updated.
     *
     * @return void
     */
    public function beforeUpdate()
    {
        $this->code = $this->country->code . '-' . $this->state->code . '-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
        if ($this->id == $this->parent_id) {
            throw new \ValidationException(['parent_id' => trans('jaber.centersmanagement::lang.models.center.parent_id_error')]);
        }
    }

    /**
     * Generates a unique code for a center using its country, state, and an incremented ID.
     *
     * This method constructs the code in the format: {country_code}-{state_code}-{incremented_id}.
     * It retrieves the last record in the table to determine the next available ID, and pads the ID
     * with leading zeros to ensure it is always 3 digits long (e.g., "001", "002").
     *
     * @param self $record The current record being created or updated.
     * @return string The generated unique code.
     */
    protected function generateUniqueCode($record)
    {
        // Check if the record already exists by checking its ID.
        // If it exists, use the record itself; otherwise, fetch the last record from the database.
        $lastRecord = $record->id ? $record : self::orderBy('id', 'desc')->first();

        // Get the last record's ID. If no records exist, start from 0.
        $lastId = $lastRecord ? $lastRecord->id : 0;

        // Generate the code in the format: {country_code}-{state_code}-{incremented_id}.
        // The ID is padded with zeros to be at least 3 digits long.
        return $record->country->code . '-' . $record->state->code . '-' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
    }
}
