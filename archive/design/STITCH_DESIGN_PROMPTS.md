<div dir="rtl">

# 🎨 دليل برومبتات استكمال شاشات تطبيق MyClinic (Stitch Prompts Guide)
### نظام التصميم المعتمد الموحد 100% (Unified Light Design System)

---

> **📌 إرشادات الاستخدام:**
> يحتوي هذا الملف على البرومبتات الجاهزة للنسخ والموجهة لتوليد الشاشات التكميلية في **Stitch** بالترتيب، مع الالتزام الكامل بالهوية البصرية المعتمدة (نفس درجات الألوان والخطوط والظلال المستخدمة في الشاشات الأربعة الأساسية).

---

## 🎨 كود نظام الألوان المعتمد (مُدمج داخل كل برومبت تلقائياً)
- **خلفية التطبيق الأساسية:** `#F8F9FF` و `#EFF4FF`
- **كروت وحاويات أصلية:** `#FFFFFF` مع حواف وإطارات ناعمة `#D9E3F3`
- **اللون الأساسي الرئيسي (Primary CTA):** أزرق طبي ملكي `#0050CB`
- **لون النجاح والباجات (Success Emerald):** أخضر زمردي طبي `#1A8A3B`
- **لون التنبيه والتحذير:** برتقالي دافئ `#C54A1B`
- **النصوص والعناوين:** نصوص رئيسية كحلي داكن `#121C27`، ونصوص فرعية رمادي أنيق `#555F6C`
- **الخط المعتمد:** `Cairo`، مع أيقونات `Material Symbols Outlined`

---

## 📑 قائمة الشاشات التكميلية والبرومبتات

---

### 1️⃣ شاشة تأكيد الحجز والدفع (Booking Summary & Payment)
> **الهدف:** تظهر مباشرة بعد اختيار الموعد والضغط على زر "تأكيد الحجز الآن" في شاشة الحجز، لاختيار طريقة الدفع ورؤية ملخص الكشف.

```text
Create a modern, ultra-clean RTL mobile screen for "ملخص الحجز والدفع" (Booking Summary & Payment) for Dr. Ahmed Clinic (MyClinic App) in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: Very clean soft snowy medical blue (#F8F9FF and #EFF4FF).
- Cards & Containers: Crisp white (#FFFFFF) with delicate soft borders (#D9E3F3) and subtle elevation (box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05)).
- Primary Color: Royal medical blue (#0050CB) for primary actions, active selection, and CTA buttons.
- Secondary/Text: Navy dark charcoal (#121C27) for main headings, refined gray (#555F6C) for labels/subtext.
- Success Accent: Natural emerald green (#1A8A3B) for discounts or verified badges.
- Font Family: 'Cairo', sans-serif, using Material Symbols Outlined icons.

Screen Elements (Top to Bottom):
1. Header: Back button (arrow_forward in RTL), screen title "تأكيد الحجز والدفع", and clinic mini logo.
2. Booking Summary Card:
   - Doctor Name & Title: د. أحمد (استشاري القلب والأوعية الدموية).
   - Date & Time Badge: الخميس 19 أكتوبر | 04:30 م (with calendar_today and schedule icons).
   - Location: الفرع الرئيسي - المعادي (with location_on icon).
   - Patient Name & Phone: محمد عبد الله (01012345678).
3. Price & Consultation Fee Breakdown:
   - قيمة الكشف: 400 ج.م.
   - رسوم الخدمة: 20 ج.م.
   - الإجمالي المطلوب: 420 ج.م (Highlighted in bold navy and primary blue badge).
4. Payment Methods Selection (Interactive Radio/Cards):
   - Option A (Selected by default): "الدفع في العيادة نقداً أو بالفيزا عند الحضور" with a clinic cash/card icon.
   - Option B: "الدفع الإلكتروني الفوري (Paymob / فيزا / محفظة إلكترونية)" with electronic badge.
5. Notes/Promo Code Input: Soft input for "ملاحظات إضافية للطبيب أو السكرتيرة".
6. Bottom Fixed Action Bar:
   - Sticky white container with a full-width Royal Blue button: "تأكيد طلب الحجز النهائي (420 ج.م) ->"
   - Subtle disclaimer text below button: "سيتم مراجعة وتأكيد موعدك يدوياً من إدارة العيادة وإشعارك عبر واتساب".
```

---

### 2️⃣ شاشة نجاح الحجز (Booking Success State)
> **الهدف:** الشاشة التي تظهر بعد إتمام طلب الحجز، توضح حالة الحجز (معلق / بانتظار التأكيد) وروابط الموقع والواتساب.

