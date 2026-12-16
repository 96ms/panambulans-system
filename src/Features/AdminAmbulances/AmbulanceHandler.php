<?php

declare(strict_types=1);

namespace App\Features\AdminAmbulances;

use PDOException;

final readonly class AmbulanceHandler
{
    public function __construct(private AmbulanceRepository $repository) {}

    public function create(AmbulanceInput $input): array
    {
        $errors = $this->validate($input, null);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->create($input->code, $input->registrationNumber);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Ambulans o takiej nazwie już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    public function update(int $id, AmbulanceInput $input): array
    {
        if ($this->repository->findById($id) === null) {
            return ['Nie znaleziono ambulansu.'];
        }

        $errors = $this->validate($input, $id);
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->repository->update($id, $input->code, $input->registrationNumber, $input->isActive);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Ambulans o takiej nazwie już istnieje.'];
            }
            throw $exception;
        }

        return [];
    }

    private function validate(AmbulanceInput $input, ?int $excludeId): array
    {
        $errors = [];
        $codeLen = mb_strlen($input->code, 'UTF-8');
        if ($codeLen < 2 || $codeLen > 80) {
            $errors[] = 'Nazwa ambulansu musi mieć od 2 do 80 znaków.';
        }
        if ($input->registrationNumber !== '' && mb_strlen($input->registrationNumber, 'UTF-8') > 32) {
            $errors[] = 'Numer rejestracyjny nie może przekraczać 32 znaków.';
        }
        if ($input->code !== '' && $this->repository->existsCode($input->code, $excludeId)) {
            $errors[] = 'Ambulans o takiej nazwie już istnieje.';
        }
        return $errors;
    }
}
