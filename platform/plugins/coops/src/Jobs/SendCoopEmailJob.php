<?php

namespace Botble\Coops\Jobs;

use Botble\Base\Facades\EmailHandler;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCoopEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $template,
        public string $email,
        public array $variables = [],
    ) {}

    public function handle(): void
    {
        EmailHandler::setModule(COOPS_MODULE_SCREEN_NAME)
            ->setVariableValues($this->variables)
            ->sendUsingTemplate($this->template, $this->email);
    }
}
