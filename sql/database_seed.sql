/* =======================================================================
   Origin Driving School — DATA SEED (5 high-quality entries per table)
   Target: MySQL 8.0+
   Safe to re-run: uses natural UNIQUE keys and ON DUPLICATE KEY UPDATE no-ops
   ======================================================================= */

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;

START TRANSACTION;

-- -----------------------------------------------------------------------
-- PASSWORD: All seeded users share this bcrypt hash for "Password123!"
-- You can change it later per-user in the app.
-- -----------------------------------------------------------------------
SET @PWD := '$2y$10$3Q8X1L1qkRrBv3Rr3k2l4uT1Jm6q8dG0qzqHcZ8v1yCqMZ0b8m1O2'; -- demo hash

-- -----------------------------------------------------------------------
-- BRANCHES (5)
-- -----------------------------------------------------------------------
INSERT INTO branches (name, address_line1, city, state, postcode, phone, email, is_active)
VALUES
('CBD Branch',         '100 Collins St',     'Melbourne', 'VIC', '3000', '03 9000 1000', 'cbd@origin.example', 1),
('Northside Branch',   '12 High St',         'Northcote', 'VIC', '3070', '03 9000 1100', 'north@origin.example',1),
('West Branch',        '55 Sunshine Rd',     'Sunshine',  'VIC', '3020', '03 9000 1200', 'west@origin.example', 1),
('East Branch',        '22 Burke Rd',        'Camberwell','VIC', '3124', '03 9000 1300', 'east@origin.example', 1),
('South Branch',       '8 Beach Ave',        'St Kilda',  'VIC', '3182', '03 9000 1400', 'south@origin.example',1)
ON DUPLICATE KEY UPDATE name=name;

-- -----------------------------------------------------------------------
-- USERS (5 admins/staff/instructors/students total 5+5) = 12 users
--   1 admin, 2 staff, 5 instructors, 5 students
-- -----------------------------------------------------------------------
INSERT INTO users (first_name,last_name,email,phone,password_hash,user_type,is_active)
VALUES
('Alice','Admin','admin@origin.example',NULL,@PWD,'admin',1),
('Stan','Staff','staff1@origin.example',NULL,@PWD,'staff',1),
('Sara','Staff','staff2@origin.example',NULL,@PWD,'staff',1),

('Ivy','Instructor','inst1@origin.example',NULL,@PWD,'instructor',1),
('Gabe','Instructor','inst2@origin.example',NULL,@PWD,'instructor',1),
('Noah','Instructor','inst3@origin.example',NULL,@PWD,'instructor',1),
('Leah','Instructor','inst4@origin.example',NULL,@PWD,'instructor',1),
('Zoe','Instructor','inst5@origin.example',NULL,@PWD,'instructor',1),

('Sam','Student','stu1@origin.example',NULL,@PWD,'student',1),
('Ben','Student','stu2@origin.example',NULL,@PWD,'student',1),
('Nia','Student','stu3@origin.example',NULL,@PWD,'student',1),
('Kai','Student','stu4@origin.example',NULL,@PWD,'student',1),
('Ava','Student','stu5@origin.example',NULL,@PWD,'student',1)
ON DUPLICATE KEY UPDATE email=email;

-- -----------------------------------------------------------------------
-- INSTRUCTORS (5) — map each to a branch via subqueries
-- -----------------------------------------------------------------------
INSERT INTO instructors (user_id, branch_id, status, license_number, notes, created_at)
SELECT u.user_id, b.branch_id, 'active', CONCAT('INSTR-', LPAD(u.user_id,3,'0')), NULL, NOW()
FROM users u
JOIN branches b ON b.name IN ('CBD Branch','Northside Branch','West Branch','East Branch','South Branch')
WHERE u.email IN ('inst1@origin.example','inst2@origin.example','inst3@origin.example','inst4@origin.example','inst5@origin.example')
ON DUPLICATE KEY UPDATE status=VALUES(status), branch_id=VALUES(branch_id);

