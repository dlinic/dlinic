<x-mobile.doctor-admin.policy-editor
    :data="$data"
    :pageTitle="__('سياسة الاسترداد')"
    :headerTitle="__('سياسة الاسترداد والإلغاء')"
    :headerSubtitle="__('عرض وتعديل سياسة الاسترداد الخاصة بالعيادة')"
    icon="currency_exchange"
    :badgeText="__('سجل واحد معتمد للعيادة')"
    :updateRoute="route('mobile.doctor-admin.refund-policy.update')"
    :publicPreviewUrl="route('mobile.refund-policy', ['clinic_id' => $data['clinic_id']])"
    :extraHint="__('تُحتسب مهلة استحقاق الاسترداد التلقائي بالأيام والساعات من إعدادات المواعيد بالعيادة.')"
    :extraLinkUrl="route('mobile.doctor-admin.settings') . '#clinic-appointment-settings-card'"
    :extraLinkLabel="__('ضبط المهلة')"
/>
