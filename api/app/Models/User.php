<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
* @method static \Illuminate\Database\Eloquent\Builder<static> customer()
*/
#[Fillable(['name', 'phone', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'customer_id');
    }

    /**
     * Local query scope: limits the query to users with the customer role.
     *
     * Calling User::customer() or ->customer() on an existing query makes Eloquent
     * forward the call to this method and pass in the current query builder
     * as $query, so the method only adds its conditions to the query and
     * returns nothing. The builder stays chainable, which is why scopes can
     * be combined with other where clauses, relationships and soft delete
     * handling.
     *
     * Usage:
     *   User::customer()->inRandomOrder()->value('id');
     *   User::where('email', 'like', '%@example.com')->customer()->get();
     * 
     * @method static Builder<static> customer()
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function customer(Builder $query)
    {
        $query->where('role', UserRole::CUSTOMER);
    }
}