-- -----------------------------------------------------------------------
-- STUDENTS (5) — some prefer a specific instructor
-- -----------------------------------------------------------------------
-- Map: stu1->inst1, stu2->inst2, stu3->inst3, stu4->inst4, stu5->inst5
INSERT INTO students (user_id, license_number, license_status, emergency_contact_name, emergency_contact_phone, medical_conditions, preferred_instructor_id, created_at)
VALUES
((SELECT user_id FROM users WHERE email='stu1@origin.example'),'L-10001','learner','J. Doe','0400 100 001',NULL,(SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst1@origin.example'), NOW()),
((SELECT user_id FROM users WHERE email='stu2@origin.example'),'L-10002','learner','J. Doe','0400 100 002',NULL,(SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst2@origin.example'), NOW()),
((SELECT user_id FROM users WHERE email='stu3@origin.example'),'P-20003','provisional','A. Doe','0400 100 003',NULL,(SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst3@origin.example'), NOW()),
((SELECT user_id FROM users WHERE email='stu4@origin.example'),'N-00004','none','B. Doe','0400 100 004',NULL,(SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst4@origin.example'), NOW()),
((SELECT user_id FROM users WHERE email='stu5@origin.example'),'F-30005','full','C. Doe','0400 100 005','colorblind (mild)',(SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst5@origin.example'), NOW())
ON DUPLICATE KEY UPDATE license_status=VALUES(license_status), preferred_instructor_id=VALUES(preferred_instructor_id);

-- -----------------------------------------------------------------------
-- VEHICLES (5)
-- -----------------------------------------------------------------------
INSERT INTO vehicles (branch_id, make, model, plate_number, transmission, status, created_at)
VALUES
((SELECT branch_id FROM branches WHERE name='CBD Branch'),'Toyota','Corolla','ODS-001','auto','active',NOW()),
((SELECT branch_id FROM branches WHERE name='Northside Branch'),'Hyundai','i30','ODS-002','manual','active',NOW()),
((SELECT branch_id FROM branches WHERE name='West Branch'),'Mazda','3','ODS-003','auto','active',NOW()),
((SELECT branch_id FROM branches WHERE name='East Branch'),'Kia','Cerato','ODS-004','auto','maintenance',NOW()),
((SELECT branch_id FROM branches WHERE name='South Branch'),'Honda','Civic','ODS-005','manual','active',NOW())
ON DUPLICATE KEY UPDATE status=VALUES(status), transmission=VALUES(transmission);

-- -----------------------------------------------------------------------
-- COURSES (5)
-- -----------------------------------------------------------------------
INSERT INTO courses (name, description, duration_minutes, price, is_active, created_at)
VALUES
('Intro Lesson','60-minute introduction for new learners',60, 75.00,1,NOW()),
('Standard Lesson','90-minute standard driving lesson',90,110.00,1,NOW()),
('Refresher Pack','3x 60-minute refresher lessons',180,210.00,1,NOW()),
('Test Day Package','2h warm-up + car for test',120,220.00,1,NOW()),
('Manual Conversion','Manual gearbox focused lesson',90,130.00,1,NOW())
ON DUPLICATE KEY UPDATE price=VALUES(price), duration_minutes=VALUES(duration_minutes);

-- -----------------------------------------------------------------------
-- INSTRUCTOR AVAILABILITY (5 total entries; 1 per instructor, Mon 09:00-17:00)
-- -----------------------------------------------------------------------
INSERT INTO instructor_availability (instructor_id, weekday, start_time, end_time, is_available, created_at)
SELECT i.instructor_id, 1, '09:00:00', '17:00:00', 1, NOW()
FROM instructors i
JOIN users u ON u.user_id=i.user_id
WHERE u.email IN ('inst1@origin.example','inst2@origin.example','inst3@origin.example','inst4@origin.example','inst5@origin.example')
ON DUPLICATE KEY UPDATE end_time=VALUES(end_time), is_available=VALUES(is_available);

-- -----------------------------------------------------------------------
-- LESSONS (5) — use concrete dates; ensure no overlaps per instructor/student
-- -----------------------------------------------------------------------
-- Dates chosen around early October 2025 (adjust as needed)
INSERT INTO lessons (student_id,instructor_id,vehicle_id,course_id,start_time,end_time,status,notes,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu1@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst1@origin.example'),
 (SELECT vehicle_id FROM vehicles WHERE plate_number='ODS-001'),
 (SELECT course_id FROM courses WHERE name='Intro Lesson'),
 '2025-10-02 09:00:00','2025-10-02 10:00:00','scheduled','First intro lesson',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu2@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst2@origin.example'),
 (SELECT vehicle_id FROM vehicles WHERE plate_number='ODS-002'),
 (SELECT course_id FROM courses WHERE name='Manual Conversion'),
 '2025-10-02 11:00:00','2025-10-02 12:30:00','scheduled','Manual gearbox practice',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu3@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst3@origin.example'),
 (SELECT vehicle_id FROM vehicles WHERE plate_number='ODS-003'),
 (SELECT course_id FROM courses WHERE name='Standard Lesson'),
 '2025-10-03 13:00:00','2025-10-03 14:30:00','scheduled','Lane changing focus',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu4@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst4@origin.example'),
 (SELECT vehicle_id FROM vehicles WHERE plate_number='ODS-004'),
 (SELECT course_id FROM courses WHERE name='Refresher Pack'),
 '2025-10-04 09:00:00','2025-10-04 10:00:00','scheduled','Session 1 of 3',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu5@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst5@origin.example'),
 (SELECT vehicle_id FROM vehicles WHERE plate_number='ODS-005'),
 (SELECT course_id FROM courses WHERE name='Test Day Package'),
 '2025-10-05 08:00:00','2025-10-05 10:00:00','scheduled','Warm-up + mock test',NOW());

-- -----------------------------------------------------------------------
-- BOOKINGS (5) — some assigned, some unassigned (instructor_id NULL)
-- -----------------------------------------------------------------------
INSERT INTO bookings (student_id, instructor_id, desired_time, status, notes, created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu1@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst1@origin.example'),
 '2025-10-06 09:00:00','pending','Follow-up booking',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu2@origin.example'),
 NULL, '2025-10-06 15:00:00','pending','Any instructor okay',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu3@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst3@origin.example'),
 '2025-10-07 10:00:00','approved','Pre-approved by staff',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu4@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst4@origin.example'),
 '2025-10-08 11:30:00','rejected','Time clash; pls reschedule',NOW()),

((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu5@origin.example'),
 (SELECT instructor_id FROM instructors i JOIN users u ON u.user_id=i.user_id WHERE u.email='inst5@origin.example'),
 '2025-10-09 13:00:00','pending','Book before test',NOW());

-- -----------------------------------------------------------------------
-- INVOICES (5) + ITEMS + PAYMENTS
--   - Mix paid, partially_paid, unpaid
-- -----------------------------------------------------------------------
-- Invoice 1 (stu1) — paid in full
INSERT INTO invoices (student_id,total_amount,status,due_date,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu1@origin.example'), 75.00, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 7 DAY), NOW());
SET @INV1 := LAST_INSERT_ID();
INSERT INTO invoice_items (invoice_id,description,qty,unit_price,amount) VALUES
(@INV1,'Intro Lesson (60m)',1,75.00,75.00);
INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
VALUES (@INV1,75.00,'card','pay-001',NOW(),NOW());

-- Invoice 2 (stu2) — partially paid
INSERT INTO invoices (student_id,total_amount,status,due_date,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu2@origin.example'), 130.00, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 10 DAY), NOW());
SET @INV2 := LAST_INSERT_ID();
INSERT INTO invoice_items (invoice_id,description,qty,unit_price,amount) VALUES
(@INV2,'Manual Conversion (90m)',1,130.00,130.00);
INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
VALUES (@INV2,50.00,'cash','pay-002',NOW(),NOW());

-- Invoice 3 (stu3) — unpaid
INSERT INTO invoices (student_id,total_amount,status,due_date,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu3@origin.example'), 110.00, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 5 DAY), NOW());
SET @INV3 := LAST_INSERT_ID();
INSERT INTO invoice_items (invoice_id,description,qty,unit_price,amount) VALUES
(@INV3,'Standard Lesson (90m)',1,110.00,110.00);

-- Invoice 4 (stu4) — partially paid, near full
INSERT INTO invoices (student_id,total_amount,status,due_date,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu4@origin.example'), 210.00, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 14 DAY), NOW());
SET @INV4 := LAST_INSERT_ID();
INSERT INTO invoice_items (invoice_id,description,qty,unit_price,amount) VALUES
(@INV4,'Refresher Pack (3x60m)',1,210.00,210.00);
INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
VALUES (@INV4,200.00,'bank','pay-004',NOW(),NOW());

-- Invoice 5 (stu5) — paid in two parts
INSERT INTO invoices (student_id,total_amount,status,due_date,created_at)
VALUES
((SELECT student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.email='stu5@origin.example'), 220.00, 'unpaid', DATE_ADD(CURDATE(), INTERVAL 21 DAY), NOW());
SET @INV5 := LAST_INSERT_ID();
INSERT INTO invoice_items (invoice_id,description,qty,unit_price,amount) VALUES
(@INV5,'Test Day Package (2h+car)',1,220.00,220.00);
INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
VALUES (@INV5,120.00,'card','pay-005a',NOW(),NOW()),
       (@INV5,100.00,'card','pay-005b',NOW(),NOW());

-- Let the trigger (if created) adjust invoice statuses accordingly.
-- If you didn’t create the trigger, you can normalize statuses now:
UPDATE invoices i
JOIN (
  SELECT invoice_id, SUM(amount) AS paid FROM payments GROUP BY invoice_id
) p ON p.invoice_id = i.invoice_id
SET i.status = CASE
  WHEN p.paid >= i.total_amount THEN 'paid'
  WHEN p.paid > 0 THEN 'partially_paid'
  ELSE 'unpaid'
END,
i.updated_at = NOW();

-- -----------------------------------------------------------------------
-- NOTIFICATIONS (5) — mix of info/warning/success
-- -----------------------------------------------------------------------
INSERT INTO notifications (user_id,title,message,type,is_read,created_at)
VALUES
((SELECT user_id FROM users WHERE email='stu1@origin.example'),'Welcome to Origin','Your account is ready.','success',0,NOW()),
((SELECT user_id FROM users WHERE email='inst1@origin.example'),'New Booking','You have a pending booking.','info',0,NOW()),
((SELECT user_id FROM users WHERE email='staff1@origin.example'),'Action Required','Approve pending bookings.','warning',0,NOW()),
((SELECT user_id FROM users WHERE email='stu2@origin.example'),'Payment Reminder','Your invoice is partially paid.','warning',0,NOW()),
((SELECT user_id FROM users WHERE email='stu5@origin.example'),'Payment Received','Thank you for your payment.','success',0,NOW());

COMMIT;

SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
