<x-mobile.doctor-admin.policy-editor
    :data="$data"
    pageTitle="سياسة الخصوصية"
    headerTitle="سياسة الخصوصية"
    headerSubtitle="عرض وتعديل سياسة خصوصية وأمان بيانات المرضى"
    icon="privacy_tip"
    badgeText="سجل واحد معتمد للعيادة"
    :updateRoute="route('mobile.doctor-admin.privacy-policy.update')"
    :publicPreviewUrl="route('mobile.privacy-policy', ['clinic_id' => $data['clinic_id']])"
/>
