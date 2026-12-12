<?php

namespace App\Services;

use App\Repositories\CustomerRepository;
use App\Repositories\TransactionRepository;
use InvalidArgumentException;

class CustomerService
{
    private CustomerRepository $customerRepo;
    private TransactionRepository $transactionRepo;

    public function __construct(
        ?CustomerRepository $customerRepo = null,
        ?TransactionRepository $transactionRepo = null
    ) {
        $this->customerRepo = $customerRepo ?? new CustomerRepository();
        $this->transactionRepo = $transactionRepo ?? new TransactionRepository();
    }

    public function getCustomer(int $id): ?array
    {
        return $this->customerRepo->findById($id);
    }

    public function listCustomers(array $params = []): array
    {
        return $this->customerRepo->listAll($params);
    }

    public function searchCustomers(string $query, int $limit = 10): array
    {
        return $this->customerRepo->search($query, $limit);
    }

    public function getCustomerDetailsWithHistory(int $customerId, array $historyParams = []): ?array
    {
        $customer = $this->customerRepo->findById($customerId);
        if (!$customer) {
            return null;
        }

        $historyParams['customer_id'] = $customerId;
        $historyParams['per_page'] = $historyParams['per_page'] ?? 10;
        $transactions = $this->transactionRepo->listAll($historyParams);

        return [
            'customer'     => $customer,
            'transactions' => $transactions,
        ];
    }

    public function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        // Name
        $name = trim($data['name'] ?? '');
        if ($name === '') {
            $errors['name'] = 'Customer name is required.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'Name must be between 2 and 150 characters.';
        }

        // Phone
        $phone = trim($data['phone'] ?? '');
        if ($phone === '') {
            $errors['phone'] = 'Phone number is required.';
        } else {
            // Remove common formatting characters
            $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
            if (strlen($cleanPhone) < 7 || strlen($cleanPhone) > 20) {
                $errors['phone'] = 'Please enter a valid phone number (7-20 digits).';
            } else {
                $existing = $this->customerRepo->findByPhone($phone, $excludeId);
                if ($existing) {
                    $errors['phone'] = "A customer with phone '{$phone}' already exists ({$existing['name']}).";
                }
            }
        }

        // Email (Optional)
        $email = trim($data['email'] ?? '');
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Please enter a valid email address.';
            } else {
                $existingEmail = $this->customerRepo->findByEmail($email, $excludeId);
                if ($existingEmail) {
                    $errors['email'] = "A customer with email '{$email}' already exists ({$existingEmail['name']}).";
                }
            }
        }

        return $errors;
    }

    public function createCustomer(array $data): array
    {
        $errors = $this->validate($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $id = $this->customerRepo->create([
            'name'      => trim($data['name']),
            'phone'     => trim($data['phone']),
            'email'     => !empty($data['email']) ? trim($data['email']) : null,
            'address'   => !empty($data['address']) ? trim($data['address']) : null,
            'notes'     => !empty($data['notes']) ? trim($data['notes']) : null,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);

        return ['success' => true, 'id' => $id, 'message' => 'Customer created successfully.'];
    }

    public function updateCustomer(int $id, array $data): array
    {
        $existing = $this->customerRepo->findById($id);
        if (!$existing) {
            return ['success' => false, 'errors' => ['general' => 'Customer not found.']];
        }

        $errors = $this->validate($data, $id);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->customerRepo->update($id, [
            'name'      => trim($data['name']),
            'phone'     => trim($data['phone']),
            'email'     => !empty($data['email']) ? trim($data['email']) : null,
            'address'   => !empty($data['address']) ? trim($data['address']) : null,
            'notes'     => !empty($data['notes']) ? trim($data['notes']) : null,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);

        return ['success' => true, 'id' => $id, 'message' => 'Customer updated successfully.'];
    }

    public function deleteCustomer(int $id): array
    {
        $customer = $this->customerRepo->findById($id);
        if (!$customer) {
            return ['success' => false, 'message' => 'Customer not found.'];
        }

        // Always soft-delete so transaction histories are preserved safely
        $this->customerRepo->softDelete($id);
        return [
            'success' => true,
            'message' => "Customer '{$customer['name']}' has been deactivated. Historical records and transactions remain intact."
        ];
    }
}
