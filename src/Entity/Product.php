<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $productName = null;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ProductCategory $category = null;

    /**
     * @var Collection<int, Stock>
     */
    #[ORM\OneToMany(targetEntity: Stock::class, mappedBy: 'product')]
    private Collection $stocks;

    /**
     * @var Collection<int, DishProduct>
     */
    #[ORM\OneToMany(targetEntity: DishProduct::class, mappedBy: 'product', orphanRemoval: true)]
    private Collection $dishProducts;

    public function __construct()
    {
        $this->stocks = new ArrayCollection();
        $this->dishProducts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductName(): ?string
    {
        return $this->productName;
    }

    public function setProductName(string $productName): static
    {
        $this->productName = $productName;

        return $this;
    }

    public function getCategory(): ?ProductCategory
    {
        return $this->category;
    }

    public function setCategory(?ProductCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, Stock>
     */
    public function getStocks(): Collection
    {
        return $this->stocks;
    }

    public function addStock(Stock $stock): static
    {
        if (!$this->stocks->contains($stock)) {
            $this->stocks->add($stock);
            $stock->setProduct($this);
        }

        return $this;
    }

    public function removeStock(Stock $stock): static
    {
        if ($this->stocks->removeElement($stock)) {
            // set the owning side to null (unless already changed)
            if ($stock->getProduct() === $this) {
                $stock->setProduct(null);
            }
        }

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
            $dishProduct->setProduct($this);
        }

        return $this;
    }

    public function removeDishProduct(DishProduct $dishProduct): static
    {
        if ($this->dishProducts->removeElement($dishProduct)) {
            // set the owning side to null (unless already changed)
            if ($dishProduct->getProduct() === $this) {
                $dishProduct->setProduct(null);
            }
        }

        return $this;
    }
    public function getStockForRestaurant(Restaurant $restaurant): ?Stock
    {
        foreach ($this->stocks as $stock) {
            if ($stock->getRestaurant() === $restaurant) {
                return $stock;
            }
        }
        return null;
    }
}
