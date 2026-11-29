<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\SelectStatement;

/**
 * @brief       FrontendSession module user profile change requests helper.
 * @ingroup     FrontendSession
 *
 * A profile change made on frontend waits for an administrator validation
 * (if blog setting validate_profil is on). The request is stored in user preferences.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class ProfilChange
{
    /**
     * User preference ID of pending profile change.
     *
     * @var     string  PREF_ID
     */
    public const PREF_ID = 'profil_change';

    /**
     * Profile fields that can be changed.
     *
     * @var     array<int, string>  FIELDS
     */
    public const FIELDS = ['user_displayname', 'user_firstname', 'user_name'];

    /**
     * Get pending profile change of a user.
     *
     * @return  null|array<string, string>  The requested fields values and request date, or null if none
     */
    public static function get(string $user_id): ?array
    {
        $value = App::userPreferences()->createFromUser($user_id, My::id())->get(My::id())->get(self::PREF_ID);
        if (!is_array($value)) {
            return null;
        }

        $res = [];
        foreach ([...self::FIELDS, 'date'] as $field) {
            $res[$field] = isset($value[$field]) && is_string($value[$field]) ? $value[$field] : '';
        }

        return $res;
    }

    /**
     * Set pending profile change of a user.
     *
     * @param   array<string, string>   $fields     The requested fields values
     */
    public static function set(string $user_id, array $fields): void
    {
        $value = [];
        foreach (self::FIELDS as $field) {
            $value[$field] = $fields[$field] ?? '';
        }
        $value['date'] = date('Y-m-d H:i:s');

        App::userPreferences()->createFromUser($user_id, My::id())->get(My::id())->put(
            self::PREF_ID,
            $value,
            App::userWorkspace()::WS_ARRAY,
            'Pending profile change'
        );
    }

    /**
     * Delete pending profile change of a user.
     */
    public static function drop(string $user_id): void
    {
        App::userPreferences()->createFromUser($user_id, My::id())->get(My::id())->drop(self::PREF_ID);
    }

    /**
     * Update user profile.
     *
     * User must be the current user, or the current user must be super admin.
     *
     * @param   array<string, string>   $fields     The fields values
     */
    public static function update(string $user_id, array $fields): void
    {
        $cur = App::auth()->openUserCursor();
        foreach (self::FIELDS as $field) {
            $cur->setStrField($field, $fields[$field] ?? '');
        }

        App::users()->updUser($user_id, $cur);
    }

    /**
     * Apply pending profile change of a user and delete request.
     *
     * Current user must be super admin.
     */
    public static function accept(string $user_id): bool
    {
        $fields = self::get($user_id);
        if (is_null($fields)) {
            return false;
        }

        self::update($user_id, $fields);
        self::drop($user_id);

        return true;
    }

    /**
     * Get users ID with a pending profile change.
     *
     * @return  array<int, string>
     */
    public static function users(): array
    {
        $sql = new SelectStatement();
        $rs  = $sql
            ->column('user_id')
            ->from(App::db()->con()->prefix() . App::userWorkspace()::WS_TABLE_NAME)
            ->where('pref_ws = ' . $sql->quote(My::id()))
            ->and('pref_id = ' . $sql->quote(self::PREF_ID))
            ->and('user_id IS NOT NULL')
            ->order('user_id ASC')
            ->select();

        $users = [];
        if ($rs instanceof MetaRecord) {
            while ($rs->fetch()) {
                $user_id = $rs->strField('user_id');
                if ($user_id !== '' && App::users()->userExists($user_id)) {
                    $users[] = $user_id;
                }
            }
        }

        return $users;
    }
}
