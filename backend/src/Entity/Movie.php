<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\MovieRepository;

#[ORM\Entity(repositoryClass: MovieRepository::class)]
#[ORM\Table(name: 'movies')]
class Movie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $arabicTitle = null;

    #[ORM\Column(length: 150)]
    private string $genre;

    #[ORM\Column(length: 50)]
    private string $duration;

    #[ORM\Column(length: 20)]
    private string $rating;

    #[ORM\Column(length: 50)]
    private string $ageRating;

    #[ORM\Column(length: 80)]
    private string $format;

    #[ORM\Column]
    private float $price;

    #[ORM\Column(type: 'text')]
    private string $poster;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $backdrop = null;

    #[ORM\Column(length: 550, nullable: true)]
    private ?string $trailerUrl = null;

    #[ORM\Column(type: 'text')]
    private string $synopsis;

    #[ORM\Column(type: 'json')]
    private array $cast = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $director = null;

    #[ORM\Column(type: 'json')]
    private array $dates = [];

    #[ORM\Column(type: 'json')]
    private array $showtimes = [];

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // --- Getters & Setters ---

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getArabicTitle(): ?string { return $this->arabicTitle; }
    public function setArabicTitle(?string $v): self { $this->arabicTitle = $v; return $this; }

    public function getGenre(): string { return $this->genre; }
    public function setGenre(string $v): self { $this->genre = $v; return $this; }

    public function getDuration(): string { return $this->duration; }
    public function setDuration(string $v): self { $this->duration = $v; return $this; }

    public function getRating(): string { return $this->rating; }
    public function setRating(string $v): self { $this->rating = $v; return $this; }

    public function getAgeRating(): string { return $this->ageRating; }
    public function setAgeRating(string $v): self { $this->ageRating = $v; return $this; }

    public function getFormat(): string { return $this->format; }
    public function setFormat(string $v): self { $this->format = $v; return $this; }

    public function getPrice(): float { return $this->price; }
    public function setPrice(float $v): self { $this->price = $v; return $this; }

    public function getPoster(): string { return $this->poster; }
    public function setPoster(string $v): self { $this->poster = $v; return $this; }

    public function getBackdrop(): ?string { return $this->backdrop; }
    public function setBackdrop(?string $v): self { $this->backdrop = $v; return $this; }

    public function getTrailerUrl(): ?string { return $this->trailerUrl; }
    public function setTrailerUrl(?string $v): self { $this->trailerUrl = $v; return $this; }

    public function getSynopsis(): string { return $this->synopsis; }
    public function setSynopsis(string $v): self { $this->synopsis = $v; return $this; }

    public function getCast(): array { return $this->cast; }
    public function setCast(array $v): self { $this->cast = $v; return $this; }

    public function getDirector(): ?string { return $this->director; }
    public function setDirector(?string $v): self { $this->director = $v; return $this; }

    public function getDates(): array { return $this->dates; }
    public function setDates(array $v): self { $this->dates = $v; return $this; }

    public function getShowtimes(): array { return $this->showtimes; }
    public function setShowtimes(array $v): self { $this->showtimes = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'arabicTitle' => $this->arabicTitle,
            'genre' => $this->genre,
            'duration' => $this->duration,
            'rating' => $this->rating,
            'ageRating' => $this->ageRating,
            'format' => $this->format,
            'price' => $this->price,
            'poster' => $this->poster,
            'backdrop' => $this->backdrop,
            'trailerUrl' => $this->trailerUrl,
            'synopsis' => $this->synopsis,
            'cast' => $this->cast,
            'director' => $this->director,
            'dates' => $this->dates,
            'showtimes' => $this->showtimes,
        ];
    }
}
