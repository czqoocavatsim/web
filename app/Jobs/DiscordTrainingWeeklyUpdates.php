<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use GuzzleHttp\Client;
use App\Services\DiscordClient;
use App\Models\Training\Instructing\Records\TrainingSession;
use App\Models\Users\User;
use App\Models\Roster\RosterMember;
use App\Models\Training\Instructing\Students\Student;
use App\Notifications\Training\Instructing\RemovedAsStudent;
use App\Models\Training\Instructing\Students\StudentStatusLabel;
use App\Models\Training\Instructing\Links\StudentStatusLabelLink;
use App\Models\Training\Instructing\Students\StudentAvailabilitySlot;
use App\Services\AvailabilityQueue;
use Carbon\Carbon;

class DiscordTrainingWeeklyUpdates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     *
     * @return void
     */

    //  Delay the job retry to 5 minutes.
    public function backoff()
    {
        return [300];
    }
    
    /** Passed the exam (so the calendar is open to them) and nothing on the calendar that has not already finished. */
    public function needsAvailabilityReminder(Student $student): bool
    {
        if (! app(AvailabilityQueue::class)->hasPassed($student->id)) {
            return false;
        }

        return ! StudentAvailabilitySlot::where('student_id', $student->id)->where('ends_at', '>', Carbon::now('UTC'))->exists();
    }

    public function availabilityReminderText(): string
    {
        return 'You have not added any availability to the training calendar.

Please add the times you can train, **in Zulu (UTC)**, here: '.route('training.availability-calendar').'

Instructors book sessions from the times you add, so without them nobody can pick you up.

**Warning: if you do not submit any availability within 3 calendar months, you may be removed from training.**

Thank you!
**Gander Oceanic Training Team**';
    }

    public function handle()
    {
        
        ## Training - Daily Updates

        {
            // Script Start Time
            $start_time = Carbon::now();
            
            // Initialize the DiscordClient inside the handle method
            $discord = new DiscordClient();

            // Number of Messages Sent
            $to_activate = 0;
            $threads_activated = ["names" => []];

            // Get Active Threads
            $response = $discord->getClient()->get('channels/'.env('DISCORD_TRAINING_FORUM').'/threads/archived/public');
            $all_threads = json_decode($response->getBody(), true);
            $results = ["threads" => []];

            // dd($all_threads);

            // Filter Threads by just Training Threads
            foreach($all_threads['threads'] as $each_thread){
                if(isset($each_thread['parent_id']) && $each_thread['parent_id'] === '1226234767138226338') {
                    $results['threads'][] = $each_thread;
                }
            }

            foreach($results['threads'] as $thread){
                $archiveTimestamp = Carbon::parse($thread['thread_metadata']['archive_timestamp']);

                
                // Thread was closed within the last 10 days
                if ($archiveTimestamp >= Carbon::now()->subDays(10) && $archiveTimestamp <= Carbon::now()) {

                    $tag_terminated = (bool) in_array("1271846598300926054", $thread['applied_tags']);

                    // Get the ID of the Training Thread Recently Closed
                    if (preg_match('/\d+$/', $thread['name'], $matches)) {
                        $cid = $matches[0];
                    } else {
                        $cid = null;
                    }

                    // See if CID is still a student
                    $student = Student::where('current', 1)->where('user_id', $cid)->first();

                    if($student !== null && $thread['applied_tags'] && $tag_terminated === true){

                        $to_activate++;

                        $threads_activated["names"][] = $thread['name'];

                        // Thread should be active, so lets activate it.
                        $data = $discord->getClient()->patch('channels/'.$thread['id'], [
                            'json' => [
                                'locked' => false,
                                'archived' => false,
                            ]
                        ]);
                    }
                }
            }
        }

        // Function for Training Thread Availability Updates
        {
            // Get Active Threads
            $response = $discord->getClient()->get('guilds/'.env('DISCORD_GUILD_ID').'/threads/active');
            $all_threads2 = json_decode($response->getBody(), true);
            $results2 = ["threads" => []];

            // dd($all_threads2);

            // Filter Threads by just Training Threads
            foreach($all_threads2['threads'] as $each_thread){
                if(isset($each_thread['parent_id']) && $each_thread['parent_id'] === '1226234767138226338') {
                    $results2['threads'][] = $each_thread;
                }
            }

            // Number of Messages Sent
            $avail_message = 0;
            $avail_maessage_names = ["names" => []];
            // Exam Not Requested
            $await_exam_count = 0;
            $exam_request_names = ["names" => []];
            // Training Terminated
            $term_training = 0;
            $terminate_names = ["names" => []];

            // Lets go through Each Active Thread Now
            foreach ($results2['threads'] as $thread) {

                // Get the ID of the Active Training Thread
                if (preg_match('/\d+$/', $thread['name'], $matches)) {
                    $cid = $matches[0];
                } else {
                    $cid = null;
                }

                // See if user is still a student
                if($cid !== null){
                    sleep(1);

                    $student = Student::whereCurrent(true)->where('user_id', $cid)->first();

                    // If user is not a student, lets go to the next student
                    if($student == null){
                        continue;
                    }

                    // Weekly Availability Requests
                    {
                        //Is the Applied Tag = "In Progress" or "Ready For Pick-Up"?
                        $tag_completed = (bool) in_array("1271846477966086265", $thread['applied_tags']);
                        $tag_inProgress = (bool) in_array("1271847420631978107", $thread['applied_tags']);
                        $tag_PickUp = (bool) in_array("1271846369510035627", $thread['applied_tags']);

                        // Thread isnt completed, but is In progress or ready for pick up
                        if (!$tag_completed && ($tag_inProgress || $tag_PickUp)) {
                            // Check Sessions Upcoming
                            $upcoming_sessions = TrainingSession::where('student_id', $cid)->whereBetween('scheduled_time', [Carbon::now(), Carbon::now()->addDays(7)])->first();

                            // Availability reminder: checked and sent in the same run, once a week, and only to a student who
                            // has passed the exam (so can add availability) and has no availability on the training calendar.
                            if ($upcoming_sessions == null && $this->needsAvailabilityReminder($student)) {
                                $avail_message++;
                                $avail_maessage_names["names"][] = $thread['name'];

                                $discord->sendEmbedInTrainingThread($cid, "Please Add Your Availability", $this->availabilityReminderText());
                            }
                        }
                    }
                    
                    


            // Check 'Awaiting Exam' label students between 31-37 Days after Application
            {
            
            $student_exam = Student::whereBetween('created_at', [Carbon::now()->subDays(37), Carbon::now()->subDays(30)])->where('user_id', $cid)->first();
            // dd($student_exam);

            if($student_exam != null && $student_exam->hasLabel('Awaiting Exam')){
                $await_exam_count++;
                $exam_request_names["names"][] = $thread['name'];
                
                // SendEmbed to ask student to send availability
                $discord->sendEmbedInTrainingThread($cid, "Exam Not Requested", 
'Our records indicate that you have not requested, or completed your exam within a month of your Application being approved.
                
Please take the entrance exam in the exam centre, which you can reach from the Training Hub on the Gander Oceanic website.
                
Should you not request, and pass the exam within 60 days of your application being accepted, your training will be automatically terminated, and you will need to reapply to begin your training once more.
                
**Kind Regards,
Gander Oceanic Training Team**');
                }
            }


            // Terminate Training
            {
                $s = Student::where('created_at', '<=', Carbon::now()->subDays(60))->where('user_id', $cid)->first();

                if($s != null && $s->hasLabel('Awaiting Exam')){
                    $term_training++;
                    $terminate_names["names"][] = $thread['name'];

                    //Make as not current
                    $s->current = false;

                    //Remove role
                    $s->user->removeRole('Student');

                    //Discord Updates
                    if ($s->user->hasDiscord() && $s->user->member_of_czqo) {
                        //remove student discord role
                        $discord->removeRole($s->user->discord_user_id, 482824058141016075);

                        $discord->EditThreadTag('Terminated', $s->user->id);

                        //close training Thread
                        $discord->closeTrainingThread($s->user->id, $s->user->discord_user_id, 'terminate');

                        // Notify Senior Team that new training has been terminated.
                        $discord->sendMessageWithEmbed(config('app.env') == 'local' ? intval(config('services.discord.web_logs')) : intval(config('services.discord.instructors')), 'Training Terminated', $s->user->fullName('FLC')." has had their training terminated. \n\nReason:\n`Exam not completed within 60 days.`", 'error');
                    
                    } else {
                        // Notify Senior Team that training has been terminated
                        $discord->sendMessageWithEmbed(config('app.env') == 'local' ? intval(config('services.discord.web_logs')) : intval(config('services.discord.instructors')), 'Training Terminated', $s->user->fullName('FLC')." has had their training terminated. \n\nReason:\n`Exam not completed within 60 days.`", 'error');
                    }

                    // Delete Roster Entry
                    $roster = RosterMember::where('cid', $s->user->id)->first();
                    $roster->delete();

                    foreach ($s->labels as $label) {
                        if (!in_array($label->label()->name, ['inactive'])) {
                            $label->delete();
                        }
                    }

                    //Remove labels and instructor links and availability
                    $label = new StudentStatusLabelLink([
                        'student_status_label_id' => StudentStatusLabel::whereName('Inactive')->first()->id,
                        'student_id'              => $s->id,
                    ]);
                    $label->save();
                    

                    if ($s->instructor()) {
                        $s->instructor()->delete();
                    }
                    foreach ($s->availability as $a) {
                        $a->delete();
                    }

                    //notify
                    $s->user->notify(new RemovedAsStudent());

                    //Save
                    $s->save();

                }
            }
        }
    }
}

        ## DISCORD UPDATE
        {
            // Beginning
            $update_content = "The following updates have been conducted for the Gander Training Threads.";

            // User Activiations
            if($to_activate > 0){
                $update_content .= "\n\n**__Training Thread Activiation__**\n";
                $update_content .= $to_activate." training threads where activated (7 day auto close issue).";

                // get Thread Names
                foreach ($threads_activated["names"] as $name){
                    $update_content .= "\n- " . $name;
                }
            }

            // Availability Message Updates
            if($avail_message > 0){
                $update_content .= "\n\n**__Student Availability Messages__**\n";
                $update_content .= $avail_message." students asked for availability";

                // get Thread Names
                foreach ($avail_maessage_names["names"] as $name){
                    $update_content .= "\n- " . $name;
                }
            }

            // No Exam Request after 1 Month
            if($await_exam_count > 0){
                $update_content .= "\n\n**__Exam Not Requested__**\n";
                $update_content .= $await_exam_count." students have not requested the exam, they have been in the Training System for 31-37 days.";

                // get Thread Names
                foreach ($exam_request_names["names"] as $name){
                    $update_content .= "\n- " . $name;
                }
            }

            // Terminate Training
            if($term_training > 0){
                $update_content .= "\n\n**__Training Terminated__**\n";
                $update_content .= $term_training." students have been terminated as they have not completed the exam within 60 days.";

                // get Thread Names
                foreach ($terminate_names["names"] as $name){
                    $update_content .= "\n- " . $name;
                }
            }

            // Beginning
            if($avail_message > 0 || $avail_message > 0 ||  $await_exam_count > 0 || $term_training > 0) {
                // Completion Time
                $end_time = Carbon::now();
                $update_content .= "\n\n**__Script Time:__**";
                $update_content .= "\n- Script Time: " . $start_time->diffForHumans($end_time, ['parts' => 2, 'short' => true, 'syntax' => Carbon::DIFF_ABSOLUTE]) . ".";

                // Send Message
                $discord->sendMessageWithEmbed(env('DISCORD_SERVER_LOGS'), 'WEEKLY: Discord Training Thread Updates', $update_content);
            }
        }
    }
}
