<x-mobile.doctor-admin.policy-editor
    :data="$data"
    :pageTitle="__('سياسة الخصوصية')"
    :headerTitle="__('سياسة الخصوصية')"
    :headerSubtitle="__('عرض وتعديل سياسة خصوصية وأمان بيانات المرضى')"
    icon="privacy_tip"
    :badgeText="__('سجل واحد معتمد للعيادة')"
    :updateRoute="route('mobile.doctor-admin.privacy-policy.update')"
    :publicPreviewUrl="route('mobile.privacy-policy', ['clinic_id' => $data['clinic_id']])"
/>
