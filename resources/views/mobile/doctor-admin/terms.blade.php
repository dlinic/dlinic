<x-mobile.doctor-admin.policy-editor
    :data="$data"
    :pageTitle="__('الشروط والأحكام')"
    :headerTitle="__('الشروط والأحكام')"
    :headerSubtitle="__('عرض وتعديل وثيقة الشروط والأحكام للعيادة')"
    icon="gavel"
    :badgeText="__('سجل واحد معتمد للعيادة')"
    :updateRoute="route('mobile.doctor-admin.terms.update')"
    :publicPreviewUrl="route('mobile.terms', ['clinic_id' => $data['clinic_id']])"
/>
