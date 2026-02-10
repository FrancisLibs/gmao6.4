<?php

namespace App\Entity;

use App\Repository\DeliveryNoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeliveryNoteRepository::class)]
class DeliveryNote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $number = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $date = null;

    #[ORM\ManyToOne(targetEntity: Provider::class, inversedBy: "deliveryNotes")]
    #[ORM\JoinColumn(nullable: false)]
    private ?Provider $provider = null;

    #[ORM\ManyToOne(targetEntity: Organisation::class, inversedBy: "deliveryNotes")]
    #[ORM\JoinColumn(nullable: false)]
    private ?Organisation $organisation = null;

    #[ORM\OneToMany(targetEntity: DeliveryNotePart::class, mappedBy: "deliveryNote", cascade: ["persist", "remove"])]
    private Collection $deliveryNoteParts;

    public function __construct()
    {
        $this->deliveryNoteParts = new ArrayCollection();
        $this->date = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNumber(string $number): self
    {
        $this->number = $number;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;
        return $this;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(?Provider $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    public function getOrganisation(): ?Organisation
    {
        return $this->organisation;
    }

    public function setOrganisation(?Organisation $organisation): self
    {
        $this->organisation = $organisation;
        return $this;
    }

    /** @return Collection<int, DeliveryNotePart> */
    public function getDeliveryNoteParts(): Collection
    {
        return $this->deliveryNoteParts;
    }

    public function addDeliveryNotePart(DeliveryNotePart $deliveryNotePart): self
    {
        if (!$this->deliveryNoteParts->contains($deliveryNotePart)) {
            $this->deliveryNoteParts[] = $deliveryNotePart;
            $deliveryNotePart->setDeliveryNote($this);
        }
        return $this;
    }

    public function removeDeliveryNotePart(DeliveryNotePart $deliveryNotePart): self
    {
        if ($this->deliveryNoteParts->removeElement($deliveryNotePart) && $deliveryNotePart->getDeliveryNote() === $this) {
            $deliveryNotePart->setDeliveryNote(null);
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->number ?? 'N/A';
    }
}
