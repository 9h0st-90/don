<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class HealthCenter
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Veuillez renseigner le nom du centre.')]
    #[Assert\Length(max: 150)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner l adresse du centre.')]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $phone = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Veuillez renseigner un email valide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, Doctor>
     */
    #[ORM\OneToMany(mappedBy: 'healthCenter', targetEntity: Doctor::class)]
    private Collection $doctors;

    /**
     * @var Collection<int, BloodAlert>
     */
    #[ORM\OneToMany(mappedBy: 'healthCenter', targetEntity: BloodAlert::class, orphanRemoval: true)]
    private Collection $bloodAlerts;

    /**
     * @var Collection<int, Donation>
     */
    #[ORM\OneToMany(mappedBy: 'healthCenter', targetEntity: Donation::class)]
    private Collection $donations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->doctors = new ArrayCollection();
        $this->bloodAlerts = new ArrayCollection();
        $this->donations = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = trim($name);

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = trim($address);

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone !== null ? trim($phone) : null;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email !== null ? mb_strtolower(trim($email)) : null;

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * @return Collection<int, Doctor>
     */
    public function getDoctors(): Collection
    {
        return $this->doctors;
    }

    public function addDoctor(Doctor $doctor): self
    {
        if (!$this->doctors->contains($doctor)) {
            $this->doctors->add($doctor);
            $doctor->setHealthCenter($this);
        }

        return $this;
    }

    public function removeDoctor(Doctor $doctor): self
    {
        if ($this->doctors->removeElement($doctor) && $doctor->getHealthCenter() === $this) {
            $doctor->setHealthCenter(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, BloodAlert>
     */
    public function getBloodAlerts(): Collection
    {
        return $this->bloodAlerts;
    }

    public function addBloodAlert(BloodAlert $bloodAlert): self
    {
        if (!$this->bloodAlerts->contains($bloodAlert)) {
            $this->bloodAlerts->add($bloodAlert);
            $bloodAlert->setHealthCenter($this);
        }

        return $this;
    }

    public function removeBloodAlert(BloodAlert $bloodAlert): self
    {
        if ($this->bloodAlerts->removeElement($bloodAlert) && $bloodAlert->getHealthCenter() === $this) {
            $bloodAlert->setHealthCenter(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, Donation>
     */
    public function getDonations(): Collection
    {
        return $this->donations;
    }

    public function addDonation(Donation $donation): self
    {
        if (!$this->donations->contains($donation)) {
            $this->donations->add($donation);
            $donation->setHealthCenter($this);
        }

        return $this;
    }

    public function removeDonation(Donation $donation): self
    {
        if ($this->donations->removeElement($donation) && $donation->getHealthCenter() === $this) {
            $donation->setHealthCenter(null);
        }

        return $this;
    }
}
