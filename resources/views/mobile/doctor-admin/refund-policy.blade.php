<x-mobile.doctor-admin.policy-editor
    :data="$data"
    pageTitle="سياسة الاسترداد"
    headerTitle="سياسة الاسترداد والإلغاء"
    headerSubtitle="عرض وتعديل سياسة الاسترداد الخاصة بالعيادة"
    icon="currency_exchange"
    badgeText="سجل واحد معتمد للعيادة"
    :updateRoute="route('mobile.doctor-admin.refund-policy.update')"
    :publicPreviewUrl="route('mobile.refund-policy', ['clinic_id' => $data['clinic_id']])"
    extraHint="تُحتسب مهلة استحقاق الاسترداد التلقائي بالأيام والساعات من إعدادات المواعيد بالعيادة."
    :extraLinkUrl="route('mobile.doctor-admin.settings') . '#clinic-appointment-settings-card'"
    extraLinkLabel="ضبط المهلة"
/>
