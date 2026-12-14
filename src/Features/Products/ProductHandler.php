<?php

declare(strict_types=1);

namespace App\Features\Products;

use App\Shared\Config\AppConfig;
use App\Shared\Value\Cast;

final readonly class ProductHandler
{
    public function __construct(
        private ProductRepository $products,
        private AppConfig $config,
    ) {}

    public function create(ProductInput $input): array
    {
        $errors = $this->validate($input, null);
        if ($errors !== []) {
            return $errors;
        }

        $this->products->create($input->name, $input->categoryId, $input->unitId, $input->description, $input->isActive);
        return [];
    }

    public function update(int $id, ProductInput $input): array
    {
        $existing = $this->products->findById($id);
        if ($existing === null) {
            return ['Nie znaleziono produktu.'];
        }

        $errors = $this->validate($input, $existing);
        if ($errors !== []) {
            return $errors;
        }

        $this->products->update($id, $input->name, $input->categoryId, $input->unitId, $input->description, $input->isActive);
        return [];
    }

    private function validate(ProductInput $input, ?array $existing): array
    {
        $errors = [];
        $nameLen = mb_strlen($input->name, 'UTF-8');
        if ($nameLen < 2 || $nameLen > 180) {
            $errors[] = 'Nazwa produktu musi mieć od 2 do 180 znaków.';
        }
        if (mb_strlen($input->description, 'UTF-8') > $this->config->longTextMaxLength) {
            $errors[] = sprintf('Opis może mieć maksymalnie %d znaków.', $this->config->longTextMaxLength);
        }

        $sameCat = $existing !== null && Cast::int($existing['category_id'] ?? 0) === $input->categoryId;
        if (!$sameCat && !$this->products->activeCategoryExists($input->categoryId)) {
            $errors[] = 'Wybierz aktywną kategorię produktu.';
        }

        $sameUnit = $existing !== null && Cast::int($existing['unit_id'] ?? 0) === $input->unitId;
        if (!$sameUnit && !$this->products->activeUnitExists($input->unitId)) {
            $errors[] = 'Wybierz aktywną jednostkę miary.';
        }

        return $errors;
    }
}
