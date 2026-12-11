<x-mobile.doctor-admin.policy-editor
    :data="$data"
    :pageTitle="__('من نحن')"
    :headerTitle="__('من نحن وعن العيادة')"
    :headerSubtitle="__('عرض وتعديل النبذة التعريفية والرؤية الطبية للعيادة')"
    icon="info"
    :badgeText="__('سجل واحد معتمد للعيادة')"
    :updateRoute="route('mobile.doctor-admin.about-us.update')"
    :publicPreviewUrl="route('mobile.about-us', ['clinic_id' => $data['clinic_id']])"
/>
