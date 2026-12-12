<?php

namespace App\Services;

use App\Database;
use App\Repositories\CustomerRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\TransactionRepository;
use Exception;
use InvalidArgumentException;

class TransactionService
{
    private TransactionRepository $transactionRepo;
    private CustomerRepository $customerRepo;
    private PaymentRepository $paymentRepo;

    public function __construct(
        ?TransactionRepository $transactionRepo = null,
        ?CustomerRepository $customerRepo = null,
        ?PaymentRepository $paymentRepo = null
    ) {
        $this->transactionRepo = $transactionRepo ?? new TransactionRepository();
        $this->customerRepo = $customerRepo ?? new CustomerRepository();
        $this->paymentRepo = $paymentRepo ?? new PaymentRepository();
    }

    public function getTransaction(int $id): ?array
    {
        $txn = $this->transactionRepo->findById($id);
        if ($txn) {
            $txn['payments'] = $this->paymentRepo->getByTransactionId($id);
            $txn['remaining_balance'] = max(0.00, (float)$txn['sales_amount'] - (float)$txn['paid_amount']);
        }
        return $txn;
    }

    public function listTransactions(array $params = []): array
    {
        return $this->transactionRepo->listAll($params);
    }

    public function validate(array $data, bool $isInlineCustomer = false): array
    {
        $errors = [];

        // Transaction Date
        $date = trim($data['transaction_date'] ?? '');
        if ($date === '') {
            $errors['transaction_date'] = 'Transaction date is required.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $errors['transaction_date'] = 'Please enter a valid date in YYYY-MM-DD format.';
        }

        // Customer
        if ($isInlineCustomer) {
            $name = trim($data['new_customer_name'] ?? '');
            $phone = trim($data['new_customer_phone'] ?? '');
            if ($name === '') {
                $errors['new_customer_name'] = 'Customer name is required.';
            }
            if ($phone === '') {
                $errors['new_customer_phone'] = 'Customer phone is required.';
            } else {
                $existing = $this->customerRepo->findByPhone($phone);
                if ($existing) {
                    $errors['new_customer_phone'] = "A customer with phone '{$phone}' already exists ({$existing['name']}).";
                }
            }
            $email = trim($data['new_customer_email'] ?? '');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['new_customer_email'] = 'Invalid email address.';
            }
        } else {
            $customerId = (int)($data['customer_id'] ?? 0);
            if ($customerId <= 0) {
                $errors['customer_id'] = 'Please select a customer or create a new one.';
            } else {
                $cust = $this->customerRepo->findById($customerId);
                if (!$cust) {
                    $errors['customer_id'] = 'Selected customer does not exist.';
                }
            }
        }

        // Product / Service
        $product = trim($data['product_service'] ?? '');
        if ($product === '') {
            $errors['product_service'] = 'Product or service description is required.';
        } elseif (mb_strlen($product) > 255) {
            $errors['product_service'] = 'Description cannot exceed 255 characters.';
        }

