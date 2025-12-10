<?php

namespace App\Controllers;

use App\Models\Contact;
use App\Validators\ContactValidator;

class ContactController
{
    private Contact $model;
    private ContactValidator $validator;

    public function __construct()
    {
        $this->model = new Contact();
        $this->validator = new ContactValidator();
    }

    public function index(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = (int) ($_GET['per_page'] ?? 10);

        $result = $this->model->findAll($page, $perPage);

        $this->jsonResponse($result);
    }

    public function show(int $id): void
    {
        $contact = $this->model->findById($id);

        if (!$contact) {
            $this->jsonResponse(['error' => 'Contact not found'], 404);
            return;
        }

        $this->jsonResponse($contact);
    }

    public function store(): void
    {
        $data = $this->getRequestData();

        if (!$this->validator->validate($data)) {
            $this->jsonResponse(['errors' => $this->validator->getErrors()], 422);
            return;
        }

        if ($this->model->emailExists($data['email'])) {
            $this->jsonResponse(['error' => 'Email already exists'], 409);
            return;
        }

        $contact = $this->model->create($data);

        $this->jsonResponse($contact, 201);
    }

    public function update(int $id): void
    {
        $existingContact = $this->model->findById($id);

        if (!$existingContact) {
            $this->jsonResponse(['error' => 'Contact not found'], 404);
            return;
        }

        $data = $this->getRequestData();

        if (!$this->validator->validate($data, true)) {
            $this->jsonResponse(['errors' => $this->validator->getErrors()], 422);
            return;
        }

        if (isset($data['email']) && $this->model->emailExists($data['email'], $id)) {
            $this->jsonResponse(['error' => 'Email already exists'], 409);
            return;
        }

        $contact = $this->model->update($id, $data);

        $this->jsonResponse($contact);
    }

    public function destroy(int $id): void
    {
        if (!$this->model->findById($id)) {
            $this->jsonResponse(['error' => 'Contact not found'], 404);
            return;
        }

        $this->model->delete($id);

        $this->jsonResponse(['message' => 'Contact deleted successfully']);
    }

    public function deleteField(int $id, string $field): void
    {
        if (!$this->model->findById($id)) {
            $this->jsonResponse(['error' => 'Contact not found'], 404);
            return;
        }

        if (!$this->model->deleteField($id, $field)) {
            $this->jsonResponse(['error' => 'Field cannot be deleted'], 400);
            return;
        }

        $this->jsonResponse(['message' => 'Field deleted successfully']);
    }

    public function deletePhone(int $contactId, int $phoneId): void
    {
        if (!$this->model->findById($contactId)) {
            $this->jsonResponse(['error' => 'Contact not found'], 404);
            return;
        }

        if (!$this->model->deletePhone($contactId, $phoneId)) {
            $this->jsonResponse(['error' => 'Cannot delete phone. Contact must have at least one phone number'], 400);
            return;
        }

        $this->jsonResponse(['message' => 'Phone deleted successfully']);
    }

    private function getRequestData(): array
    {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }

    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
