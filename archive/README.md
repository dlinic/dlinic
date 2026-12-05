# Archive

هذا المجلد يحتوي على الملفات التي أُخرجت من جذر المشروع لتنظيف مساحة العمل.
لا يستخدمه التطبيق وقت التشغيل، ولا يتم تضمينه في حزمة Android لأن
`config/nativephp.php` يستثني `archive` و`archive/*`.

## المحتويات

| المجلد | المحتوى |
| --- | --- |
| `emulator/` | ملفات المحاكي: تقارير ولقطات `android-app-audit`، سكربتات `verify_section*_emulator.mjs`، بيانات `seed_emulator_demo.sql`، ونسخة `docs-android-app-audit`. |
| `design/` | ملفات التصميم: نظام تصميم Dlinic والأصول، قصص Storybook وبناؤها الثابت، لقطات الشاشة، وخطط الشاشات القديمة. |
| `generated/` | مخرجات مولّدة: `graphify-out`، `scratch`، و`.route_inventory.tmp.json`. |
| `legacy-docs/` | توثيق قديم/مؤقت: خطط المهام، أدلة الوكلاء، مواصفات سابقة، مجموعة Postman، وتقارير سابقة. |
| `legacy-specs/` | مواصفات الميزات القديمة `001` إلى `031`. المواصفة النشطة `specs/032-android-release-readiness` بقيت في مكانها. |
| `build-logs/` | سجلات بناء Android وiOS القديمة. |

## ملاحظات

- ملفات Storybook ما زالت تعمل: `.storybook/main.js` يشير إلى
  `archive/design/stories`.
- سكربتات التحقق من أقسام المحاكي ما زالت تكتب اللقطات داخل
  `archive/emulator/android-app-audit`.
- الملفات التي كانت متتبعة في Git نُقلت بـ`git mv` حتى يبقى تاريخها.
- الملفات المولّدة أو المحلية الكبيرة (لقطات، `graphify-out`، مواصفات قديمة)
  موجودة على القرص فقط ومستثناة من Git عبر قاعدة `/archive/*` في `.gitignore`.

## استرجاع ملف

```bash
git mv archive/design/stories stories
```

أو للملفات غير المتتبعة:

```bash
mv archive/generated/graphify-out graphify-out
```
