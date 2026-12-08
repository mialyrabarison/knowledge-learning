<?php

namespace App\Entity;

use App\Entity\Traits\AuditTrait;
use App\Repository\PurchaseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PurchaseRepository::class)]
#[ORM\HasLifecycleCallbacks]

// Prevent duplicate cursus purchases within the same Stripe session.
#[ORM\UniqueConstraint(
    name: 'unique_stripe_cursus',
    columns: ['stripe_session_id', 'cursus_id']
)]

// Prevent duplicate lesson purchases within the same Stripe session.
#[ORM\UniqueConstraint(
    name: 'unique_stripe_lesson',
    columns: ['stripe_session_id', 'lesson_id']
)]

class Purchase
{
    use AuditTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Store the user who made the purchase.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // Store the purchased cursus, if applicable.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Cursus $cursus = null;

    // Store the purchased lesson, if applicable.
    #[ORM\ManyToOne]
    private ?Lesson $lesson = null;

    // Store the purchase amount with two decimal places.
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $amount = null;

    // Store the current payment status.
    #[ORM\Column(length: 30)]
    private ?string $status = null;

    // Store the Stripe checkout session shared by purchased items.
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeSessionId = null;

    // Store the date and time when the purchase is completed.
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $purchasedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCursus(): ?Cursus
    {
        return $this->cursus;
    }

    public function setCursus(?Cursus $cursus): static
    {
        $this->cursus = $cursus;

        return $this;
    }

    public function getLesson(): ?Lesson
    {
        return $this->lesson;
    }

    public function setLesson(?Lesson $lesson): static
    {
        $this->lesson = $lesson;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): static
    {
        $this->stripeSessionId = $stripeSessionId;

        return $this;
    }

    public function getPurchasedAt(): ?\DateTimeImmutable
    {
        return $this->purchasedAt;
    }

    public function setPurchasedAt(?\DateTimeImmutable $purchasedAt): static
    {
        $this->purchasedAt = $purchasedAt;

        return $this;
    }
}