<?php

namespace App\Models;

use App\Classes\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int    $id
 * @property string $uuid
 * @property string $description
 * @property int    $author_id
 * @property Carbon $updated_at
 */
class TaxGroup extends NsModel
{
    use HasFactory;

    protected $table = 'nexopos_' . 'taxes_groups';

    public function setDependencies()
    {
        return [
            Product::class => Model::dependant(
                local_name: 'name',
                local_index: 'id',
                foreign_name: 'name',
                foreign_index: 'tax_group_id',
            ),
        ];
    }

    /**
     * define the relationship
     *
     * @return Model\RelationShip
     */
    public function taxes()
    {
        return $this->hasMany( Tax::class );
    }

    public function user()
    {
        return $this->belongsTo( User::class, 'author_id' );
    }
}
