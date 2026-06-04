<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class DonorProfile
{
    public const SEXE_MASCULIN = 'M';
    public const SEXE_FEMININ = 'F';
    public const SEXE_AUTRE = 'AUTRE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'donorProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: BloodGroup::class, inversedBy: 'donorProfiles')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir votre groupe sanguin.')]
    private ?BloodGroup $bloodGroup = null;

    #[ORM\Column(type: 'date')]
    #[Assert\NotNull(message: 'Veuillez renseigner votre date de naissance.')]
    private ?\DateTimeInterface $birthDate = null;

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank(message: 'Veuillez renseigner votre sexe.')]
    #[Assert\Choice(choices: [self::SEXE_MASCULIN, self::SEXE_FEMININ, self::SEXE_AUTRE])]
    private ?string $sex = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: 'Veuillez renseigner votre telephone.')]
    #[Assert\Length(max: 30)]
    private ?string $phone = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner votre adresse.')]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $lastDonationDate = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(mappedBy: 'donorProfile', targetEntity: Engagement::class, orphanRemoval: true)]
    private Collection $engagements;

    /**
     * @var Collection<int, Donation>
     */
    #[ORM\OneToMany(mappedBy: 'donorProfile', targetEntity: Donation::class)]
    private Collection $donations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->engagements = new ArrayCollection();
        $this->donations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        if ($user->getDonorProfile() !== $this) {
            $user->setDonorProfile($this);
        }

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

    public function getBirthDate(): ?\DateTimeInterface
    {
        return $this->birthDate;
    }

    public function setBirthDate(\DateTimeInterface $birthDate): self
    {
        $this->birthDate = $birthDate;

        return $this;
    }

    public function getSex(): ?string
    {
        return $this->sex;
    }

    public function setSex(string $sex): self
    {
        $this->sex = $sex;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): self
    {
        $this->phone = trim($phone);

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

    public function getLastDonationDate(): ?\DateTimeInterface
    {
        return $this->lastDonationDate;
    }

    public function setLastDonationDate(?\DateTimeInterface $lastDonationDate): self
    {
        $this->lastDonationDate = $lastDonationDate;

        return $this;
    }

    public function getNextDonationDate(): ?\DateTimeInterface
    {
        if ($this->lastDonationDate === null) {
            return null;
        }

        return (clone $this->lastDonationDate)->modify('+3 months');
    }

    public function peutDonner(?\DateTimeInterface $referenceDate = null): bool
    {
        if ($this->lastDonationDate === null) {
            return true;
        }

        $referenceDate ??= new \DateTimeImmutable();

        return $this->getNextDonationDate() <= $referenceDate;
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
            $engagement->setDonorProfile($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): self
    {
        if ($this->engagements->removeElement($engagement) && $engagement->getDonorProfile() === $this) {
            $engagement->setDonorProfile(null);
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
            $donation->setDonorProfile($this);
        }

        return $this;
    }

    public function removeDonation(Donation $donation): self
    {
        if ($this->donations->removeElement($donation) && $donation->getDonorProfile() === $this) {
            $donation->setDonorProfile(null);
        }

        return $this;
    }
}
