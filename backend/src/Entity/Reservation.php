<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ReservationRepository;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservations')]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $reference;

    #[ORM\Column(length: 255)]
    private string $movieTitle;

    #[ORM\Column(length: 100)]
    private string $date;

    #[ORM\Column(length: 20)]
    private string $showtime;

    #[ORM\Column(length: 255)]
    private string $clientName;

    #[ORM\Column(length: 50)]
    private string $clientPhone;

    #[ORM\Column(length: 255)]
    private string $clientEmail;

    #[ORM\Column(type: 'json')]
    private array $seats = [];

    #[ORM\Column]
    private float $totalAmount;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $snacks = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $discountApplied = null;

    #[ORM\Column(length: 100)]
    private string $paymentMethod;

    #[ORM\Column(length: 50)]
    private string $paymentStatus = 'En attente';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $paymentOid = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $paymentRawResponse = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = 'CMS-' . mt_rand(10000, 99999);
    }

    // --- Getters & Setters ---

    public function getId(): ?int { return $this->id; }

    public function getReference(): string { return $this->reference; }
    public function setReference(string $v): self { $this->reference = $v; return $this; }

    public function getMovieTitle(): string { return $this->movieTitle; }
    public function setMovieTitle(string $v): self { $this->movieTitle = $v; return $this; }

    public function getDate(): string { return $this->date; }
    public function setDate(string $v): self { $this->date = $v; return $this; }

    public function getShowtime(): string { return $this->showtime; }
    public function setShowtime(string $v): self { $this->showtime = $v; return $this; }

    public function getClientName(): string { return $this->clientName; }
    public function setClientName(string $v): self { $this->clientName = $v; return $this; }

    public function getClientPhone(): string { return $this->clientPhone; }
    public function setClientPhone(string $v): self { $this->clientPhone = $v; return $this; }

    public function getClientEmail(): string { return $this->clientEmail; }
    public function setClientEmail(string $v): self { $this->clientEmail = $v; return $this; }

    public function getSeats(): array { return $this->seats; }
    public function setSeats(array $v): self { $this->seats = $v; return $this; }

    public function getTotalAmount(): float { return $this->totalAmount; }
    public function setTotalAmount(float $v): self { $this->totalAmount = $v; return $this; }

    public function getSnacks(): ?array { return $this->snacks; }
    public function setSnacks(?array $v): self { $this->snacks = $v; return $this; }

    public function getDiscountApplied(): ?string { return $this->discountApplied; }
    public function setDiscountApplied(?string $v): self { $this->discountApplied = $v; return $this; }

    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $v): self { $this->paymentMethod = $v; return $this; }

    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $v): self { $this->paymentStatus = $v; return $this; }

    public function getPaymentOid(): ?string { return $this->paymentOid; }
    public function setPaymentOid(?string $v): self { $this->paymentOid = $v; return $this; }

    public function getPaymentRawResponse(): ?array { return $this->paymentRawResponse; }
    public function setPaymentRawResponse(?array $v): self { $this->paymentRawResponse = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function toArray(): array
    {
        return [
            'id' => $this->reference,
            'reference' => $this->reference,
            'movieTitle' => $this->movieTitle,
            'date' => $this->date,
            'showtime' => $this->showtime,
            'clientName' => $this->clientName,
            'clientPhone' => $this->clientPhone,
            'clientEmail' => $this->clientEmail,
            'seats' => $this->seats,
            'totalAmount' => $this->totalAmount,
            'snacks' => $this->snacks,
            'discountApplied' => $this->discountApplied,
            'paymentMethod' => $this->paymentMethod,
            'paymentStatus' => $this->paymentStatus,
            'paymentOid' => $this->paymentOid,
            'paymentRawResponse' => $this->paymentRawResponse,
            'createdAt' => $this->createdAt->format('Y-m-d H:i'),
        ];
    }
}
