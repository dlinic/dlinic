@props([
    'title' => 'نبذة طبية',
    'bio' => 'د. أحمد استشاري رائد في أمراض القلب والأوعية الدموية بخبرة تزيد عن 15 عاماً. متخصص في التشخيص المبكر وعلاج أمراض الشرايين التاجية وضعف عضلة القلب. حاصل على البورد الأمريكي وزمالة متقدمة من كبرى المستشفيات العالمية، ويسعى دائماً لتقديم رعاية طبية متكاملة تعتمد على أحدث التقنيات لضمان صحة وسلامة مرضاه.',
])

{{-- 
    ==============================================================================
    🌟 Doctor Biography & Credentials Card Component
    ==============================================================================
--}}
<section class="space-y-2.5">
    <x-mobile.section-title 
        :title="$title" 
        icon="person" 
    />

    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-2 relative overflow-hidden">
        <div class="absolute top-0 right-0 bottom-0 w-1 bg-clinic-primary"></div>
        <p class="text-xs sm:text-sm text-clinic-muted leading-relaxed font-medium text-justify pr-1">
            {{ $bio }}
        </p>
    </div>
</section>
