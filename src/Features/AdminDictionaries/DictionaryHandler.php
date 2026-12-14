<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

final readonly class DictionaryHandler
{
    public function __construct(private DictionaryRepository $repository) {}

    public function createCategory(CategoryInput $input): array
    {
        $errors = $this->validateCategory($input->name, null);
        if ($errors === []) {
            $this->repository->createCategory($input->name);
        }
        return $errors;
    }

    public function updateCategory(int $id, CategoryInput $input): array
    {
        $errors = $this->validateCategory($input->name, $id);
        if ($errors === []) {
            $this->repository->updateCategory($id, $input->name, $input->isActive);
        }
        return $errors;
    }

    public function createUnit(UnitInput $input): array
    {
        $errors = $this->validateUnit($input->name, $input->symbol, null);
        if ($errors === []) {
            $this->repository->createUnit($input->name, $input->symbol);
        }
        return $errors;
    }

    public function updateUnit(int $id, UnitInput $input): array
    {
        $errors = $this->validateUnit($input->name, $input->symbol, $id);
        if ($errors === []) {
            $this->repository->updateUnit($id, $input->name, $input->symbol, $input->isActive);
        }
        return $errors;
    }

    public function createSection(SectionInput $input): array
    {
        $errors = $this->validateSection($input->name, null);
        if ($errors === []) {
            $this->repository->createCleaningSection($input->name, $input->description, $input->isRequired, max(1, $input->sortOrder));
        }
        return $errors;
    }

    public function updateSection(int $id, SectionInput $input): array
    {
        $errors = $this->validateSection($input->name, $id);
        if ($errors === []) {
            $this->repository->updateCleaningSection($id, $input->name, $input->description, $input->isRequired, max(1, $input->sortOrder), $input->isActive);
        }
        return $errors;
    }

    public function createTask(TaskInput $input): array
    {
        $errors = $this->validateTask($input->sectionId, $input->name, null);
        if ($errors === []) {
            $this->repository->createCleaningTask($input->sectionId, $input->name, $input->isPeriodic, max(1, $input->sortOrder));
        }
        return $errors;
    }

    public function updateTask(int $id, TaskInput $input): array
    {
        $errors = $this->validateTask($input->sectionId, $input->name, $id);
        if ($errors === []) {
            $this->repository->updateCleaningTask($id, $input->sectionId, $input->name, $input->isPeriodic, max(1, $input->sortOrder), $input->isActive);
        }
        return $errors;
    }

    private function validateCategory(string $name, ?int $excludeId): array
    {
        $len = mb_strlen($name, 'UTF-8');
        if ($len < 2 || $len > 100) {
            return ['Nazwa kategorii musi mieć od 2 do 100 znaków.'];
        }
        return $this->repository->categoryExists($name, $excludeId) ? ['Taka kategoria już istnieje.'] : [];
    }

    private function validateUnit(string $name, string $symbol, ?int $excludeId): array
    {
        $nameLen = mb_strlen($name, 'UTF-8');
        $symLen = mb_strlen($symbol, 'UTF-8');
        if ($nameLen < 2 || $nameLen > 50 || $symLen < 1 || $symLen > 20) {
            return ['Podaj poprawną nazwę jednostki (2-50 znaków) i symbol (1-20 znaków).'];
        }
        return $this->repository->unitExists($name, $symbol, $excludeId) ? ['Jednostka o takiej nazwie lub symbolu już istnieje.'] : [];
    }

    private function validateSection(string $name, ?int $excludeId): array
    {
        $len = mb_strlen($name, 'UTF-8');
        if ($len < 2 || $len > 120) {
            return ['Nazwa sekcji musi mieć od 2 do 120 znaków.'];
        }
        return $this->repository->cleaningSectionExists($name, $excludeId) ? ['Sekcja o takiej nazwie już istnieje.'] : [];
    }

    private function validateTask(int $sectionId, string $name, ?int $excludeId): array
    {
        $len = mb_strlen($name, 'UTF-8');
        if (!$this->repository->sectionExistsById($sectionId) || $len < 2 || $len > 255) {
            return ['Wybierz sekcję i podaj nazwę czynności (2-255 znaków).'];
        }
        return $this->repository->cleaningTaskExists($sectionId, $name, $excludeId) ? ['Taka czynność już istnieje w wybranej sekcji.'] : [];
    }
}
