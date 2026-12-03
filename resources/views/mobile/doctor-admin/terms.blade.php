<x-mobile.doctor-admin.policy-editor
    :data="$data"
    pageTitle="الشروط والأحكام"
    headerTitle="الشروط والأحكام"
    headerSubtitle="عرض وتعديل وثيقة الشروط والأحكام للعيادة"
    icon="gavel"
    badgeText="سجل واحد معتمد للعيادة"
    :updateRoute="route('mobile.doctor-admin.terms.update')"
    :publicPreviewUrl="route('mobile.terms', ['clinic_id' => $data['clinic_id']])"
/>
