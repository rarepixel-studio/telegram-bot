<?php

namespace Telegram\Bot\Objects;

use Illuminate\Support\Collection;

/**
 * Class ChecklistTask.
 *
 * Describes a task in a checklist.
 */
class ChecklistTask extends BaseObject
{
    /**
     * {@inheritdoc}
     */
    public function relations(): array
    {
        return [
            'text_entities' => MessageEntity::class,
            'completed_by_user' => User::class,
            'completed_by_chat' => Chat::class,
        ];
    }

    /**
     * Unique identifier of the task.
     */
    public function getId(): int
    {
        return $this->items['id'];
    }

    /**
     * Text of the task.
     */
    public function getText(): string
    {
        return $this->items['text'];
    }

    /**
     * (Optional). Special entities that appear in the task text.
     *
     * @return Collection<int, MessageEntity>
     */
    public function getTextEntities(): Collection
    {
        return $this->items['text_entities'];
    }

    /**
     * @return User|null The user who completed the task, if completed by a user.
     */
    public function getCompletedByUser(): ?User
    {
        return $this->items['completed_by_user'] ?? null;
    }

    /**
     * @return Chat|null The chat that completed the task, if completed by a chat.
     *
     * @see https://core.telegram.org/bots/api#checklisttask
     */
    public function getCompletedByChat(): ?Chat
    {
        return $this->objectField('completed_by_chat');
    }

    /**
     * (Optional). Point in time (Unix timestamp) when the task was completed; 0 if the task wasn't completed.
     */
    public function getCompletionDate(): ?int
    {
        return $this->items['completion_date'] ?? null;
    }
}
