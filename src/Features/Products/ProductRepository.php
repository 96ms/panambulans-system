<?php

declare(strict_types=1);

namespace App\Features\Products;

use App\Shared\Config\ProductStatusFilter;
use PDO;

final readonly class ProductRepository
{
    public function __construct(private PDO $pdo) {}

    public function search(string $query, int $categoryId, ProductStatusFilter $status, int $page, int $perPage): array
    {
        $conditions = [];
        $params = [];

        if ($query !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query);
            $conditions[] = "(p.name LIKE :q_name ESCAPE '!' OR p.description LIKE :q_desc ESCAPE '!')";
            $like = '%' . $escaped . '%';
            $params['q_name'] = $like;
            $params['q_desc'] = $like;
        }

        if ($categoryId > 0) {
            $conditions[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($status === ProductStatusFilter::Active) {
            $conditions[] = 'p.is_active = 1';
        } elseif ($status === ProductStatusFilter::Inactive) {
            $conditions[] = 'p.is_active = 0';
        }

        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products p {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPageSafe = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPageSafe));
        $effectivePage = min(max(1, $page), $totalPages);

        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => 1,
                'totalPages' => 1,
            ];
        }

        $offset = ($effectivePage - 1) * $perPageSafe;
        $sql = "SELECT p.id, p.name, p.description, p.current_stock, p.is_active,
                       c.name AS category_name, u.symbol AS unit_symbol
                FROM products p
                INNER JOIN product_categories c ON c.id = p.category_id
                INNER JOIN measurement_units u ON u.id = p.unit_id
                {$where}
                ORDER BY p.is_active DESC, p.name ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPageSafe, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $effectivePage,
            'totalPages' => $totalPages,
        ];
    }

    public function findActiveProducts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT p.id, p.name, p.current_stock, p.is_active, u.symbol AS unit_symbol
             FROM products p
             INNER JOIN measurement_units u ON u.id = p.unit_id
             WHERE p.is_active = 1
             ORDER BY p.name ASC'
        );

        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findActiveOrId(int $id): array
    {
        if ($id <= 0) {
            return $this->findActiveProducts();
        }

        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.name, p.current_stock, p.is_active, u.symbol AS unit_symbol
             FROM products p
             INNER JOIN measurement_units u ON u.id = p.unit_id
             WHERE p.is_active = 1 OR p.id = :id
             ORDER BY p.is_active DESC, p.name ASC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function findAllForFilter(): array
    {
        $stmt = $this->pdo->query(
            'SELECT p.id, p.name, p.is_active, u.symbol AS unit_symbol
             FROM products p
             INNER JOIN measurement_units u ON u.id = p.unit_id
             ORDER BY p.name ASC'
        );

        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, category_id, unit_id, description, current_stock, is_active
             FROM products WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function activeCategoryExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM product_categories WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function activeUnitExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM measurement_units WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function create(string $name, int $categoryId, int $unitId, ?string $description, bool $isActive): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (name, category_id, unit_id, description, current_stock, is_active)
             VALUES (:name, :category_id, :unit_id, :description, 0.000, :is_active)'
        );
        $stmt->execute([
            'name' => $name,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'description' => ($description !== null && $description !== '') ? $description : null,
            'is_active' => $isActive ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, int $categoryId, int $unitId, ?string $description, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET name = :name, category_id = :category_id, unit_id = :unit_id, description = :description, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'description' => ($description !== null && $description !== '') ? $description : null,
            'is_active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }
}
