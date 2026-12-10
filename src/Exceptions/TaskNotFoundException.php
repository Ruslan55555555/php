<?php
declare(strict_types=1);

class TaskNotFoundException extends TaskManagerException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 404);
    }
}
