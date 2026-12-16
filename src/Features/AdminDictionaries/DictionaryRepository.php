<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

use PDO;

final readonly class DictionaryRepository
{
    public function __construct(private PDO $pdo) {}

    public function allCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, is_active FROM product_categories ORDER BY is_active DESC, name ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function activeCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, is_active FROM product_categories WHERE is_active = 1 ORDER BY name ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function activeCategoriesOrId(int $id): array
    {
        if ($id <= 0) {
            return $this->activeCategories();
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, name, is_active FROM product_categories WHERE is_active = 1 OR id = :id ORDER BY is_active DESC, name ASC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function categoryExistsById(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM product_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function createCategory(string $name): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO product_categories (name, is_active) VALUES (:name, 1)');
        $stmt->execute(['name' => $name]);
    }

    public function updateCategory(int $id, string $name, bool $isActive): void
    {
        $stmt = $this->pdo->prepare('UPDATE product_categories SET name = :name, is_active = :active WHERE id = :id');
        $stmt->execute(['name' => $name, 'active' => $isActive ? 1 : 0, 'id' => $id]);
    }

    public function categoryExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM product_categories WHERE name = :name';
        $params = ['name' => $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public function allUnits(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, symbol, is_active FROM measurement_units ORDER BY is_active DESC, name ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function activeUnits(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, symbol, is_active FROM measurement_units WHERE is_active = 1 ORDER BY name ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function activeUnitsOrId(int $id): array
    {
        if ($id <= 0) {
            return $this->activeUnits();
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, name, symbol, is_active FROM measurement_units WHERE is_active = 1 OR id = :id ORDER BY is_active DESC, name ASC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function unitExistsById(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM measurement_units WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function createUnit(string $name, string $symbol): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO measurement_units (name, symbol, is_active) VALUES (:name, :symbol, 1)');
        $stmt->execute(['name' => $name, 'symbol' => $symbol]);
    }

    public function updateUnit(int $id, string $name, string $symbol, bool $isActive): void
    {
        $stmt = $this->pdo->prepare('UPDATE measurement_units SET name = :name, symbol = :symbol, is_active = :active WHERE id = :id');
        $stmt->execute(['name' => $name, 'symbol' => $symbol, 'active' => $isActive ? 1 : 0, 'id' => $id]);
    }

    public function unitExists(string $name, string $symbol, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM measurement_units WHERE (name = :name OR symbol = :symbol)';
        $params = ['name' => $name, 'symbol' => $symbol];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public function allCleaningSections(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, description, is_required, sort_order, is_active FROM cleaning_sections ORDER BY sort_order ASC, id ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function createCleaningSection(string $name, string $description, bool $isRequired, int $sortOrder): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cleaning_sections (name, description, is_required, sort_order, is_active)
             VALUES (:name, :desc, :req, :sort, 1)'
        );
        $stmt->execute([
            'name' => $name,
            'desc' => $description !== '' ? $description : null,
            'req' => $isRequired ? 1 : 0,
            'sort' => $sortOrder,
        ]);
    }

    public function updateCleaningSection(int $id, string $name, string $description, bool $isRequired, int $sortOrder, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cleaning_sections
             SET name = :name, description = :desc, is_required = :req, sort_order = :sort, is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'desc' => $description !== '' ? $description : null,
            'req' => $isRequired ? 1 : 0,
            'sort' => $sortOrder,
            'active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function allCleaningTasks(): array
    {
        $stmt = $this->pdo->query(
            'SELECT t.id, t.section_id, t.name, t.is_periodic, t.sort_order, t.is_active, s.name AS section_name
             FROM cleaning_tasks t
             INNER JOIN cleaning_sections s ON s.id = t.section_id
             ORDER BY s.sort_order ASC, t.sort_order ASC, t.id ASC'
        );
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function taskExistsById(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM cleaning_tasks WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function createCleaningTask(int $sectionId, string $name, bool $isPeriodic, int $sortOrder): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cleaning_tasks (section_id, name, is_periodic, sort_order, is_active)
             VALUES (:section_id, :name, :periodic, :sort, 1)'
        );
        $stmt->execute([
            'section_id' => $sectionId,
            'name' => $name,
            'periodic' => $isPeriodic ? 1 : 0,
            'sort' => $sortOrder,
        ]);
    }

    public function updateCleaningTask(int $id, int $sectionId, string $name, bool $isPeriodic, int $sortOrder, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cleaning_tasks
             SET section_id = :section_id, name = :name, is_periodic = :periodic, sort_order = :sort, is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            'section_id' => $sectionId,
            'name' => $name,
            'periodic' => $isPeriodic ? 1 : 0,
            'sort' => $sortOrder,
            'active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function sectionExistsById(int $sectionId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM cleaning_sections WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $sectionId]);
        return $stmt->fetch() !== false;
    }

    public function cleaningTaskExists(int $sectionId, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM cleaning_tasks WHERE section_id = :section_id AND name = :name';
        $params = ['section_id' => $sectionId, 'name' => $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public function cleaningSectionExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM cleaning_sections WHERE name = :name';
        $params = ['name' => $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }
}