        // Quantity (DECIMAL(10,2) max 99999999.99)
        $quantity = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_FLOAT);
        if ($quantity === false || $quantity <= 0) {
            $errors['quantity'] = 'Quantity must be a positive number.';
        } elseif ($quantity > 99999999.99) {
            $errors['quantity'] = 'Quantity exceeds the maximum allowed limit.';
        }

        // Sales Amount (DECIMAL(12,2) max 9999999999.99)
        $salesAmount = filter_var($data['sales_amount'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($salesAmount === false || $salesAmount <= 0) {
            $errors['sales_amount'] = 'Sales amount must be greater than zero.';
        } elseif ($salesAmount > 9999999999.99) {
            $errors['sales_amount'] = 'Sales amount exceeds the maximum allowed limit.';
        }

        // Cost Amount (optional, defaults to 0)
        $costInput = ($data['cost_amount'] ?? '') === '' ? 0 : $data['cost_amount'];
        $costAmount = filter_var($costInput, FILTER_VALIDATE_FLOAT);
        if ($costAmount === false || $costAmount < 0) {
            $errors['cost_amount'] = 'Cost amount must be zero or positive.';
        } elseif ($costAmount > 9999999999.99) {
            $errors['cost_amount'] = 'Cost amount exceeds the maximum allowed limit.';
        }

        // Profit calculation validation
        if ($salesAmount !== false && $costAmount !== false) {
            if ($costAmount > $salesAmount) {
                // Warning / allowed as loss, but flag if wanted
            }
        }

        // Payment Status & Paid Amount
        $status = $data['payment_status'] ?? '';
        if (!in_array($status, ['Paid', 'Pending', 'Partial'])) {
            $errors['payment_status'] = 'Invalid payment status selected.';
        }

        $paidInput = ($data['paid_amount'] ?? '') === '' ? 0 : $data['paid_amount'];
        $paidAmount = filter_var($paidInput, FILTER_VALIDATE_FLOAT);
        if ($status === 'Partial') {
            if ($paidAmount === false || $paidAmount <= 0) {
                $errors['paid_amount'] = 'For partial payment, please enter the amount received so far (must be > 0).';
            } elseif ($salesAmount !== false && $paidAmount >= $salesAmount) {
                $errors['paid_amount'] = 'Partial payment amount must be less than the total sales amount. Use status "Paid" if fully settled.';
            }
        }

        // Payment Method
        $method = $data['payment_method'] ?? '';
        if (!in_array($method, ['Cash', 'UPI', 'Card', 'Bank Transfer', 'Other'])) {
            $errors['payment_method'] = 'Please select a valid payment method.';
        }

        return $errors;
    }

    public function createTransaction(array $data, ?int $userId = null): array
    {
        $isInlineCustomer = !empty($data['create_new_customer']);
        $errors = $this->validate($data, $isInlineCustomer);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        Database::beginTransaction();

        try {
            // 1. Resolve Customer ID
            if ($isInlineCustomer) {
                $customerId = $this->customerRepo->create([
                    'name'      => trim($data['new_customer_name']),
                    'phone'     => trim($data['new_customer_phone']),
                    'email'     => !empty($data['new_customer_email']) ? trim($data['new_customer_email']) : null,
                    'address'   => !empty($data['new_customer_address']) ? trim($data['new_customer_address']) : null,
                    'notes'     => !empty($data['new_customer_notes']) ? trim($data['new_customer_notes']) : null,
                    'is_active' => 1,
                ]);
            } else {
                $customerId = (int)$data['customer_id'];
            }

            // 2. Compute financial values
            $salesAmount = round((float)$data['sales_amount'], 2);
            $costAmount = round((float)($data['cost_amount'] ?? 0), 2);
            $quantity = round((float)($data['quantity'] ?? 1), 2);
            $unitPrice = $quantity > 0 ? round($salesAmount / $quantity, 2) : $salesAmount;
            
            // Profit amount: explicit if supplied, else sales - cost
            if (isset($data['profit_amount']) && is_numeric($data['profit_amount']) && trim((string)$data['profit_amount']) !== '') {
                $profitAmount = round((float)$data['profit_amount'], 2);
            } else {
                $profitAmount = round($salesAmount - $costAmount, 2);
            }

            $status = $data['payment_status'];
            if ($status === 'Paid') {
                $paidAmount = $salesAmount;
            } elseif ($status === 'Pending') {
                $paidAmount = 0.00;
            } else {
                $paidAmount = round((float)($data['paid_amount'] ?? 0), 2);
            }

            // 3. Generate Invoice Number
            $invoiceNo = $this->transactionRepo->generateInvoiceNo();

            // 4. Insert Transaction
            $txnId = $this->transactionRepo->create([
                'invoice_no'       => $invoiceNo,
                'customer_id'      => $customerId,
                'created_by'       => $userId,
                'transaction_date' => $data['transaction_date'],
                'product_service'  => trim($data['product_service']),
                'quantity'         => $quantity,
                'unit_price'       => $unitPrice,
                'sales_amount'     => $salesAmount,
                'cost_amount'      => $costAmount,
                'profit_amount'    => $profitAmount,
                'paid_amount'      => $paidAmount,
                'payment_status'   => $status,
                'payment_method'   => $data['payment_method'],
                'notes'            => !empty($data['notes']) ? trim($data['notes']) : null,
            ]);

            // 5. Insert initial payment record if money was collected
            if ($paidAmount > 0) {
                $this->paymentRepo->recordPayment([
                    'transaction_id' => $txnId,
                    'amount'         => $paidAmount,
                    'payment_date'   => $data['transaction_date'],
                    'payment_method' => $data['payment_method'],
                    'reference_no'   => !empty($data['payment_reference']) ? trim($data['payment_reference']) : null,
                    'notes'          => "Initial payment for invoice {$invoiceNo}",
                ]);
            }

            Database::commit();

            return [
                'success'    => true,
                'id'         => $txnId,
                'invoice_no' => $invoiceNo,
                'message'    => "Transaction {$invoiceNo} recorded successfully."
            ];
        } catch (Exception $e) {
            Database::rollBack();
            error_log("Transaction Creation Error: " . $e->getMessage());
            return [
                'success' => false,
                'errors'  => ['general' => 'Failed to save transaction due to a server error. Please try again.']
            ];
        }
    }

    public function updateTransaction(int $id, array $data): array
    {
        $existing = $this->transactionRepo->findById($id);
        if (!$existing) {
            return ['success' => false, 'errors' => ['general' => 'Transaction not found.']];
        }

        $errors = $this->validate($data, false);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $salesAmount = round((float)$data['sales_amount'], 2);
        $costAmount = round((float)($data['cost_amount'] ?? 0), 2);
        $quantity = round((float)($data['quantity'] ?? 1), 2);
        $unitPrice = $quantity > 0 ? round($salesAmount / $quantity, 2) : $salesAmount;

        if (isset($data['profit_amount']) && is_numeric($data['profit_amount']) && trim((string)$data['profit_amount']) !== '') {
            $profitAmount = round((float)$data['profit_amount'], 2);
        } else {
            $profitAmount = round($salesAmount - $costAmount, 2);
        }

        $status = $data['payment_status'];
        if ($status === 'Paid') {
            $paidAmount = $salesAmount;
        } elseif ($status === 'Pending') {
            $paidAmount = 0.00;
        } else {
            $paidAmount = round((float)($data['paid_amount'] ?? 0), 2);
        }

        Database::beginTransaction();

        try {
            $this->transactionRepo->update($id, [
                'customer_id'      => (int)$data['customer_id'],
                'transaction_date' => $data['transaction_date'],
                'product_service'  => trim($data['product_service']),
                'quantity'         => $quantity,
                'unit_price'       => $unitPrice,
                'sales_amount'     => $salesAmount,
                'cost_amount'      => $costAmount,
                'profit_amount'    => $profitAmount,
                'paid_amount'      => $paidAmount,
                'payment_status'   => $status,
                'payment_method'   => $data['payment_method'],
                'notes'            => !empty($data['notes']) ? trim($data['notes']) : null,
            ]);

            Database::commit();

            return ['success' => true, 'id' => $id, 'message' => "Transaction {$existing['invoice_no']} updated successfully."];
        } catch (Exception $e) {
            Database::rollBack();
            error_log("Transaction Update Error: " . $e->getMessage());
            return [
                'success' => false,
                'errors'  => ['general' => 'Failed to update transaction due to a server error. Please try again.']
            ];
        }
    }

    public function archiveTransaction(int $id): array
    {
        $txn = $this->transactionRepo->findById($id);
        if (!$txn) {
            return ['success' => false, 'message' => 'Transaction not found.'];
        }

        $this->transactionRepo->archive($id);
        return [
            'success' => true,
            'message' => "Transaction {$txn['invoice_no']} has been archived."
        ];
    }
}
