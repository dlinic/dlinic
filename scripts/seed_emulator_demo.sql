-- ==============================================================================
-- 🏥 Deterministic Idempotent Seeder for Android Emulator Sign-Off
-- Scope: Clinics 4 (Pediatrics) & 5 (Internal/Derma)
-- Zero destructive global DELETE statements; deterministic IDs (101-607).
-- Paymob credentials are doctor-scoped in the database; no local payment simulation is used.
-- ==============================================================================

-- 1. Ensure Features in Platform Catalog & Specialty Integrity
INSERT OR IGNORE INTO specialties (id, name, slug, description, is_active, created_at, updated_at)
VALUES (6, 'الجلدية والتجميل', 'dermatology', 'الأمراض الجلدية وجراحة التجميل والعناية بالبشرة', 1, datetime('now'), datetime('now'));

UPDATE clinics SET specialty_id = 6 WHERE id = 5;

-- The Android Dlinic demo cohort uses shared global patient profiles, so both
-- fixture clinics must be Workspace clinics (white-label apps use a different API).
UPDATE clinics SET app_type = 'workspace' WHERE id IN (4, 5);

INSERT OR REPLACE INTO features (id, name, key, description, price, price_type, is_active, created_at, updated_at)
VALUES
(1, 'استشارات الفيديو', 'video-consultations', 'استشارات الفيديو والطب الاتصالي', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(2, 'شاشة الطابور اللحظي الذكي', 'smart-queue', 'إدارة وتتبع طابور العيادة في الوقت الحقيقي', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(3, 'المحادثة الطبية السريعة', 'medical-chat', 'التواصل المباشر والآمن بين الطبيب والمريض', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(4, 'كوبونات الخصم والعروض الترويجية', 'discount-coupons', 'إنشاء وإدارة حملات الخصم', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(5, 'بوابة الدفع الإلكتروني (Paymob)', 'online-payments', 'الدفع بالبطاقات والمحافظ الإلكترونية', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(6, 'متجر العيادة والمستلزمات الطبية', 'clinic-store', 'بيع المنتجات والمستلزمات الطبية المعتمدة', 0.00, 'monthly', 1, datetime('now'), datetime('now')),
(7, 'الحجز المباشر عبر التطبيق', 'online-booking', 'إتاحة حجز المواعيد واختيار الخدمات عبر التطبيق', 0.00, 'monthly', 1, datetime('now'), datetime('now'));

-- 2. Enable Features for Demo Clinics (4: Pediatrics, 5: Internal/Derma)
INSERT OR REPLACE INTO clinic_features (clinic_id, feature_id, is_enabled, price, enabled_at, created_at, updated_at)
VALUES
(4, 1, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(4, 2, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(4, 3, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(4, 5, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(4, 6, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(4, 7, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 1, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 2, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 3, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 5, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 6, 1, 0.00, datetime('now'), datetime('now'), datetime('now')),
(5, 7, 1, 0.00, datetime('now'), datetime('now'), datetime('now'));

-- 3. Never seed shared clinic accounts, simulated gateways, or merchant credentials.
-- Legacy clinic-wide Paymob rows are disabled and scrubbed; each doctor must configure
-- their own Paymob account in the trusted database before online payment appears.
UPDATE clinic_payment_gateways
SET is_active = 0,
    api_key = NULL,
    integration_id_card = NULL,
    integration_id_wallet = NULL,
    iframe_id = NULL,
    hmac_secret = NULL,
    extra_settings = '{}',
    updated_at = datetime('now')
WHERE clinic_id IN (3, 4, 5)
  AND clinic_staff_id IS NULL
  AND gateway_name = 'paymob';

-- 4. Ensure Branches
INSERT OR REPLACE INTO branches (id, clinic_id, name, phone, address, status, created_at, updated_at)
VALUES
(6, 4, 'الفرع الرئيسي - المعادي', '01011111111', 'شارع النصر المعادي، القاهرة', 'active', datetime('now'), datetime('now')),
(7, 5, 'الفرع الرئيسي - مصر الجديدة', '01022222222', 'شارع الميرغني، مصر الجديدة، القاهرة', 'active', datetime('now'), datetime('now'));

-- 5. Ensure Services
INSERT OR REPLACE INTO services (id, clinic_id, branch_id, title, price, estimated_duration, is_active, created_at, updated_at)
VALUES
(4, 4, 6, 'كشف أطفال عام ومتابعة نمو', 250.00, '30 دقيقة', 1, datetime('now'), datetime('now')),
(5, 4, 6, 'استشارة ومتابعة أطفال دورية', 120.00, '20 دقيقة', 1, datetime('now'), datetime('now')),
(6, 4, 6, 'تطعيمات ومناعة الأطفال', 350.00, '30 دقيقة', 1, datetime('now'), datetime('now')),
(8, 5, 7, 'كشف باطنة عام وفحص سكر', 300.00, '30 دقيقة', 1, datetime('now'), datetime('now')),
(9, 5, 7, 'استشارة متابعة سكر وضغط', 150.00, '20 دقيقة', 1, datetime('now'), datetime('now')),
(10, 5, 7, 'فحص وظائف كبد وكلى شامل', 450.00, '45 دقيقة', 1, datetime('now'), datetime('now'));

-- 6. Weekly Schedules
INSERT OR REPLACE INTO schedules (id, clinic_id, branch_id, clinic_staff_id, day_of_week, start_time, end_time, slot_duration, is_active, created_at, updated_at)
VALUES
(41, 4, 6, 4, 'sunday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(42, 4, 6, 4, 'monday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(43, 4, 6, 4, 'tuesday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(44, 4, 6, 4, 'wednesday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(45, 4, 6, 4, 'thursday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(46, 4, 6, 4, 'friday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(47, 4, 6, 4, 'saturday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(51, 5, 7, 5, 'sunday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(52, 5, 7, 5, 'monday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(53, 5, 7, 5, 'tuesday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(54, 5, 7, 5, 'wednesday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(55, 5, 7, 5, 'thursday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(56, 5, 7, 5, 'friday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now')),
(57, 5, 7, 5, 'saturday', '09:00:00', '21:00:00', 30, 1, datetime('now'), datetime('now'));

-- 7. SIX INDEPENDENT PATIENTS (3 for Clinic 4, 3 for Clinic 5) with UNIQUE Phones & Passwords ('Password123')
INSERT OR REPLACE INTO patient_global_profiles (id, phone, name, password, gender, birth_date, created_at, updated_at)
VALUES
(101, '01099991001', 'محمود حسن علي', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'male', '1990-05-15', datetime('now'), datetime('now')),
(102, '01099991002', 'فريدة هاني مصطفى', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'female', '2018-03-10', datetime('now'), datetime('now')),
(103, '01099991003', 'عمر طارق زكي', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'male', '2015-11-20', datetime('now'), datetime('now')),
(104, '01099992001', 'سارة خليل إبراهيم', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'female', '1995-10-20', datetime('now'), datetime('now')),
(105, '01099992002', 'أحمد إبراهيم كامل', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'male', '1988-07-25', datetime('now'), datetime('now')),
(106, '01099992003', 'نوران عادل فتحي', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', 'female', '1998-12-05', datetime('now'), datetime('now'));

INSERT OR REPLACE INTO patients (id, clinic_id, global_profile_id, name, phone, gender, birth_date, password, phone_verified_at, created_at, updated_at)
VALUES
-- Clinic 4 (Dr. Yassin - Pediatrics)
(101, 4, 101, 'محمود حسن علي', '01099991001', 'male', '1990-05-15', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(102, 4, 102, 'فريدة هاني مصطفى', '01099991002', 'female', '2018-03-10', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(103, 4, 103, 'عمر طارق زكي', '01099991003', 'male', '2015-11-20', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
-- Clinic 5 (Dr. Farida - Internal/Derma)
(104, 5, 104, 'سارة خليل إبراهيم', '01099992001', 'female', '1995-10-20', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(105, 5, 105, 'أحمد إبراهيم كامل', '01099992002', 'male', '1988-07-25', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now')),
(106, 5, 106, 'نوران عادل فتحي', '01099992003', 'female', '1998-12-05', '$2y$12$iw9TjAUTqK9GuDlLvl7kHOznoJgzEdD6ecVUEaJvg3qlVzgnz4hxS', datetime('now'), datetime('now'), datetime('now'));

-- 8. Prescriptions for all 6 Patients (Deterministic IDs: 301-306)
INSERT OR REPLACE INTO prescriptions (id, clinic_id, patient_id, doctor_id, title, prescription_date, file_path, file_name, file_type, file_size, notes, source, created_at, updated_at)
VALUES
(301, 4, 101, 4, 'التهاب حاد في الشعب الهوائية', date('now', '-2 days'), 'prescriptions/ped_101.pdf', 'روشتة_شعب_هوائية.pdf', 'pdf', 102400, 'تناول مضاد حيوي كل 12 ساعة لمدة 7 أيام', 'system', datetime('now'), datetime('now')),
(302, 4, 102, 4, 'مكملات النمو وفيتامين د', date('now', '-1 days'), 'prescriptions/ped_102.pdf', 'روشتة_فيتامينات.pdf', 'pdf', 98000, 'أربع نقاط يومياً بعد الرضاعة', 'system', datetime('now'), datetime('now')),
(303, 4, 103, 4, 'علاج النزلة المعوية ومحلول الجفاف', date('now'), 'prescriptions/ped_103.pdf', 'روشتة_نزلة.pdf', 'pdf', 110000, 'كيس محلول بعد كل إسهال', 'system', datetime('now'), datetime('now')),
(304, 5, 104, 5, 'بروتوكول ضبط السكر التراكمي', date('now', '-3 days'), 'prescriptions/derma_104.pdf', 'روشتة_سكر.pdf', 'pdf', 104800, 'قرص منظم السكر بعد الإفطار', 'system', datetime('now'), datetime('now')),
(305, 5, 105, 5, 'علاج ارتفاع ضغط الدم', date('now', '-1 days'), 'prescriptions/derma_105.pdf', 'روشتة_ضغط.pdf', 'pdf', 105200, 'قرص صباحاً مع قياس الضغط اليومي', 'system', datetime('now'), datetime('now')),
(306, 5, 106, 5, 'بروتوكول علاج حب الشباب والأكزيما', date('now'), 'prescriptions/derma_106.pdf', 'روشتة_جلدية.pdf', 'pdf', 112000, 'دهان موضعي مساءً وتجنب الشمس', 'system', datetime('now'), datetime('now'));

-- 9. Lab Reports (Deterministic IDs: 401-406)
INSERT OR REPLACE INTO lab_reports (id, clinic_id, patient_id, doctor_id, title, lab_name, report_date, status, file_path, file_name, file_type, file_size, notes, source, created_at, updated_at)
VALUES
(401, 4, 101, 4, 'تحليل صورة دم كاملة (CBC)', 'معامل كايرو لاب', date('now', '-3 days'), 'طبيعي', 'labs/cbc_101.pdf', 'تقرير_cbc.pdf', 'pdf', 204800, 'نسبة الهيموجلوبين والصفائح طبيعية', 'system', datetime('now'), datetime('now')),
(402, 4, 102, 4, 'تحليل كالسيوم وفيتامين د', 'معامل الأمل التخصصية', date('now', '-2 days'), 'طبيعي', 'labs/vitd_102.pdf', 'تقرير_vitd.pdf', 'pdf', 198000, 'المستوى 34 ng/mL في النطاق الطبيعي', 'system', datetime('now'), datetime('now')),
(403, 4, 103, 4, 'فحص براز وميكروبات معوية', 'معامل النخبة', date('now', '-1 days'), 'طبيعي', 'labs/stool_103.pdf', 'تقرير_طفيليات.pdf', 'pdf', 189000, 'سليم وخال من الطفيليات', 'system', datetime('now'), datetime('now')),
(404, 5, 104, 5, 'فحص السكر التراكمي (HbA1c)', 'معامل الشروق المركزية', date('now', '-4 days'), 'طبيعي', 'labs/hba1c_104.pdf', 'تقرير_سكر.pdf', 'pdf', 215000, 'المستوى 5.6% ممتاز ومستقر', 'system', datetime('now'), datetime('now')),
(405, 5, 105, 5, 'تحليل وظائف كلى ودهون ثلاثية', 'معامل المنشاوي التخصصية', date('now', '-2 days'), 'طبيعي', 'labs/lipid_105.pdf', 'تقرير_دهون.pdf', 'pdf', 224000, 'الكوليسترول واليوريا في الحدود الآمنة', 'system', datetime('now'), datetime('now')),
(406, 5, 106, 5, 'تحليل حساسية الجلد IgE', 'معامل النور للأشعة والتحاليل', date('now', '-1 days'), 'طبيعي', 'labs/ige_106.pdf', 'تقرير_حساسية.pdf', 'pdf', 201000, 'تحسس بسيط تجاه غبار الطلع', 'system', datetime('now'), datetime('now'));

-- 10. Appointments for all 6 Patients (Deterministic IDs: 501-507) with BOTH Cash and Online Paymob Sandbox Card
INSERT OR REPLACE INTO appointments (id, clinic_id, branch_id, patient_id, clinic_staff_id, service_id, appointment_date, start_time, end_time, status, payment_method, payment_status, paid_amount, queue_number, queue_status, created_at, updated_at)
VALUES
-- P-A1: Completed Visit - Online Paid via Paymob Sandbox Card
(501, 4, 6, 101, 4, 4, date('now', '-2 days'), '10:00:00', '10:30:00', 'completed', 'paymob_card', 'paid', 250.00, 1, 'served', datetime('now'), datetime('now')),
-- P-A2: Confirmed Visit - Live UI Checkout (Cash on Arrival)
(502, 4, 6, 102, 4, 4, date('now'), '14:00:00', '14:30:00', 'confirmed', 'cash', 'unpaid', 0.00, 2, 'waiting', datetime('now'), datetime('now')),
-- P-A3: Confirmed Visit - Online Paid via Paymob Sandbox Card
(503, 4, 6, 103, 4, 5, date('now', '+1 days'), '16:00:00', '16:30:00', 'confirmed', 'paymob_card', 'paid', 120.00, 3, 'waiting', datetime('now'), datetime('now')),
-- P-B1: Completed Visit - Online Paid via Paymob Sandbox Card
(504, 5, 7, 104, 5, 8, date('now', '-1 days'), '11:00:00', '11:30:00', 'completed', 'paymob_card', 'paid', 300.00, 1, 'served', datetime('now'), datetime('now')),
-- P-B2: Confirmed Visit - Paid via Cash on arrival
(505, 5, 7, 105, 5, 8, date('now'), '15:00:00', '15:30:00', 'confirmed', 'cash', 'unpaid', 0.00, 2, 'waiting', datetime('now'), datetime('now')),
-- P-B3: Confirmed Visit - Online Paid via Paymob Sandbox Card
(506, 5, 7, 106, 5, 9, date('now', '+2 days'), '17:00:00', '17:30:00', 'confirmed', 'paymob_card', 'paid', 150.00, 3, 'waiting', datetime('now'), datetime('now')),
-- P-A3: Pending Online Appointment specifically for Webhook Simulation & DB State Mutation Verification (Clinic 4)
(507, 4, 6, 103, 4, 5, date('now', '+3 days'), '11:00:00', '11:30:00', 'pending', 'paymob_card', 'unpaid', 0.00, 4, 'waiting', datetime('now'), datetime('now')),
-- P-B3: Pending Online Appointment specifically for Webhook Simulation & DB State Mutation Verification (Clinic 5)
(508, 5, 7, 106, 5, 9, date('now', '+3 days'), '12:00:00', '12:30:00', 'pending', 'paymob_card', 'unpaid', 0.00, 4, 'waiting', datetime('now'), datetime('now'));

-- 11. Payments: Individual Customer References & Sandbox Payment Tokens per Patient
DELETE FROM payments WHERE appointment_id IN (507, 508);
INSERT OR REPLACE INTO payments (id, clinic_id, appointment_id, patient_id, amount, refunded_amount, currency, payment_method, gateway_name, paymob_order_id, transaction_id, payment_token, status, paid_at, created_at, updated_at)
VALUES
-- P-A1 Payment: Paymob Sandbox Card
(601, 4, 501, 101, 250.00, 0.00, 'EGP', 'paymob_card', 'paymob', 'paymob_ord_cl4_pa1_501', 'txn_cl4_pa1_sbx_9901', 'tok_sandbox_cl4_pa1_9901', 'paid', datetime('now', '-2 days'), datetime('now'), datetime('now')),
-- P-A3 Payment: Paymob Sandbox Card
(603, 4, 503, 103, 120.00, 0.00, 'EGP', 'paymob_card', 'paymob', 'paymob_ord_cl4_pa3_503', 'txn_cl4_pa3_sbx_9903', 'tok_sandbox_cl4_pa3_9903', 'paid', datetime('now', '-1 hours'), datetime('now'), datetime('now')),
-- P-B1 Payment: Paymob Sandbox Card
(604, 5, 504, 104, 300.00, 0.00, 'EGP', 'paymob_card', 'paymob', 'paymob_ord_cl5_pb1_504', 'txn_cl5_pb1_sbx_9901', 'tok_sandbox_cl5_pb1_9901', 'paid', datetime('now', '-1 days'), datetime('now'), datetime('now')),
-- P-B3 Payment: Paymob Sandbox Card
(606, 5, 506, 106, 150.00, 0.00, 'EGP', 'paymob_card', 'paymob', 'paymob_ord_cl5_pb3_506', 'txn_cl5_pb3_sbx_9903', 'tok_sandbox_cl5_pb3_9903', 'paid', datetime('now', '-30 minutes'), datetime('now'), datetime('now'));

-- 12. Section 4: Chat Conversations & Messages (Patient 101 with Dr. Yassin at Clinic 4)
INSERT OR REPLACE INTO chat_conversations (id, clinic_id, patient_id, clinic_staff_id, last_message_at, created_at, updated_at)
VALUES
(1, 4, 101, 4, datetime('now'), datetime('now'), datetime('now'));

-- Remove prior-run audit messages from the dedicated demo conversation to keep this seed repeatable.
DELETE FROM chat_messages WHERE chat_conversation_id = 1 AND id NOT IN (1, 2, 3);

INSERT OR REPLACE INTO chat_messages (id, chat_conversation_id, sender_type, sender_id, type, message, is_read, read_at, created_at, updated_at)
VALUES
(1, 1, 'patient', 101, 'text', 'السلام عليكم يا دكتور ياسين، هل جرعة الفيتامين مستمرة بنفس المعدل؟', 1, datetime('now', '-2 hours'), datetime('now', '-2 hours'), datetime('now', '-2 hours')),
(2, 1, 'staff', 4, 'text', 'وعليكم السلام يا أستاذ محمود. نعم مستمرة 4 نقاط يومياً بعد الرضاعة كما وضحنا في الروشتة.', 1, datetime('now', '-1 hours'), datetime('now', '-1 hours'), datetime('now', '-1 hours')),
(3, 1, 'patient', 101, 'text', 'شكراً جزيلاً دكتورنا الفاضل، ربي يبارك فيك وفي مجهودك.', 1, datetime('now', '-30 minutes'), datetime('now', '-30 minutes'), datetime('now', '-30 minutes'));

-- 13. Section 5: Clinic Store Products (Clinic 4 & Clinic 5)
INSERT OR REPLACE INTO clinic_store_products (id, clinic_id, name, category, description, price, stock, is_visible, created_at, updated_at)
VALUES
(1, 4, 'فيتامين د3 للأطفال قطرات (400 وحدة)', 'أدوية وفيتامينات', 'مكمل غذائي أساسي لدعم صحة العظام والأسنان ونمو الأطفال الرضع.', 85.00, 50, 1, datetime('now'), datetime('now')),
(2, 4, 'ميزان حرارة ديجيتال فوري للأطفال', 'أجهزة طبية', 'قياس سريع ودقيق لدرجة حرارة الرضع والأطفال خلال ثانيتين بشاشة مضيئة.', 250.00, 20, 1, datetime('now'), datetime('now')),
(3, 4, 'محلول ملحي لغسيل وتنظيف أنف الرضع', 'عناية وأطفال', 'بخاخ ماء بحر معقم لتخفيف احتقان الأنف وتنظيف المجرى التنفسي.', 120.00, 35, 1, datetime('now'), datetime('now')),
(4, 5, 'مرطب ملطف للبشرة الحساسة والأكزيما', 'عناية بالبشرة', 'كريم طبي مهدئ للحكة والجفاف الشديد مناسب لمرضى حساسية الجلد.', 195.00, 30, 1, datetime('now'), datetime('now'));
