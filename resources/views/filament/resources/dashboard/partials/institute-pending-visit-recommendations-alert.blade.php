@php
    $instVisitRecRole = $userRole ?? (isset($this) && is_object($this) && method_exists($this, 'getUserRole') ? $this->getUserRole() : null);
@endphp
@if($instVisitRecRole === 'INST_REG_INST_USER' && ($hasPendingVisitRecommendations ?? false))
    <div class="col-span-12 mb-3">
        <div class="alert alert-warning text-center rounded shadow-sm mb-0">
            <h4 class="mb-1">NAVTTC recommendations need your response</h4>
            <p class="mb-3">NAVTTC has shared recommendations for your institute. Please review and submit your responses using the <strong>Recommendations</strong> page.</p>
            @if(class_exists(\App\Filament\Resources\InstituteRegistration\Pages\VisitRecommendationsRespond::class))
                <a href="{{ \App\Filament\Resources\InstituteRegistration\Pages\VisitRecommendationsRespond::getUrl() }}" class="ti-btn ti-btn-primary ti-btn-sm btn-wave waves-effect waves-light">
                    <i class="ri-mail-send-line me-1"></i> Open recommendations
                </a>
            @endif
        </div>
    </div>
@endif
