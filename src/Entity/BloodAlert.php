<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class BloodAlert
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RESOLVED = 'resolue';
    public const SEND_TARGETED = 'cible';
    public const SEND_ALL_DONORS = 'tous';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: HealthCenter::class, inversedBy: 'bloodAlerts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir un centre.')]
    private ?HealthCenter $healthCenter = null;

    #[ORM\ManyToOne(targetEntity: BloodGroup::class, inversedBy: 'bloodAlerts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir le groupe sanguin requis.')]
    private ?BloodGroup $bloodGroup = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'createdBloodAlerts')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_ACTIVE, self::STATUS_RESOLVED])]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::SEND_TARGETED, self::SEND_ALL_DONORS])]
    private string $sendType = self::SEND_TARGETED;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(mappedBy: 'bloodAlert', targetEntity: Engagement::class, orphanRemoval: true)]
    private Collection $engagements;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(mappedBy: 'bloodAlert', targetEntity: Notification::class)]
    private Collection $notifications;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->engagements = new ArrayCollection();
        $this->notifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHealthCenter(): ?HealthCenter
    {
        return $this->healthCenter;
    }

    public function setHealthCenter(?HealthCenter $healthCenter): self
    {
        $this->healthCenter = $healthCenter;

        return $this;
    }

    public function getBloodGroup(): ?BloodGroup
    {
        return $this->bloodGroup;
    }

    public function setBloodGroup(?BloodGroup $bloodGroup): self
    {
        $this->bloodGroup = $bloodGroup;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        if ($status === self::STATUS_RESOLVED && $this->resolvedAt === null) {
            $this->resolvedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getSendType(): string
    {
        return $this->sendType;
    }

    public function setSendType(string $sendType): self
    {
        $this->sendType = $sendType;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): self
    {
        $this->message = $message !== null ? trim($message) : null;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): self
    {
        $this->resolvedAt = $resolvedAt;

        return $this;
    }

    /**
     * @return Collection<int, Engagement>
     */
    public function getEngagements(): Collection
    {
        return $this->engagements;
    }

    public function addEngagement(Engagement $engagement): self
    {
        if (!$this->engagements->contains($engagement)) {
            $this->engagements->add($engagement);
            $engagement->setBloodAlert($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): self
    {
        if ($this->engagements->removeElement($engagement) && $engagement->getBloodAlert() === $this) {
            $engagement->setBloodAlert(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): self
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setBloodAlert($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): self
    {
        if ($this->notifications->removeElement($notification) && $notification->getBloodAlert() === $this) {
            $notification->setBloodAlert(null);
        }

        return $this;
    }
}
