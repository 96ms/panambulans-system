<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

use PDOException;

final readonly class DictionaryHandler
{
    private const int MAX_SORT_ORDER = 999999;

    public function __construct(private DictionaryRepository $repository) {}

    public function createCategory(CategoryInput $input): array
    {
        $errors = $this->validateCategory($input->name, null);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->createCategory($input->name);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Taka kategoria już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function updateCategory(int $id, CategoryInput $input): array
    {
        if (!$this->repository->categoryExistsById($id)) {
            return ['Nie znaleziono wybranej kategorii.'];
        }

        $errors = $this->validateCategory($input->name, $id);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->updateCategory($id, $input->name, $input->isActive);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Taka kategoria już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function createUnit(UnitInput $input): array
    {
        $errors = $this->validateUnit($input->name, $input->symbol, null);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->createUnit($input->name, $input->symbol);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Jednostka o takiej nazwie lub symbolu już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function updateUnit(int $id, UnitInput $input): array
    {
        if (!$this->repository->unitExistsById($id)) {
            return ['Nie znaleziono wybranej jednostki miary.'];
        }

        $errors = $this->validateUnit($input->name, $input->symbol, $id);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->updateUnit($id, $input->name, $input->symbol, $input->isActive);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Jednostka o takiej nazwie lub symbolu już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function createSection(SectionInput $input): array
    {
        $errors = $this->validateSection($input->name, $input->description, null);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->createCleaningSection(
                $input->name,
                $input->description,
                $input->isRequired,
                $this->clampSortOrder($input->sortOrder)
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Sekcja o takiej nazwie już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function updateSection(int $id, SectionInput $input): array
    {
        if (!$this->repository->sectionExistsById($id)) {
            return ['Nie znaleziono wybranej sekcji.'];
        }

        $errors = $this->validateSection($input->name, $input->description, $id);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->updateCleaningSection(
                $id,
                $input->name,
                $input->description,
                $input->isRequired,
                $this->clampSortOrder($input->sortOrder),
                $input->isActive
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Sekcja o takiej nazwie już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function createTask(TaskInput $input): array
    {
        $errors = $this->validateTask($input->sectionId, $input->name, null);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->createCleaningTask(
                $input->sectionId,
                $input->name,
                $input->isPeriodic,
                $this->clampSortOrder($input->sortOrder)
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Taka czynność już istnieje w wybranej sekcji.'];
            }
            throw $exception;
        }

        return [];
    }

    public function updateTask(int $id, TaskInput $input): array
    {
        if (!$this->repository->taskExistsById($id)) {
            return ['Nie znaleziono wybranej czynności.'];
        }

        $errors = $this->validateTask($input->sectionId, $input->name, $id);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->updateCleaningTask(
                $id,
                $input->sectionId,
                $input->name,
                $input->isPeriodic,
                $this->clampSortOrder($input->sortOrder),
                $input->isActive
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Taka czynność już istnieje w wybranej sekcji.'];
            }
            throw $exception;
        }

        return [];
    }

    private function clampSortOrder(int $sortOrder): int
    {
        return min(self::MAX_SORT_ORDER, max(1, $sortOrder));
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

    private function validateSection(string $name, string $description, ?int $excludeId): array
    {
        $len = mb_strlen($name, 'UTF-8');
        if ($len < 2 || $len > 120) {
            return ['Nazwa sekcji musi mieć od 2 do 120 znaków.'];
        }
        if (mb_strlen($description, 'UTF-8') > 500) {
            return ['Opis sekcji może mieć maksymalnie 500 znaków.'];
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
