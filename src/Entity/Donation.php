<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Donation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: DonorProfile::class, inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir un donneur.')]
    private ?DonorProfile $donorProfile = null;

    #[ORM\ManyToOne(targetEntity: HealthCenter::class, inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir un centre.')]
    private ?HealthCenter $healthCenter = null;

    #[ORM\ManyToOne(targetEntity: Doctor::class, inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Doctor $doctor = null;

    #[ORM\Column(type: 'date')]
    #[Assert\NotNull(message: 'Veuillez renseigner la date du don.')]
    private ?\DateTimeInterface $donationDate = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->donationDate = new \DateTimeImmutable();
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

    public function getHealthCenter(): ?HealthCenter
    {
        return $this->healthCenter;
    }

    public function setHealthCenter(?HealthCenter $healthCenter): self
    {
        $this->healthCenter = $healthCenter;

        return $this;
    }

    public function getDoctor(): ?Doctor
    {
        return $this->doctor;
    }

    public function setDoctor(?Doctor $doctor): self
    {
        $this->doctor = $doctor;

        return $this;
    }

    public function getDonationDate(): ?\DateTimeInterface
    {
        return $this->donationDate;
    }

    public function setDonationDate(\DateTimeInterface $donationDate): self
    {
        $this->donationDate = $donationDate;

        if ($this->donorProfile !== null) {
            $this->donorProfile->setLastDonationDate($donationDate);
        }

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
}
