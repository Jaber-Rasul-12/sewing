<?php

namespace Jaber\Backendlocalization\Class;
use Winter\Storm\Database\Builder;

/** 
 * This algorithm changes the relationship from lazy to load relationship
 * 
 * @use 
 * on Class add 
 * 
 * use Jaber\Backendlocalization\Class\LoadRelation;
 *  
 *  @author JaberRasul 
 *  @package Jaber
 */

trait LoadRelation
{
    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted(): void
    {
        $instance = new static;
        $BelongsToRelaion = array_keys(array_filter($instance->belongsTo, function ($item) {
            if(isset($item['load'])){
                return $item['load'] == true;    
            }else{
                return false;
            }
        }));
        if (isset($BelongsToRelaion) && !empty($BelongsToRelaion)) {
            static::addGlobalScope('loadRelation', function (Builder $builder) use ($BelongsToRelaion) {
                $builder->with($BelongsToRelaion);
            });
        }
    }
}
