-- =====================================================================
-- Customer & Sales Management System (CSMS)
-- Database Seed Data for Development & Demonstration
-- Uses dynamic relative dates (CURDATE()) so reports and dashboard
-- always display active, realistic data relative to the current date.
-- =====================================================================

USE `customer_sales_db`;

-- ---------------------------------------------------------------------
-- Users: 1 Admin, 1 Staff
-- Default credentials:
-- Admin: admin@example.com / Admin@123456
-- Staff: staff@example.com / Staff@123456
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `last_login_at`, `created_at`) VALUES
(1, 'Vishal Sharma', 'admin@example.com', '$2y$10$MzzQrEdxqj3neCZfMl9H9esrEJqW4xNhvPcLqHWvePmfugZWDkpWm', 'admin', 1, NOW(), NOW()),
(2, 'Priya Patel', 'staff@example.com', '$2y$10$MzzQrEdxqj3neCZfMl9H9esrEJqW4xNhvPcLqHWvePmfugZWDkpWm', 'staff', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- ---------------------------------------------------------------------
-- Customers
-- ---------------------------------------------------------------------
INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `address`, `notes`, `is_active`, `created_at`) VALUES
(1, 'Aarav Mehta', '+91 98201 12345', 'aarav.mehta@nexuscorp.in', 'Nariman Point, Mumbai', 'Key account. Corporate retainer client.', 1, DATE_SUB(NOW(), INTERVAL 90 DAY)),
(2, 'Rohit Verma', '+91 98112 54321', 'rohit.verma@apextech.io', 'Cyber City, Gurugram', 'Prefers UPI or Bank Transfer payments.', 1, DATE_SUB(NOW(), INTERVAL 75 DAY)),
(3, 'Ananya Sen', '+91 98450 67890', 'ananya.sen@zenithdesign.com', 'Indiranagar, Bengaluru', 'Design consultancy agency partner.', 1, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(4, 'Vikram Malhotra', '+91 97234 89012', 'vikram.m@vortexlogistics.com', 'Bopal, Ahmedabad', 'Logistics fleet owner. Fast payer.', 1, DATE_SUB(NOW(), INTERVAL 45 DAY)),
(5, 'Neha Kulkarni', '+91 99220 34567', 'neha.k@solarpulse.co', 'Shivajinagar, Pune', 'Clean energy enterprise client.', 1, DATE_SUB(NOW(), INTERVAL 35 DAY)),
(6, 'Kabir Nair', '+91 98471 23456', 'kabir@keralaspices.net', 'Panampilly Nagar, Kochi', 'E-commerce merchant.', 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(7, 'Tanvi Choudhury', '+91 94350 98765', 'tanvi.c@himalayancrafts.org', 'GS Road, Guwahati', 'Artisan handicraft exporter.', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(8, 'Aditya Rao', '+91 99887 11223', 'aditya.rao@hyderabadbiotech.com', 'HITEC City, Hyderabad', 'Pharma software contracts.', 1, DATE_SUB(NOW(), INTERVAL 5 DAY))
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- ---------------------------------------------------------------------
-- Transactions & Associated Payments
-- ---------------------------------------------------------------------
-- Clear existing demo transactions to ensure clean seeding if re-run
DELETE FROM `payments` WHERE `transaction_id` <= 30;
DELETE FROM `transactions` WHERE `id` <= 30;

-- 1. Today's transactions
INSERT INTO `transactions` (`id`, `invoice_no`, `customer_id`, `created_by`, `transaction_date`, `product_service`, `quantity`, `unit_price`, `sales_amount`, `cost_amount`, `profit_amount`, `paid_amount`, `payment_status`, `payment_method`, `notes`, `created_at`) VALUES
(1, 'INV-2026-001', 1, 1, CURDATE(), 'Enterprise Cloud Migration & Support', 1.00, 45000.00, 45000.00, 15000.00, 30000.00, 45000.00, 'Paid', 'Bank Transfer', 'Quarterly cloud maintenance package completed.', NOW()),
(2, 'INV-2026-002', 2, 1, CURDATE(), 'Full-Stack Web Portal Development', 1.00, 68000.00, 68000.00, 22000.00, 46000.00, 34000.00, 'Partial', 'UPI', 'Phase 1 delivered. 50% advance received, balance upon UAT.', NOW()),
(3, 'INV-2026-003', 3, 2, CURDATE(), 'Brand Identity & Design System', 1.00, 28000.00, 28000.00, 8000.00, 20000.00, 0.00, 'Pending', 'Card', 'Invoice sent. Net 15 days payment terms.', NOW());

-- 2. Yesterday / This Week transactions
INSERT INTO `transactions` (`id`, `invoice_no`, `customer_id`, `created_by`, `transaction_date`, `product_service`, `quantity`, `unit_price`, `sales_amount`, `cost_amount`, `profit_amount`, `paid_amount`, `payment_status`, `payment_method`, `notes`, `created_at`) VALUES
(4, 'INV-2026-004', 4, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Fleet Tracking Mobile App Maintenance', 2.00, 18000.00, 36000.00, 11000.00, 25000.00, 36000.00, 'Paid', 'UPI', 'Monthly retainer paid via PhonePe business.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 'INV-2026-005', 5, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Technical SEO & Speed Optimization Audit', 1.00, 19500.00, 19500.00, 4500.00, 15000.00, 19500.00, 'Paid', 'Card', 'Completed Core Web Vitals optimization.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 'INV-2026-006', 6, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'WooCommerce Custom Plugin Development', 1.00, 32000.00, 32000.00, 10000.00, 22000.00, 16000.00, 'Partial', 'Bank Transfer', 'First milestone completed and settled.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 'INV-2026-007', 7, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Product Photography & Cataloging', 5.00, 4000.00, 20000.00, 7000.00, 13000.00, 20000.00, 'Paid', 'Cash', 'Studio session fee paid in cash on delivery.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8, 'INV-2026-008', 8, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'ERP Database Tuning & Security Hardening', 1.00, 52000.00, 52000.00, 16000.00, 36000.00, 0.00, 'Pending', 'Bank Transfer', 'Awaiting corporate purchase order signoff.', DATE_SUB(NOW(), INTERVAL 5 DAY));

-- 3. This Month (earlier weeks)
INSERT INTO `transactions` (`id`, `invoice_no`, `customer_id`, `created_by`, `transaction_date`, `product_service`, `quantity`, `unit_price`, `sales_amount`, `cost_amount`, `profit_amount`, `paid_amount`, `payment_status`, `payment_method`, `notes`, `created_at`) VALUES
(9, 'INV-2026-009', 1, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'API Gateway Integration', 1.00, 42000.00, 42000.00, 12000.00, 30000.00, 42000.00, 'Paid', 'Bank Transfer', 'Production rollout verified.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(10, 'INV-2026-010', 2, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Server Infrastructure Setup', 1.00, 38000.00, 38000.00, 14000.00, 24000.00, 38000.00, 'Paid', 'UPI', 'Dedicated server setup in Mumbai DC.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(11, 'INV-2026-011', 3, 1, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'Social Media Graphic Templates Suite', 10.00, 1800.00, 18000.00, 4000.00, 14000.00, 18000.00, 'Paid', 'Card', 'Delivered Figma master files.', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(12, 'INV-2026-012', 4, 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Telematics Data Pipeline Scripting', 1.00, 48000.00, 48000.00, 15000.00, 33000.00, 24000.00, 'Partial', 'Bank Transfer', '50% progress milestone disbursed.', DATE_SUB(NOW(), INTERVAL 20 DAY));

-- 4. Past Months (within last 6 months)
INSERT INTO `transactions` (`id`, `invoice_no`, `customer_id`, `created_by`, `transaction_date`, `product_service`, `quantity`, `unit_price`, `sales_amount`, `cost_amount`, `profit_amount`, `paid_amount`, `payment_status`, `payment_method`, `notes`, `created_at`) VALUES
(13, 'INV-2026-013', 5, 1, DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'Solar Yield Monitoring Dashboard', 1.00, 85000.00, 85000.00, 25000.00, 60000.00, 85000.00, 'Paid', 'Bank Transfer', 'Custom analytics dashboard with IoT feeds.', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(14, 'INV-2026-014', 6, 2, DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'Spice Store E-commerce Revamp', 1.00, 62000.00, 62000.00, 20000.00, 42000.00, 62000.00, 'Paid', 'UPI', 'Integrated Razorpay payment gateway.', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(15, 'INV-2026-015', 7, 1, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'Global Export Website Setup', 1.00, 55000.00, 55000.00, 17000.00, 38000.00, 55000.00, 'Paid', 'Bank Transfer', 'Multi-currency checkout enabled.', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(16, 'INV-2026-016', 8, 2, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'Clinical Trials Data Management Tool', 1.00, 120000.00, 120000.00, 35000.00, 85000.00, 120000.00, 'Paid', 'Bank Transfer', 'Enterprise license and SLA agreement.', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(17, 'INV-2026-017', 1, 1, DATE_SUB(CURDATE(), INTERVAL 90 DAY), 'Annual Maintenance Contract Renewal', 1.00, 72000.00, 72000.00, 18000.00, 54000.00, 72000.00, 'Paid', 'Bank Transfer', 'Coverage for all internal web services.', DATE_SUB(NOW(), INTERVAL 90 DAY)),
(18, 'INV-2026-018', 2, 2, DATE_SUB(CURDATE(), INTERVAL 110 DAY), 'Automated CI/CD Pipeline Configuration', 1.00, 35000.00, 35000.00, 10000.00, 25000.00, 35000.00, 'Paid', 'UPI', 'Docker and GitHub actions automation.', DATE_SUB(NOW(), INTERVAL 110 DAY)),
(19, 'INV-2026-019', 3, 1, DATE_SUB(CURDATE(), INTERVAL 135 DAY), 'UI Styleguide & Component Library', 1.00, 44000.00, 44000.00, 13000.00, 31000.00, 44000.00, 'Paid', 'Card', 'Delivered React & CSS token system.', DATE_SUB(NOW(), INTERVAL 135 DAY)),
(20, 'INV-2026-020', 4, 2, DATE_SUB(CURDATE(), INTERVAL 160 DAY), 'GPS Fleet Dispatch Microservice', 1.00, 58000.00, 58000.00, 19000.00, 39000.00, 58000.00, 'Paid', 'Bank Transfer', 'High-throughput route calculator service.', DATE_SUB(NOW(), INTERVAL 160 DAY));

-- ---------------------------------------------------------------------
-- Payment Records matching Paid & Partial transactions
-- ---------------------------------------------------------------------
INSERT INTO `payments` (`transaction_id`, `amount`, `payment_date`, `payment_method`, `reference_no`, `notes`) VALUES
(1, 45000.00, CURDATE(), 'Bank Transfer', 'NEFT-NX882910', 'Full payment for invoice INV-2026-001'),
(2, 34000.00, CURDATE(), 'UPI', 'UPI-9811254321@paytm', 'Advance 50% for INV-2026-002'),
(4, 36000.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'UPI', 'UPI-PHONPE-48291', 'Full payment for INV-2026-004'),
(5, 19500.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Card', 'TXN-CARD-99120', 'Card swipe online checkout'),
(6, 16000.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Bank Transfer', 'IMPS-KERALA-331', 'Milestone 1 payment for INV-2026-006'),
(7, 20000.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Cash', 'CASH-REC-007', 'Handed over in studio office'),
(9, 42000.00, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Bank Transfer', 'NEFT-NX77123', 'Settled on delivery'),
(10, 38000.00, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'UPI', 'UPI-GPAY-7729', 'Full payment received'),
(11, 18000.00, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'Card', 'STRIPE-CH-5512', 'Payment gateway charge'),
(12, 24000.00, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Bank Transfer', 'RTGS-VORTEX-11', 'Partial payment milestone 1'),
(13, 85000.00, DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'Bank Transfer', 'RTGS-SOLAR-09', 'Full contract settlement'),
(14, 62000.00, DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'UPI', 'UPI-SPICE-881', 'Razorpay settlement to bank'),
(15, 55000.00, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'Bank Transfer', 'SWIFT-EXPO-22', 'International wire transfer received'),
(16, 120000.00, DATE_SUB(CURDATE(), INTERVAL 75 DAY), 'Bank Transfer', 'RTGS-BIO-4412', 'Corporate wire transfer'),
(17, 72000.00, DATE_SUB(CURDATE(), INTERVAL 90 DAY), 'Bank Transfer', 'NEFT-NEXUS-55', 'Annual AMC renewal fee'),
(18, 35000.00, DATE_SUB(CURDATE(), INTERVAL 110 DAY), 'UPI', 'UPI-VERMA-992', 'Settled via UPI'),
(19, 44000.00, DATE_SUB(CURDATE(), INTERVAL 135 DAY), 'Card', 'CC-ZENITH-003', 'Corporate card online payment'),
(20, 58000.00, DATE_SUB(CURDATE(), INTERVAL 160 DAY), 'Bank Transfer', 'NEFT-VORTEX-88', 'Disbursed in full');

-- Initial audit log entries
INSERT INTO `audit_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`) VALUES
(1, 'database_seeded', 'system', NULL, 'Demo dataset populated with customers and historical sales records.', '127.0.0.1');
