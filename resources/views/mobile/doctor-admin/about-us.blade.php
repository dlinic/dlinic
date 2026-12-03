<x-mobile.doctor-admin.policy-editor
    :data="$data"
    pageTitle="من نحن"
    headerTitle="من نحن وعن العيادة"
    headerSubtitle="عرض وتعديل النبذة التعريفية والرؤية الطبية للعيادة"
    icon="info"
    badgeText="سجل واحد معتمد للعيادة"
    :updateRoute="route('mobile.doctor-admin.about-us.update')"
    :publicPreviewUrl="route('mobile.about-us', ['clinic_id' => $data['clinic_id']])"
/>
