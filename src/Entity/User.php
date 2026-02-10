<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(fields: ["username"], name: "unique_username")]
#[Vich\Uploadable]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 180, unique: true)]
    #[Assert\NotBlank]
    private ?string $username = null;

    #[ORM\Column(type: "json")]
    private array $roles = [];

    #[ORM\Column(type: "string")]
    private ?string $password = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(type: "string", length: 50, nullable: true)]
    private ?string $phoneNumber = null;

    #[ORM\ManyToOne(targetEntity: Organisation::class, inversedBy: "users")]
    #[ORM\JoinColumn(nullable: false)]
    private ?Organisation $organisation = null;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $email = null;

    #[ORM\OneToOne(targetEntity: Token::class, mappedBy: "user", cascade: ["persist", "remove"])]
    private ?Token $token = null;

    #[ORM\Column(type: "boolean")]
    private bool $isVerified = false;

    #[ORM\OneToMany(targetEntity: Workorder::class, mappedBy: "user")]
    private Collection $workorders;

    #[Vich\UploadableField(mapping: "user_image", fileNameProperty: "imageName")]
    private ?File $imageFile = null;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $imageName = null;

    #[ORM\Column(type: "datetime", nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\OneToMany(targetEntity: Template::class, mappedBy: "user")]
    private Collection $templates;

    #[ORM\OneToMany(targetEntity: Connexion::class, mappedBy: "user")]
    private Collection $connexions;

    #[ORM\OneToMany(targetEntity: DeliveryNote::class, mappedBy: "user")]
    private Collection $deliveryNotes;

    #[ORM\ManyToOne(targetEntity: Service::class, inversedBy: "users")]
    #[ORM\JoinColumn(nullable: false)]
    private ?Service $service = null;

    #[ORM\OneToMany(targetEntity: Messages::class, mappedBy: "sender", orphanRemoval: true)]
    private Collection $sent;

    #[ORM\OneToMany(targetEntity: Messages::class, mappedBy: "recipient", orphanRemoval: true)]
    private Collection $received;

    #[ORM\OneToMany(targetEntity: OnCall::class, mappedBy: "user")]
    private Collection $onCalls;

    #[ORM\Column(type: "boolean")]
    private bool $active = true;

    #[ORM\OneToOne(targetEntity: Request::class, mappedBy: "user", cascade: ["persist", "remove"])]
    private ?Request $request = null;

    #[ORM\OneToMany(targetEntity: Extract::class, mappedBy: "user")]
    private Collection $extracts;

    public function __construct()
    {
        $this->workorders = new ArrayCollection();
        $this->templates = new ArrayCollection();
        $this->connexions = new ArrayCollection();
        $this->deliveryNotes = new ArrayCollection();
        $this->sent = new ArrayCollection();
        $this->received = new ArrayCollection();
        $this->onCalls = new ArrayCollection();
        $this->extracts = new ArrayCollection();
    }

    // ---------------- Basic getters/setters ----------------
    public function getId(): ?int { return $this->id; }

    public function getUsername(): string { return (string)$this->username; }
    public function setUsername(string $username): self { $this->username = $username; return $this; }

    public function getUserIdentifier(): string { return (string)$this->username; }

    public function getRoles(): array { return array_unique([...$this->roles, 'ROLE_USER']); }
    public function setRoles(array $roles): self { $this->roles = $roles; return $this; }

    public function getPassword(): string { return $this->password ?? ''; }
    public function setPassword(string $password): self { $this->password = $password; return $this; }

    public function eraseCredentials(): void {}

    public function getFirstName(): ?string { return $this->firstName; }
    public function setFirstName(?string $firstName): self { $this->firstName = $firstName; return $this; }

    public function getLastName(): ?string { return $this->lastName; }
    public function setLastName(?string $lastName): self { $this->lastName = $lastName; return $this; }

    public function getPhoneNumber(): ?string { return $this->phoneNumber; }
    public function setPhoneNumber(?string $phoneNumber): self { $this->phoneNumber = $phoneNumber; return $this; }

    public function getOrganisation(): ?Organisation { return $this->organisation; }
    public function setOrganisation(?Organisation $organisation): self { $this->organisation = $organisation; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): self { $this->email = $email; return $this; }

    public function getToken(): ?Token { return $this->token; }
    public function setToken(?Token $token): self
    {
        if ($this->token && $token === null) $this->token->setUser(null);
        if ($token && $token->getUser() !== $this) $token->setUser($this);
        $this->token = $token;
        return $this;
    }

    public function isVerified(): bool { return $this->isVerified; }
    public function setIsVerified(bool $isVerified): self { $this->isVerified = $isVerified; return $this; }

    public function getActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }

    // ---------------- File handling ----------------
    public function setImageFile(?File $file = null): void
    {
        $this->imageFile = $file;
        if ($file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }
    public function getImageFile(): ?File { return $this->imageFile; }
    public function setImageName(?string $imageName): void { $this->imageName = $imageName; }
    public function getImageName(): ?string { return $this->imageName; }

    // ---------------- Collections ----------------
    public function getWorkorders(): Collection { return $this->workorders; }
    public function getTemplates(): Collection { return $this->templates; }
    public function getConnexions(): Collection { return $this->connexions; }
    public function getDeliveryNotes(): Collection { return $this->deliveryNotes; }
    public function getSent(): Collection { return $this->sent; }
    public function getReceived(): Collection { return $this->received; }
    public function getOnCalls(): Collection { return $this->onCalls; }
    public function getExtracts(): Collection { return $this->extracts; }

    // ---------------- Relations ----------------
    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $service): self { $this->service = $service; return $this; }

    public function getRequest(): ?Request { return $this->request; }
    public function setRequest(?Request $request): self
    {
        if ($request && $request->getUser() !== $this) $request->setUser($this);
        $this->request = $request;
        return $this;
    }
}
