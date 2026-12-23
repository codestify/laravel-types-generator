<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class CreateEventResource
{
    #[GenerateTypes(
        name: 'CreateEventData',
        structure: [
            'id' => 'string',
            'title' => 'string',
            'summary' => 'string',  // Brief summary from events.summary field
            'description' => ['type' => 'string', 'nullable' => true],  // Rich HTML from event_details.description
            'coverImage' => ['type' => 'CoverImageData', 'optional' => true],
            'coverImageAltText' => ['type' => 'string', 'nullable' => true],
            'category' => 'string',
            'tags' => ['type' => 'string[]'],
            'date' => ['type' => 'EventDateData'],
            'location' => ['type' => 'EventLocationData'],
            'organizer' => ['type' => 'EventOrganizerData'],
            'ticketing' => ['type' => 'EventTicketingData'],
            'schedule' => ['type' => 'EventScheduleItem[]'],
            'speakers' => ['type' => 'EventParticipant[]'],
            'seo' => ['type' => 'EventSeoData'],
            'faqs' => ['type' => 'EventFaqItem[]'],
            'features' => ['type' => 'Feature[]', 'optional' => true],
            'userInteractions' => ['type' => 'EventUserInteractions'],
            'pricing_model' => 'string',
            'external_registration_url' => ['type' => 'string', 'nullable' => true],
            'requires_registration' => 'boolean',
            'has_tickets' => 'boolean',
            'state' => 'string',
            'has_payment_account' => 'boolean',
            'payment_account_ready' => 'boolean',
            'can_be_published' => 'boolean',
            'start_date' => ['type' => 'string', 'nullable' => true],
            'slug' => 'string',
            'currency' => 'string',
        ],
        types: [
            'CoverImageData' => [
                'url' => ['type' => 'string', 'nullable' => true],
                'altText' => ['type' => 'string', 'nullable' => true],
            ],
            'EventDateData' => [
                'start' => 'string',
                'end' => ['type' => 'string', 'nullable' => true],
                'startDatetimeUtc' => ['type' => 'string', 'nullable' => true],
                'endDatetimeUtc' => ['type' => 'string', 'nullable' => true],
                'duration' => 'number',
                'dailySchedule' => ['type' => 'DailySchedule'],
                'hasVaryingTimes' => 'boolean',
                'isRecurring' => 'boolean',
                'recurrencePattern' => ['type' => 'RecurrencePattern', 'nullable' => true],
                'timezone' => 'string',
            ],
            'DailySchedule' => [
                'startTime' => 'string',
                'endTime' => 'string',
            ],
            'RecurrencePattern' => [
                'frequency' => 'string',
                'interval' => ['type' => 'number', 'nullable' => true],
                'endType' => ['type' => 'string', 'nullable' => true],
                'endDate' => ['type' => 'string', 'nullable' => true],
                'occurrences' => ['type' => 'number', 'nullable' => true],
                'occurrenceCount' => ['type' => 'number', 'nullable' => true],
                'description' => ['type' => 'string', 'nullable' => true],
                'daysOfWeek' => ['type' => 'number[]', 'nullable' => true],
                'dayOfMonth' => ['type' => 'number', 'nullable' => true],
                'nthWeekday' => ['type' => 'number', 'nullable' => true],
                'weekday' => ['type' => 'number', 'nullable' => true],
                'customDays' => ['type' => 'number', 'nullable' => true],
                'summary' => ['type' => 'RecurrenceSummary'],
            ],
            'RecurrenceSummary' => [
                'nextDate' => ['type' => 'string', 'nullable' => true],
                'upcomingDates' => ['type' => 'RecurrenceUpcomingDate[]'],
                'lastDate' => ['type' => 'string', 'nullable' => true],
                'cancelledUpcomingCount' => 'number',
            ],
            'RecurrenceUpcomingDate' => [
                'date' => 'string',
                'isCancelled' => 'boolean',
            ],
            'EventLocationData' => [
                'type' => 'string',
                'address' => 'string',
                'venueDetails' => 'string',
                'onlineLink' => 'string',
                'virtualPlatform' => ['type' => 'string', 'nullable' => true],
                'virtualUrl' => ['type' => 'string', 'nullable' => true],
                'virtualInstructions' => ['type' => 'string', 'nullable' => true],
                'accessBuffer' => ['type' => 'number', 'nullable' => true],
                'addressDetails' => ['type' => 'AddressDetails'],
            ],
            'AddressDetails' => [
                'street_number' => 'string',
                'route' => 'string',
                'locality' => 'string',
                'administrative_area_level_1' => 'string',
                'country' => 'string',
                'postal_code' => 'string',
                'latitude' => ['type' => 'number', 'nullable' => true],
                'longitude' => ['type' => 'number', 'nullable' => true],
            ],
            'EventOrganizerData' => [
                'type' => 'string',
                'name' => 'string',
                'bio' => 'string',
                'image' => ['type' => 'string', 'nullable' => true],
            ],
            'EventTicketingData' => [
                'title' => 'string',
                'description' => 'string',
                'isFree' => 'boolean',
                'price' => 'number',
                'currency' => 'string',
                'capacity' => ['type' => 'number', 'nullable' => true],
                'availableTickets' => ['type' => 'number', 'nullable' => true],
                'ticketTypes' => ['type' => 'TicketTypeData[]'],
            ],
            'TicketTypeData' => [
                'id' => 'string',
                'name' => 'string',
                'description' => 'string',
                'price' => 'number',
                'isFree' => 'boolean',
                'quantity' => 'number',
                'quantityAvailable' => 'number',
                'saleStart' => ['type' => 'string', 'nullable' => true],
                'saleEnd' => ['type' => 'string', 'nullable' => true],
                'currency' => 'string',
                'minPerOrder' => 'number',
                'maxPerOrder' => 'number',
                'hasSales' => ['type' => 'boolean', 'optional' => true],
            ],
            'EventScheduleItem' => [
                'id' => 'number',
                'time' => ['type' => 'string', 'nullable' => true],
                'title' => 'string',
                'description' => ['type' => 'string', 'nullable' => true],
                'startTime' => ['type' => 'string', 'nullable' => true],
                'endTime' => ['type' => 'string', 'nullable' => true],
                'location' => ['type' => 'string', 'nullable' => true],
                'sessionType' => ['type' => 'string', 'nullable' => true],
                'isPrayerBreak' => 'boolean',
                'prayerName' => ['type' => 'string', 'nullable' => true],
                'speaker' => ['type' => 'SpeakerData'],
            ],
            'SpeakerData' => [
                'name' => ['type' => 'string', 'nullable' => true],
                'bio' => ['type' => 'string', 'nullable' => true],
                'organization' => ['type' => 'string', 'nullable' => true],
                'position' => ['type' => 'string', 'nullable' => true],
                'topic' => ['type' => 'string', 'nullable' => true],
            ],
            'EventFaqItem' => [
                'id' => 'number',
                'question' => 'string',
                'answer' => 'string',
            ],
            'EventUserInteractions' => [
                'hasLiked' => 'boolean',
                'hasSaved' => 'boolean',
                'hasShared' => 'boolean',
                'reminderSet' => ['type' => 'string', 'nullable' => true],
            ],
        ],
        group: 'event-creation'
    )]
    public function toArray(): array
    {
        return [];
    }
}