```text
Create a premium, elegant RTL mobile screen for "تم استلام طلب الحجز بنجاح" (Booking Success & Pending Confirmation) for Dr. Ahmed Clinic in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: Soft airy medical background (#F8F9FF).
- Main Card: Pure white container (#FFFFFF) with soft cyan-gray borders (#D9E3F3) and rounded-3xl corners.
- Primary Accent: Royal medical blue (#0050CB).
- Success Accent: Vibrant emerald green (#1A8A3B) for the success icon animation/badge.
- Typography: 'Cairo', sans-serif. Material Symbols Outlined.

Screen Elements:
1. Centered Success Hero Illustration / Animated Badge:
   - Large emerald green circular badge (#1A8A3B) with check_circle icon and soft glowing emerald ring.
   - Heading: "تم إرسال طلب حجزك بنجاح!" (22px bold navy #121C27).
   - Subtitle: "طلبك الآن قيد المراجعة لدى سكرتارية العيادة، وسيتم إرسال رسالة تأكيد رسمية عبر واتساب فور اعتماده."
2. Booking Details Ticket Card (Card with dotted separator):
   - رقم الحجز: #BK-9482
   - الطبيب: د. أحمد - استشاري القلب
   - الفرع: فرع المعادي (شارع النصر)
   - الموعد: الخميس، 19 أكتوبر 2023 - 04:30 مساءً
   - حالة الطلب: بادج أصفر/برتقالي لطيف "قيد التأكيد (Pending)"
3. Quick Actions Cards:
   - زر "إضافة الموعد لتقويم هاتفي (Google / Apple Calendar)" with calendar_add_on icon.
   - زر "فتح موقع الفرع على خرائط جوجل" with map icon.
4. Bottom Action Buttons:
   - Primary Full-width Button: "العودة للرئيسية" (#0050CB).
   - Secondary Outlined Button: "عرض تفاصيل مواعيدي" (White with #0050CB text).
```

---

### 3️⃣ شاشة قائمة مواعيدي (My Appointments List)
> **الهدف:** تفتح عند الضغط على أيقونة "المواعيد" في الشريط السفلي (Bottom Navigation)، لعرض المواعيد الحالية، القادمة، والسابقة.

```text
Create an elegant, highly usable RTL mobile screen for "مواعيدي" (My Appointments Screen) for MyClinic app in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: #F8F9FF.
- Cards: #FFFFFF with #D9E3F3 border and rounded-2xl corners.
- Primary Blue: #0050CB for active tabs and highlights.
- Success Emerald: #1A8A3B for 'مؤكد' (Confirmed) badge.
- Amber/Orange: #C54A1B for 'قيد التأكيد' (Pending).
- Gray: #555F6C for 'مكتمل' (Completed) / 'ملغي' (Cancelled).
- Font: 'Cairo', sans-serif.

Screen Elements:
1. Header: Title "مواعيدي", search bar to search appointments by branch/doctor.
2. Segmented Tabs Filter:
   - Tab 1 (Active): "القادمة (2)" (Royal Blue pill background #0050CB, white text).
   - Tab 2: "السابقة (5)" (Soft background, gray text).
   - Tab 3: "الملغاة (1)".
3. Appointments Cards List:
   - Card 1 (Upcoming & Confirmed):
     * Doctor: د. أحمد (استشاري القلب).
     * Badge: "مؤكد" (#1A8A3B emerald green pill with check icon).
     * Date/Time: الخميس 19 أكتوبر 2023 | 04:30 م.
     * Branch: الفرع الرئيسي - المعادي.
     * Action Buttons row: "إدارة الموعد / إعادة جدولة" & "عرض التذكرة".
   - Card 2 (Pending Confirmation):
     * Doctor: د. أحمد.
     * Badge: "قيد المراجعة" (#C54A1B amber pill with hourglass icon).
     * Date/Time: الأحد 22 أكتوبر 2023 | 10:00 ص.
     * Actions: "إلغاء الطلب".
4. Empty State illustration if no appointments.
5. Standard 5-Item Bottom Navigation Bar:
   - Items: الرئيسية (Home), المواعيد (Appointments - ACTIVE in #0050CB), المحادثة (Chat), التنبيهات (Notifications), حسابي (Profile).
```

---

### 4️⃣ شاشة المحادثة المباشرة مع العيادة (Live Chat Screen)
> **الهدف:** تفتح عند الضغط على أيقونة "المحادثة" في الشريط السفلي، للتواصل النصي وإرسال الاستفسارات والتحاليل للسكرتيرة أو الطبيب.

