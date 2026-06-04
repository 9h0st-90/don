<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'UNIQ_ENGAGEMENT_DONOR_ALERT', columns: ['donor_profile_id', 'blood_alert_id'])]
class Engagement
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_SEEN = 'vu';
    public const STATUS_VALIDATED = 'valide';
    public const STATUS_CANCELLED = 'annule';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: DonorProfile::class, inversedBy: 'engagements')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?DonorProfile $donorProfile = null;

    #[ORM\ManyToOne(targetEntity: BloodAlert::class, inversedBy: 'engagements')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?BloodAlert $bloodAlert = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_PENDING, self::STATUS_SEEN, self::STATUS_VALIDATED, self::STATUS_CANCELLED])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $seenAt = null;

    #[ORM\Column(type: 'boolean')]
    private bool $seenByCenter = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDonorProfile(): ?DonorProfile
    {
        return $this->donorProfile;
    }

    public function setDonorProfile(?DonorProfile $donorProfile): self
    {
        $this->donorProfile = $donorProfile;

        return $this;
    }

    public function getBloodAlert(): ?BloodAlert
    {
        return $this->bloodAlert;
    }

    public function setBloodAlert(?BloodAlert $bloodAlert): self
    {
        $this->bloodAlert = $bloodAlert;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        if ($status === self::STATUS_SEEN && $this->seenAt === null) {
            $this->seenAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function markAsSeen(): self
    {
        $this->status = self::STATUS_SEEN;
        $this->seenByCenter = true;
        $this->seenAt = new \DateTimeImmutable();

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

    public function getSeenAt(): ?\DateTimeImmutable
    {
        return $this->seenAt;
    }

    public function setSeenAt(?\DateTimeImmutable $seenAt): self
    {
        $this->seenAt = $seenAt;

        return $this;
    }

    public function isSeenByCenter(): bool
    {
        return $this->seenByCenter;
    }

    public function setSeenByCenter(bool $seenByCenter): self
    {
        $this->seenByCenter = $seenByCenter;

        if ($seenByCenter && $this->seenAt === null) {
            $this->seenAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function markAsSeenByCenter(): self
    {
        return $this->markAsSeen();
    }
}
