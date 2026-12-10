<?php
declare(strict_types=1);

class Task
{
    use TimestampableTrait;

    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public string $title,
        public bool $isCompleted = false,
        public ?string $deadline = null,
    ) {
        if (empty(trim($title))) {
            throw new InvalidArgumentException('Назва завдання не може бути порожньою.');
        }
    }

    public static function fromArray(array $data): self
    {
        $task = new self(
            id: (int) $data['id'],
            userId: (int) $data['user_id'],
            title: $data['title'],
            isCompleted: (bool) $data['is_completed'],
            deadline: $data['deadline'] ?? null,
        );

        $task->initTimestamps(
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );

        return $task;
    }

    public function toArray(): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->userId,
            'title'        => $this->title,
            'is_completed' => $this->isCompleted,
            'deadline'     => $this->deadline,
            'created_at'   => $this->getCreatedAt(),
            'updated_at'   => $this->getUpdatedAt(),
        ];
    }
}
