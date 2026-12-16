<?php

namespace Database\Seeders;

use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class FirstExampleProviderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $author = User::query()->orderBy( 'id' )->value( 'id' );

        if ( $author === null ) {
            throw new RuntimeException( 'FirstExampleProviderSeeder requires at least one user.' );
        }

        foreach ( [
            [ 'John', 'Provider', 'john@nexopos.com' ],
            [ 'Mario', 'Provider', 'mario@nexopos.com' ],
            [ 'Nate', 'Provider', 'nate@nexopos.com' ],
        ] as [ $firstName, $lastName, $email ] ) {
            $provider = Provider::query()->firstOrNew( [ 'email' => $email ] );
            $provider->first_name = $firstName;
            $provider->last_name = $lastName;
            $provider->email = $email;
            $provider->author_id = $provider->author_id ?: $author;
            $provider->save();
        }
    }
}