```text
Create a clean, ultra-modern RTL mobile screen for "المحادثة مع العيادة" (Live Chat Screen) for Dr. Ahmed Clinic in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: #F8F9FF with a very subtle soft pattern.
- Doctor Message Bubble: Crisp White (#FFFFFF) with delicate border (#D9E3F3) on the right side. Text #121C27.
- Patient Message Bubble: Royal Medical Blue (#0050CB) on the left side with pure white text (#FFFFFF).
- Input Bar: Floating white dock with rounded-full styling and subtle shadow.
- Font: 'Cairo', sans-serif. Material Symbols Outlined.

Screen Elements:
1. Custom Top App Bar:
   - Back button (arrow_forward).
   - Clinic/Doctor Avatar with online green status dot.
   - Name: "سكرتارية عيادة د. أحمد" & Subtitle: "متصل الآن - متوسط الرد 5 دقائق".
   - Actions: Call button (phone), Video call button (videocam).
2. Pinned Context Banner (Top Notice):
   - Small dismissable pill: "محادثة خاصة بموعدك يوم الخميس 19 أكتوبر - فرع المعادي".
3. Chat Messages Stream:
   - Date Divider: "اليوم" in a tiny soft badge.
   - Clinic Message (Right): "أهلاً بك يا أستاذ محمد، كيف يمكننا مساعدتك اليوم بخصوص استشارتك القادمة؟" (with timestamp 10:15 ص).
   - Patient Message (Left): "أهلاً بك، أود التأكيد هل يلزم إحضار رسم القلب الأخير معي للعيادة؟" (with double check mark icon 10:16 ص).
   - Clinic Message with Attachment Preview (Right): "نعم يُفضل جداً، ويمكنك أيضاً إرفاق صورة التقرير هنا مباشرة للاطلاع عليه مسبقاً."
4. Bottom Message Input Bar:
   - Attachment button (attach_file).
   - Camera/Image upload icon (photo_camera).
   - Input Box: "اكتب استفسارك هنا..." (#F8F9FF background).
   - Voice Note recording icon (mic).
   - Send button (send icon inside a Royal Blue circular button #0050CB).
```

---

### 5️⃣ شاشة الانضمام لقائمة الانتظار (Waitlist Modal / Screen)
> **الهدف:** تفتح عند الضغط على زر "الانضمام لقائمة الانتظار" من الشاشة الرئيسية، لتسجيل المريض حال عدم توفر مواعيد قريبة.

```text
Create a modern, clean RTL mobile screen or modal for "الانضمام لقائمة الانتظار" (Join Clinic Waitlist) for Dr. Ahmed Clinic in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: #F8F9FF.
- Cards & Form: #FFFFFF with #D9E3F3 borders and rounded-2xl corners.
- Primary CTA: #0050CB.
- Font: 'Cairo', sans-serif.

Screen Elements:
1. Header: Back button and Title "قائمة الانتظار الذكية".
2. Info Card with clock/notification illustration:
   - "في حال امتلاء المواعيد، سجل رغبتك وسيقوم النظام بتنبيهك فور إلغاء أي مريض لموعده أو فتح أوقات إضافية."
3. Form Fields:
   - Select Branch: Select Box "اختر الفرع المفضل (المعادي / التجمع / مصر الجديدة)".
   - Preferred Days: Multi-select chips ("أي يوم", "السبت", "الاثنين", "الأربعاء").
   - Preferred Time Window: Radio buttons ("الفترة الصباحية 9ص - 2ظ", "الفترة المسائية 4م - 9م", "أي وقت").
   - Notes / Reason: Textarea "سبب الزيارة أو تفاصيل الحالة (اختياري)".
   - Emergency Checkbox: "حالة عاجلة تتطلب أقرب موعد متاح".
4. Action Button:
   - Royal Blue Full-width button: "تأكيد الانضمام لقائمة الانتظار" with notifications_active icon.
```

---

### 6️⃣ شاشة مكالمة الفيديو الطبية (Video Consultation Room)
> **الهدف:** تفتح عند موعد الاستشارة المرئية عن بُعد، تحتوي واجهة المكالمة وزر كتم الصوت وإغلاق الكاميرا وإنهاء الكشف.

```text
Create a sleek, high-tech, medical-grade RTL mobile screen for "استشارة فيديو عن بُعد" (Live Medical Video Consultation) for MyClinic app.
Design Styling:
- Video Area: Full-screen high quality live video feed of Dr. Ahmed in his clinic with medical background.
- Picture-in-Picture (PiP): Small rounded-xl camera preview of the patient in the top-left corner with border #D9E3F3.
- Controls Bar: Floating glassmorphism dock at the bottom.
- Top Bar: Semi-transparent header showing doctor name "د. أحمد", encrypted consultation badge "مكالمة مشفرة وآمنة", and timer "14:25".

Screen Elements:
1. Top Overlay:
   - Call Duration counter: "14:25" in glowing badge.
   - Doctor Name & specialty info.
   - Network strength indicator.
2. Bottom Floating Control Bar (Glassmorphic dark-navy/white container):
   - Mute Audio button (mic / mic_off).
   - Toggle Camera button (videocam / videocam_off).
   - Switch Camera button (flip_camera_ios).
   - Chat overlay toggle button (chat).
   - End Call Button: Large circular red button (#BA1A1A) with call_end icon.
3. Floating quick action: "إرسال تقرير طبي أثناء المكالمة" (upload_file).
```

