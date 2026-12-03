<?php

declare(strict_types=1);

use App\Models\WebhookLog;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [WebhookLog::class]])->daily();
