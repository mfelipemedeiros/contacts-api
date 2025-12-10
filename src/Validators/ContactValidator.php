<?php

namespace App\Validators;

class ContactValidator
{
    private array $errors = [];

    public function validate(array $data, bool $isUpdate = false): bool
    {
        $this->errors = [];

        if (!$isUpdate || isset($data['name'])) {
            $this->validateName($data['name'] ?? null);
        }

        if (!$isUpdate || isset($data['email'])) {
            $this->validateEmail($data['email'] ?? null);
        }

        if (isset($data['phones'])) {
            $this->validatePhones($data['phones']);
        } elseif (!$isUpdate) {
            $this->errors['phones'] = 'At least one phone number is required';
        }

        return empty($this->errors);
    }

    private function validateName(?string $name): void
    {
        if (empty($name)) {
            $this->errors['name'] = 'Name is required';
        } elseif (strlen($name) > 255) {
            $this->errors['name'] = 'Name must be less than 255 characters';
        }
    }

    private function validateEmail(?string $email): void
    {
        if (empty($email)) {
            $this->errors['email'] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = 'Invalid email format';
        }
    }

    private function validatePhones($phones): void
    {
        if (!is_array($phones) || empty($phones)) {
            $this->errors['phones'] = 'At least one phone number is required';
            return;
        }

        foreach ($phones as $index => $phone) {
            if (empty($phone) || !preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {
                $this->errors["phones.{$index}"] = "Invalid phone number format";
            }
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