---

### 7️⃣ شاشة تسجيل الدخول والتحقق بالـ OTP (Patient Login & Verification)
> **الهدف:** الشاشة التي تظهر للمريض لأول مرة لتسجيل الدخول برقم الموبايل وإدخال كود الـ OTP بخطوتين.

```text
Create a clean, welcoming, ultra-secure RTL mobile screen for "تسجيل الدخول / إنشاء حساب" (Patient Phone & OTP Login) for Dr. Ahmed Clinic (MyClinic Platform) in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: #F8F9FF with a soft subtle gradient.
- Cards: #FFFFFF with #D9E3F3 borders.
- Primary Accent: #0050CB.
- Typography: 'Cairo', sans-serif.

Screen Elements:
1. Top Section:
   - Clinic Logo and Name: "عيادة د. أحمد - استشاري القلب والأوعية الدموية".
   - Welcoming heading: "مرحباً بك في تطبيق عيادتنا" (24px bold navy #121C27).
   - Subtitle: "أدخل رقم هاتفك لتسجيل الدخول أو حجز موعد جديد بكل سهولة".
2. Phone Input Step:
   - Phone Input field with Egyptian flag (+20) and clean border #D9E3F3.
   - Large Primary CTA button: "إرسال كود التحقق (OTP) ->" (#0050CB).
3. 4-Digit OTP Code Verification Box:
   - 4 spacious rounded square input boxes for OTP (e.g., [ 4 ] [ 8 ] [ 2 ] [ 1 ]).
   - Timer for resend: "إعادة إرسال الكود خلال 00:45 ثانية".
   - Helper Link: "لم يصلك الكود؟ إرسال عبر واتساب" with whatsapp icon.
4. Security and Privacy badge:
   - "بياناتك الطبية مشفرة ومحمية بالكامل وفق أعلى معايير الخصوصية".
```

---

### 8️⃣ شاشة حسابي / الملف الشخصي للمريض (Patient Profile & Settings)
> **الهدف:** تفتح عند الضغط على أيقونة "حسابي" في الشريط السفلي، لإدارة البيانات وتفضيلات التطبيق.

```text
Create a clean, refined RTL mobile screen for "حسابي" (Patient Profile & Settings) for MyClinic in Arabic.
Apply the strict Unified Light Medical Design System:
- Background: #F8F9FF.
- Cards: #FFFFFF with #D9E3F3 borders and rounded-2xl.
- Primary Blue: #0050CB.
- Font: 'Cairo', sans-serif.

Screen Elements:
1. Top Profile Header Card:
   - Patient Avatar with edit badge.
   - Name: "محمد عبد الله".
   - Phone & Email: "01012345678" | "رقم الملف: #8472".
   - Quick Health Summary Badge: "فصيلة الدم O+ | 45 سنة".
2. Settings & Navigation Group List:
   - Group 1 (البيانات الطبية):
     * "سجلي الطبي والروشتات" (with medical_information icon).
     * "التقارير والتحاليل المرفوعة" (with description icon).
   - Group 2 (إعدادات التطبيق):
     * "تنبيهات المواعيد والواتساب" (with notifications icon and toggle switch).
     * "الوضع الليلي / الداكن" (with dark_mode icon and toggle switch).
     * "اللغة (العربية)" (with language icon).
   - Group 3 (الدعم والعيادة):
     * "عن عيادة د. أحمد ومواعيد العمل" (with info icon).
     * "الاتصال المباشر بالسكرتارية" (with phone_in_talk icon).
     * "الشروط وسياسة الخصوصية" (with policy icon).
3. Logout Button:
   - Outlined red container button: "تسجيل الخروج" (#BA1A1A text and logout icon).
4. Standard 5-Item Bottom Navigation Bar with "حسابي" as ACTIVE.
```

---

## 🚀 خطة التنفيذ الموصى بها في Stitch:
انسخ البرومبت الذي تريده من الأعلى بالترتيب (بداية من **شاشة تأكيد الحجز والدفع** أو **شاشة قائمة المواعيد** أو **الشات**) وشاركه مع أداة التوليد لتنتج لك الشاشات بنفس تناغم وألوان الشاشات الأربعة الحالية تماماً.

</div>
