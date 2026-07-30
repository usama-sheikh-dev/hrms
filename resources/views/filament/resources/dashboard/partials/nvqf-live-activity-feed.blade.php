{{--
  Live Activity Feed — data from dashboard_activities (see DashboardActivityLogger).
--}}
@php
    use App\Support\DashboardActivityType;
    $liveActivities = $liveActivities ?? collect();
    $dotFor = function (string $type): string {
        return match ($type) {
            DashboardActivityType::NEW_INSTITUTE_REGISTERED => 'nvqf-feed-dot--purple',
            DashboardActivityType::REGISTRATION_FORM_COMPLETE => 'nvqf-feed-dot--green',
            DashboardActivityType::FEE_CLASS_A_FULLY_PAID => 'nvqf-feed-dot--blue',
            DashboardActivityType::FEE_CLASS_B_FULLY_PAID => 'nvqf-feed-dot--teal',
            DashboardActivityType::ALL_VISIT_INVITATIONS_DECLINED => 'nvqf-feed-dot--red',
            DashboardActivityType::VISIT_RECOMMENDATIONS_SUBMITTED => 'nvqf-feed-dot--amber',
            default => 'nvqf-feed-dot--green',
        };
    };
@endphp
<div class="box overflow-hidden h-full flex flex-col min-h-0 nvqf-live-activity-feed mb-0">
    <div class="box-header justify-between shrink-0 flex-wrap gap-y-2 py-3">
        <div class="box-title flex items-center gap-2 mb-0 text-[0.875rem] font-bold">
            <i class="ri-rss-line text-primary"></i>
            Live Activity Feed
        </div>
        <span class="badge nvqf-live-activity-badge text-[10px] font-semibold px-2 py-0.5 rounded-full whitespace-nowrap">Live</span>
    </div>
    <div class="box-body flex-1 min-h-0 overflow-y-auto pt-2 pb-3 px-4 nvqf-live-activity-feed-body">
        @forelse ($liveActivities as $activity)
            <div class="nvqf-feed-item">
                <span class="nvqf-feed-dot {{ $dotFor($activity->activity_type) }}" aria-hidden="true"></span>
                <div>
                    <div class="nvqf-feed-text">{{ $activity->summary }}</div>
                    <div class="nvqf-feed-time">{{ optional($activity->created_at)->diffForHumans() }}</div>
                </div>
            </div>
        @empty
            <p class="text-textmuted text-sm mb-0">No recent activity yet.</p>
        @endforelse
    </div>
</div>
