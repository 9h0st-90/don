<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'UNIQ_BLOOD_GROUP_CODE', columns: ['code'])]
class BloodGroup
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'])]
    private ?string $code = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $label = null;

    /**
     * @var Collection<int, DonorProfile>
     */
    #[ORM\OneToMany(mappedBy: 'bloodGroup', targetEntity: DonorProfile::class)]
    private Collection $donorProfiles;

    /**
     * @var Collection<int, BloodAlert>
     */
    #[ORM\OneToMany(mappedBy: 'bloodGroup', targetEntity: BloodAlert::class)]
    private Collection $bloodAlerts;

    public function __construct()
    {
        $this->donorProfiles = new ArrayCollection();
        $this->bloodAlerts = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->code;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = strtoupper(trim($code));

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label !== null ? trim($label) : null;

        return $this;
    }

    /**
     * @return Collection<int, DonorProfile>
     */
    public function getDonorProfiles(): Collection
    {
        return $this->donorProfiles;
    }

    public function addDonorProfile(DonorProfile $donorProfile): self
    {
        if (!$this->donorProfiles->contains($donorProfile)) {
            $this->donorProfiles->add($donorProfile);
            $donorProfile->setBloodGroup($this);
        }

        return $this;
    }

    public function removeDonorProfile(DonorProfile $donorProfile): self
    {
        if ($this->donorProfiles->removeElement($donorProfile) && $donorProfile->getBloodGroup() === $this) {
            $donorProfile->setBloodGroup(null);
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
            $bloodAlert->setBloodGroup($this);
        }

        return $this;
    }

    public function removeBloodAlert(BloodAlert $bloodAlert): self
    {
        if ($this->bloodAlerts->removeElement($bloodAlert) && $bloodAlert->getBloodGroup() === $this) {
            $bloodAlert->setBloodGroup(null);
        }

        return $this;
    }
}
