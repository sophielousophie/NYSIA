<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Signature;
use Illuminate\Foundation\Console\ServeCommand;

#[Signature('api:serve {--host=localhost} {--port=8000} {--tries=1} {--no-reload}')]
class ServeApi extends ServeCommand
{
    /** @return list<string> */
    protected function serverCommand(): array
    {
        $command = parent::serverCommand();
        $position = array_search('-S', $command, true);
        if ($position !== false) {
            array_splice($command, $position, 0, ['-d', 'upload_max_filesize=10M', '-d', 'post_max_size=12M']);
        }

        return $command;
    }
}
