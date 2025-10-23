<?php

namespace MichaelOrenda\Etherpad;

use Illuminate\Database\Eloquent\Model;

/**
 * Class PadPermissionEloquent
 *
 * Eloquent model for managing per-user pad permissions.
 */
class PadPermissionEloquent extends Model
{
    protected $table = 'pad_permissions';
    public $incrementing = false; // since primary key is composite
    protected $keyType = 'string'; // pad_id is string
    public $timestamps = true; // uses created_at

    protected $fillable = [
        'pad_id',
        'user_id',
        'can_edit',
        'can_view',
    ];

    /**
     * Grant permissions to a user for a specific pad.
     */
    public static function grant(string $padId, int $userId, bool $canEdit = false, bool $canView = true): self
    {
        return static::updateOrCreate(
            ['pad_id' => $padId, 'user_id' => $userId],
            ['can_edit' => $canEdit, 'can_view' => $canView]
        );
    }

    /**
     * Revoke permissions for a user on a pad.
     */
    public static function revoke(string $padId, int $userId): bool
    {
        return static::where('pad_id', $padId)->where('user_id', $userId)->delete() > 0;
    }

    /**
     * Check if a user can edit.
     */
    public static function canEdit(string $padId, int $userId): bool
    {
        return (bool) static::where('pad_id', $padId)->where('user_id', $userId)->value('can_edit');
    }

    /**
     * Check if a user can view.
     */
    public static function canView(string $padId, int $userId): bool
    {
        return (bool) static::where('pad_id', $padId)->where('user_id', $userId)->value('can_view');
    }

    /**
     * List all users for a pad.
     */
    public static function listUsersForPad(string $padId)
    {
        return static::where('pad_id', $padId)->get();
    }

    /**
     * List all pads for a user.
     */
    public static function listPadsForUser(int $userId)
    {
        return static::where('user_id', $userId)->get();
    }
}
