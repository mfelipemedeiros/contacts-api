<?php

namespace App\Models;

use App\Database\Connection;
use PDO;

class Contact
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    public function findAll(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->query("SELECT COUNT(*) as total FROM contacts");
        $total = $countStmt->fetch()['total'];

        $stmt = $this->db->prepare("
            SELECT * FROM contacts 
            ORDER BY name ASC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $contacts = $stmt->fetchAll();

        foreach ($contacts as &$contact) {
            $contact['phones'] = $this->getPhones($contact['id']);
        }

        return [
            'data' => $contacts,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => (int) $total,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM contacts WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $contact = $stmt->fetch();

        if (!$contact) {
            return null;
        }

        $contact['phones'] = $this->getPhones($id);
        return $contact;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as count FROM contacts WHERE email = :email";
        $params = ['email' => $email];

        if ($excludeId) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch()['count'] > 0;
    }

    public function create(array $data): array
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                INSERT INTO contacts (name, email, address) 
                VALUES (:name, :email, :address)
            ");

            $stmt->execute([
                'name' => $data['name'],
                'email' => $data['email'],
                'address' => $data['address'] ?? null
            ]);

            $contactId = (int) $this->db->lastInsertId();

            $this->savePhones($contactId, $data['phones']);

            $this->db->commit();

            return $this->findById($contactId);
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): ?array
    {
        $this->db->beginTransaction();

        try {
            $fields = [];
            $params = ['id' => $id];

            if (isset($data['name'])) {
                $fields[] = 'name = :name';
                $params['name'] = $data['name'];
            }

            if (isset($data['email'])) {
                $fields[] = 'email = :email';
                $params['email'] = $data['email'];
            }

            if (array_key_exists('address', $data)) {
                $fields[] = 'address = :address';
                $params['address'] = $data['address'];
            }

            if (!empty($fields)) {
                $sql = "UPDATE contacts SET " . implode(', ', $fields) . " WHERE id = :id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }

            if (isset($data['phones'])) {
                $this->deletePhones($id);
                $this->savePhones($id, $data['phones']);
            }

            $this->db->commit();

            return $this->findById($id);
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM contacts WHERE id = :id");
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function deleteField(int $id, string $field): bool
    {
        $allowedFields = ['address'];

        if (!in_array($field, $allowedFields)) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE contacts SET {$field} = NULL WHERE id = :id");
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function deletePhone(int $contactId, int $phoneId): bool
    {
        $countStmt = $this->db->prepare("SELECT COUNT(*) as count FROM phones WHERE contact_id = :contact_id");
        $countStmt->execute(['contact_id' => $contactId]);

        if ($countStmt->fetch()['count'] <= 1) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM phones WHERE id = :id AND contact_id = :contact_id");
        $stmt->execute(['id' => $phoneId, 'contact_id' => $contactId]);

        return $stmt->rowCount() > 0;
    }

    private function getPhones(int $contactId): array
    {
        $stmt = $this->db->prepare("SELECT id, phone_number FROM phones WHERE contact_id = :contact_id");
        $stmt->execute(['contact_id' => $contactId]);

        return $stmt->fetchAll();
    }

    private function savePhones(int $contactId, array $phones): void
    {
        $stmt = $this->db->prepare("INSERT INTO phones (contact_id, phone_number) VALUES (:contact_id, :phone_number)");

        foreach ($phones as $phone) {
            $stmt->execute([
                'contact_id' => $contactId,
                'phone_number' => $phone
            ]);
        }
    }

    private function deletePhones(int $contactId): void
    {
        $stmt = $this->db->prepare("DELETE FROM phones WHERE contact_id = :contact_id");
        $stmt->execute(['contact_id' => $contactId]);
    }
}
