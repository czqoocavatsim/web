<?php

namespace App\Services;

use App\Models\Roster\RosterMember;
use App\Notifications\Roster\RemovedFromRoster;
use Illuminate\Support\Facades\Notification;

/**
 * Takes a controller off the roster: deletes the roster row, swaps their roles and Discord roles, and emails them.
 * Used by the manual "remove" button and by the year-end activity check, so both do exactly the same thing.
 */
class RosterRemovalService
{
    /**
     * @return bool true if the Discord roles were removed too, false if that step could not be done automatically
     */
    public function remove(RosterMember $rosterMember): bool
    {
        $user = $rosterMember->user;

        $rosterMember->delete();

        //Roles
        $user->removeRole('Certified Controller');
        $user->assignRole('Guest');
        $user->removeRole('Student');

        //Discord roles
        $discordDone = false;
        if ($user->hasDiscord() && $user->member_of_czqo) {
            $discord = new DiscordClient();
            $discord->removeRole($user->discord_user_id, 482824058141016075); // student
            $discord->removeRole($user->discord_user_id, 482819739996127259); // certified
            $discordDone = true;
        }

        //Notify user
        Notification::send($user, new RemovedFromRoster($user));

        return $discordDone;
    }
}
