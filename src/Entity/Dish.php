<?php

namespace App\Entity;

use App\Repository\DishRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DishRepository::class)]
class Dish
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?int $price = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /**
     * @var Collection<int, OrderItem>
     */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'dish')]
    private Collection $orderItems;

    #[ORM\Column(length: 1)]
    private ?string $category = null;

    #[ORM\ManyToOne(inversedBy: 'dishes')]
    private ?Restaurant $restaurant = null;

    /**
     * @var Collection<int, DishProduct>
     */
    #[ORM\OneToMany(targetEntity: DishProduct::class, mappedBy: 'dish', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $dishProducts;

    public function __construct()
    {
        $this->orderItems = new ArrayCollection();
        $this->dishProducts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): static
    {
        if (!$this->orderItems->contains($orderItem)) {
            $this->orderItems->add($orderItem);
            $orderItem->setDish($this);
        }

        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): static
    {
        if ($this->orderItems->removeElement($orderItem)) {
            // set the owning side to null (unless already changed)
            if ($orderItem->getDish() === $this) {
                $orderItem->setDish(null);
            }
        }

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getRestaurant(): ?Restaurant
    {
        return $this->restaurant;
    }

    public function setRestaurant(?Restaurant $restaurant): static
    {
        $this->restaurant = $restaurant;

        return $this;
    }

    /**
     * @return Collection<int, DishProduct>
     */
    public function getDishProducts(): Collection
    {
        return $this->dishProducts;
    }

    public function addDishProduct(DishProduct $dishProduct): static
    {
        if (!$this->dishProducts->contains($dishProduct)) {
            $this->dishProducts->add($dishProduct);
            $dishProduct->setDish($this);
        }

        return $this;
    }

    public function removeDishProduct(DishProduct $dishProduct): static
    {
        if ($this->dishProducts->removeElement($dishProduct)) {
            // set the owning side to null (unless already changed)
            if ($dishProduct->getDish() === $this) {
                $dishProduct->setDish(null);
            }
        }

        return $this;
    }
    public function hasEnoughStock(Restaurant $restaurant): bool
    {
        foreach ($this->dishProducts as $dishProduct) {
            $stock = $dishProduct->getProduct()->getStockForRestaurant($restaurant);
            if (!$stock || $stock->getQuantity() < $dishProduct->getQuantity()) {
                return false;
            }
        }
        return true;
    }
}
