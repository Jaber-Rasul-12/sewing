<?php

namespace Jaber\CentersManagement\Updates\Seeders;

use Seeder;
use Jaber\CentersManagement\Models\Center;
use Backend\Models\User;
use Winter\Location\Models\Country;
use Winter\Location\Models\State;


class SeedCenterTable extends Seeder
{

    public function run()
    {

        print("\t\t\tCenters\n");

        // add relation center and add rule valiton to model user
        User::extend(function ($model) {
            $model->addFillable('center_id');

            // add relaiton center_id
            $model->addBelongsToRelation('center', [Center::class]);
            //add validation for center_id
            $model->rules = array_merge($model->rules, [
                'center_id' => 'required|exists:jaber_centersmanagement_centers,id',
            ]);
        });


        $country  = Country::where('name', 'سوريا')->with(['states'])->first();
        $country_id = $country->id;
        $states_id = $country->states()->first()->id;

        $center = Center::create([
            'name' => 'شركة Jir',
            'email' => 'Jir@gmail.com',
            'country_id' => $country_id,
            'state_id' => $states_id,
            'status' => true,
            'user_id' => null,

        ]);

        // $center->children()->createMany([
        //     [
        //         'name' => 'center3',
        //         'email' => 'center3@gmail.com',
        //         'country_id' => $country_id,
        //         'state_id' => $states_id,
        //         'status' => true,
        //         'user_id' => null,
        //     ],
        //     [
        //         'name' => 'center4',
        //         'email' => 'center4@gmail.com',
        //         'country_id' => $country_id,
        //         'state_id' => $states_id,
        //         'status' => true,
        //         'user_id' => null,
        //     ],
        //     [
        //         'name' => 'center5',
        //         'email' => 'center5@gmail.com',
        //         'country_id' => $country_id,
        //         'state_id' => $states_id,
        //         'status' => true,
        //         'user_id' => null,
        //     ]
        // ]);
    }
}
