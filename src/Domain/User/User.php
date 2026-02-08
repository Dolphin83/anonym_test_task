<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User;

use DateTimeImmutable;
use MK\UserManagement\Domain\Shared\DomainEvent;
use MK\UserManagement\Domain\User\Event\UserCreated;
use MK\UserManagement\Domain\User\Event\UserRestored;
use MK\UserManagement\Domain\User\Event\UserSoftDeleted;
use MK\UserManagement\Domain\User\Event\UserUpdated;
use MK\UserManagement\Domain\User\Exception\CannotUpdateDeletedUser;
use MK\UserManagement\Domain\User\Exception\DeletedBeforeCreated;
use MK\UserManagement\Domain\User\Exception\UserAlreadyDeleted;
use MK\UserManagement\Domain\User\Exception\UserNotDeleted;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Domain\User\ValueObject\UserName;

final class User
{
    /**
     * @var list<DomainEvent>
     */
    private array $recordedEvents = [];

    private function __construct(
        private readonly UserId $id,
        private UserName $name,
        private EmailAddress $email,
        private readonly DateTimeImmutable $createdAt,
        private ?DateTimeImmutable $deletedAt = null,
        private ?string $notes = null,
    ) {
    }

    public static function create(
        UserId $id,
        UserName $name,
        EmailAddress $email,
        DateTimeImmutable $createdAt,
        ?string $notes = null,
    ): self {
        $user = new self(
            id: $id,
            name: $name,
            email: $email,
            createdAt: $createdAt,
            deletedAt: null,
            notes: $notes,
        );

        $user->record(new UserCreated($id, $createdAt));

        return $user;
    }

    public function id(): UserId
    {
        return $this->id;
    }

    public function name(): UserName
    {
        return $this->name;
    }

    public function email(): EmailAddress
    {
        return $this->email;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function deletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function notes(): ?string
    {
        return $this->notes;
    }

    public function applyChanges(
        ?UserName $name,
        ?EmailAddress $email,
        ?string $notes,
        DateTimeImmutable $occurredAt,
    ): void {
        $this->assertNotDeleted();

        $changedFields = [];

        if ($name !== null && !$this->name->equals($name)) {
            $this->name = $name;
            $changedFields[] = 'name';
        }

        if ($email !== null && !$this->email->equals($email)) {
            $this->email = $email;
            $changedFields[] = 'email';
        }

        if ($notes !== $this->notes) {
            $this->notes = $notes;
            $changedFields[] = 'notes';
        }

        if ($changedFields !== []) {
            $this->record(new UserUpdated($this->id, $occurredAt, $changedFields));
        }
    }

    public function softDelete(DateTimeImmutable $deletedAt): void
    {
        if ($this->deletedAt !== null) {
            throw new UserAlreadyDeleted();
        }

        if ($deletedAt < $this->createdAt) {
            throw new DeletedBeforeCreated();
        }

        $this->deletedAt = $deletedAt;

        $this->record(new UserSoftDeleted($this->id, $deletedAt));
    }

    public function restore(DateTimeImmutable $occurredAt): void
    {
        if ($this->deletedAt === null) {
            throw new UserNotDeleted();
        }

        $this->deletedAt = null;

        $this->record(new UserRestored($this->id, $occurredAt));
    }

    /**
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    private function record(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }

    private function assertNotDeleted(): void
    {
        if ($this->deletedAt !== null) {
            throw new CannotUpdateDeletedUser();
        }
    }
}
