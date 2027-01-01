<?php

namespace App\Console\Commands;

use App\Content\Homepage;
use App\Mail\WeeklyApplicationUpdate;
use App\Models\User;
use App\Support\WeeklyUpdate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SendWeeklyUpdate extends Command
{
    protected $signature = 'applications:weekly-update
        {--preview : Show the figures and recipients without sending anything}
        {--test-to= : Send the mail to this address only}';

    protected $description = 'Mail last week\'s application figures to every active admin';

    public function handle(Homepage $homepage): int
    {
        $edition = $homepage->currentEdition();
        $update = WeeklyUpdate::before(now(), $edition['year']);
        $mail = new WeeklyApplicationUpdate($update);
        $recipients = User::query()->where('is_active', true)
            ->where(fn ($query) => $query->where('is_admin', true)->orWhere('is_super_admin', true))
            ->orderBy('id')->pluck('email')->all();

        if ($this->option('preview')) {
            $this->line('Subject: '.$mail->envelope()->subject);
            $this->table(['', 'New', 'Previous week', 'Total'], array_map(array_values(...), $update->figures));
            $this->line('Recipients: '.(implode(', ', $recipients) ?: 'none'));
            $this->info('Preview only. Nothing was sent.');

            return self::SUCCESS;
        }

        if ($this->input->hasParameterOption('--test-to')) {
            $address = $this->option('test-to');

            if (Validator::make(['email' => $address], ['email' => ['required', 'email']])->fails()) {
                $this->error('Give one valid email address with --test-to.');

                return self::FAILURE;
            }

            Mail::to($address)->send($mail);
            $this->info("Test sent to {$address} only.");

            return self::SUCCESS;
        }

        if (! config('services.weekly_update.enabled')) {
            $this->error('The weekly update is off. Set WEEKLY_UPDATE_ENABLED=true to send it to the admins.');

            return self::FAILURE;
        }

        if (! $update->isDue($edition)) {
            $this->info('No applications were open that week. Nothing was sent.');

            return self::SUCCESS;
        }

        if ($recipients === []) {
            $this->error('There are no active admins to send to.');

            return self::FAILURE;
        }

        $sentKey = 'weekly-update-sent:'.$update->start->toDateString();

        if (! Cache::add($sentKey, true, now()->addWeeks(2))) {
            $this->info('This week\'s update was already sent.');

            return self::SUCCESS;
        }

        try {
            Mail::to($recipients)->send($mail);
        } catch (\Throwable $exception) {
            Cache::forget($sentKey);

            throw $exception;
        }

        $this->info('Sent to '.count($recipients).' admins.');

        return self::SUCCESS;
    }
}
