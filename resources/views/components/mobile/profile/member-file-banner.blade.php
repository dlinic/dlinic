@props(['member' => null])
@if ($member)
    {{-- A guardian looking at a family member's file: read-only (uploads and new records go to the member's own account). --}}
    <style>
        [onclick*="openPrescriptionUploadModal"], [onclick*="openLabUploadModal"], [onclick*="openAddMedicalRecordModal"] { display: none !important; }
    </style>
    <div class="mx-4 mt-3 rounded-2xl border border-clinic-primary/20 bg-clinic-primary-light p-3 flex items-center gap-2.5 text-start">
        <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0">family_restroom</span>
        <p class="text-[11px] font-black text-clinic-text leading-relaxed">
            {{ __('ده ملف :name (:relation) في العيادة دي.', ['name' => $member['name'], 'relation' => $member['relationship_label']]) }}
        </p>
    </div>
@endif
