-- Ensure Clinic 5 branch exists
INSERT OR IGNORE INTO branches (id, clinic_id, name, phone, address, status, created_at, updated_at)
VALUES (7, 5, 'الفرع الرئيسي - مصر الجديدة', '01022222222', 'شارع الميرغني، مصر الجديدة، القاهرة', 'active', datetime('now'), datetime('now'));

-- Ensure Clinic 5 services exist
INSERT OR IGNORE INTO services (id, clinic_id, branch_id, title, price, is_active, created_at, updated_at)
VALUES 
(8, 5, 7, 'كشف باطنة عام وفحص سكر', 300.00, 1, datetime('now'), datetime('now')),
(9, 5, 7, 'استشارة متابعة سكر وضغط', 120.00, 1, datetime('now'), datetime('now')),
(10, 5, 7, 'فحص وظائف كبد وكلى شامل', 450.00, 1, datetime('now'), datetime('now')),
(11, 5, 7, 'استشارة باطنة فيديو عن بعد', 250.00, 1, datetime('now'), datetime('now'));

-- Ensure Patients for Clinic 4 (Pediatrics)
INSERT OR REPLACE INTO patients (id, clinic_id, name, phone, gender, birth_date, password, phone_verified_at, created_at, updated_at)
VALUES
(4, 4, 'محمود حسن علي', '01099990001', 'male', '1990-05-15', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(5, 4, 'فريدة هاني', '01099990002', 'female', '2018-03-10', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now'));

-- Ensure Patients for Clinic 5 (Internal/Dermatology)
INSERT OR REPLACE INTO patients (id, clinic_id, name, phone, gender, birth_date, password, phone_verified_at, created_at, updated_at)
VALUES
(7, 5, 'سارة خليل', '01099990001', 'female', '1995-10-20', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(8, 5, 'أحمد إبراهيم', '01099990002', 'male', '1988-07-25', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now'));

-- Ensure Store Products for Clinic 4 (Pediatric care)
DELETE FROM clinic_store_products WHERE clinic_id IN (4, 5);
INSERT INTO clinic_store_products (clinic_id, name, category, description, price, stock, is_visible, features, created_at, updated_at)
VALUES
(4, 'فيتامين د للأطفال (نقط)', 'فيتامينات ومكملات', 'نقط فيتامين د3 تركيز 400 وحدة دولية لتعزيز صحة العظام والأسنان ونمو الرضع.', 120.00, 25, 1, '["تركيز 400 وحدة", "خال من السكر", "مناسب لحديثي الولادة"]', datetime('now'), datetime('now')),
(4, 'شراب كالسيوم ومغنيسيوم', 'فيتامينات ومكملات', 'مكمل غذائي غني بالكالسيوم والزنك والمغنيسيوم لدعم الطول والنمو الحركي للطفل.', 85.00, 15, 1, '["طعم برتقال محبب", "امتصاص سريع", "آمن تماماً"]', datetime('now'), datetime('now')),
(4, 'مقياس حرارة ديجيتال دقيق', 'أجهزة طبية', 'جهاز قياس درجة الحرارة عن بعد بالأشعة تحت الحمراء مع شاشة ملونة وتنبيه صوتي.', 220.00, 8, 1, '["قراءة خلال ثانية", "ذاكرة لآخر 30 قراءة", "شاشة إضاءة ليلية"]', datetime('now'), datetime('now'));

-- Ensure Store Products for Clinic 5 (Dermatology/Internal)
INSERT INTO clinic_store_products (clinic_id, name, category, description, price, stock, is_visible, features, created_at, updated_at)
VALUES
(5, 'كريم مرطب طبي علاجي للبشرة', 'عناية بالبشرة', 'كريم ترطيب عميق بالسيراميد وحمض الهيالورونيك لتهدئة الجفاف والأكزيما.', 190.00, 30, 1, '["خال من العطور", "ترطيب 24 ساعة", "سريع الامتصاص"]', datetime('now'), datetime('now')),
(5, 'غسول طبي للبشرة الحساسة', 'عناية بالبشرة', 'غسول رغوي لطيف ينظف المسام بعمق دون تجريد البشرة من زيوتها الطبيعية.', 210.00, 12, 1, '["معادل للحموضة pH", "لا يسبب انسداد المسام", "مناسب للاستخدام اليومي"]', datetime('now'), datetime('now')),
(5, 'واقي شمس طبي حماية فائقة +50', 'وقاية وحماية', 'لوشن وقاية من أشعة الشمس UVA/UVB بمعامل حماية +50 مقاوم للمياه والتعرق.', 280.00, 6, 1, '["ملمس غير دهني", "حماية واسعة المدى", "لا يترك علامات بيضاء"]', datetime('now'), datetime('now'));

-- Ensure Prescriptions
DELETE FROM prescriptions WHERE clinic_id IN (4, 5);
INSERT INTO prescriptions (id, clinic_id, patient_id, doctor_id, title, prescription_date, file_path, file_name, file_type, file_size, notes, source, created_at, updated_at)
VALUES
(1, 4, 4, 4, 'بروتوكول علاج حساسية الصدر للأطفال', date('now', '-2 days'), 'prescriptions/ped_4.pdf', 'روشتة_أطفال.pdf', 'pdf', 102400, 'الالتزام ببخاخ الصدر مرتين يومياً', 'system', datetime('now'), datetime('now')),
(2, 5, 7, 5, 'بروتوكول علاج التهاب الجلد وحساسية البشرة', date('now', '-1 days'), 'prescriptions/derma_7.pdf', 'روشتة_جلدية.pdf', 'pdf', 104800, 'استخدام المرطب مرتين يومياً بعد الغسول', 'system', datetime('now'), datetime('now'));

-- Ensure Lab Reports
DELETE FROM lab_reports WHERE clinic_id IN (4, 5);
INSERT INTO lab_reports (id, clinic_id, patient_id, doctor_id, title, lab_name, report_date, status, file_path, file_name, file_type, file_size, notes, source, created_at, updated_at)
VALUES
(1, 4, 4, 4, 'تحليل صورة دم كاملة (CBC)', 'معامل البرج', date('now', '-3 days'), 'طبيعي', 'labs/cbc_4.pdf', 'تقرير_cbc.pdf', 'pdf', 204800, 'نسبة الهيموجلوبين والصفائح طبيعية', 'system', datetime('now'), datetime('now')),
(2, 5, 7, 5, 'فحص السكر التراكمي (HbA1c)', 'معامل المختبر', date('now', '-2 days'), 'طبيعي', 'labs/hba1c_7.pdf', 'تقرير_سكر.pdf', 'pdf', 215000, 'المستوى 5.4% وهو في النطاق الممتاز', 'system', datetime('now'), datetime('now'));

-- Ensure Appointments
DELETE FROM appointments WHERE clinic_id IN (4, 5);
INSERT INTO appointments (id, clinic_id, branch_id, patient_id, clinic_staff_id, service_id, appointment_date, start_time, end_time, status, payment_method, payment_status, paid_amount, queue_number, queue_status, created_at, updated_at)
VALUES
(10, 4, 6, 4, 4, 4, date('now', '-2 days'), '10:00:00', '10:30:00', 'completed', 'cash', 'paid', 250.00, 1, 'served', datetime('now'), datetime('now')),
(11, 4, 6, 5, 4, 4, date('now'), '14:00:00', '14:30:00', 'confirmed', 'cash', 'unpaid', 0.00, 2, 'waiting', datetime('now'), datetime('now')),
(12, 5, 7, 7, 5, 8, date('now', '-1 days'), '11:00:00', '11:30:00', 'completed', 'cash', 'paid', 300.00, 1, 'served', datetime('now'), datetime('now')),
(13, 5, 7, 8, 5, 8, date('now'), '15:00:00', '15:30:00', 'confirmed', 'cash', 'unpaid', 0.00, 2, 'waiting', datetime('now'), datetime('now'));
