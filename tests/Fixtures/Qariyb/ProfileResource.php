<?php

namespace Codemystify\TypesGenerator\Tests\Fixtures\Qariyb;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;

#[GenerateTypes(
    name: 'Profile',
    structure: [
        'id' => 'string',
        'slug' => 'string',
        'headline' => ['type' => 'string', 'nullable' => true],
        'bio' => ['type' => 'string', 'nullable' => true],
        'job_title' => ['type' => 'string', 'nullable' => true],
        'company' => ['type' => 'string', 'nullable' => true],
        'location' => ['type' => 'string', 'nullable' => true],
        'interests' => ['type' => 'string[]', 'nullable' => true],
        'lookingFor' => ['type' => 'string[]', 'nullable' => true],
        'avatar_path' => ['type' => 'string', 'nullable' => true],
        'phone' => ['type' => 'string', 'nullable' => true],
        'website' => ['type' => 'string', 'nullable' => true],
        'is_public' => 'boolean',
        'qr_code_path' => ['type' => 'string', 'nullable' => true],
        'qr_code_data' => ['type' => 'QrCodeData', 'nullable' => true],
        'views_count' => 'number',
        'last_viewed_at' => ['type' => 'string', 'nullable' => true],
        'completed_at' => ['type' => 'string', 'nullable' => true],
        'settings' => ['type' => 'any', 'optional' => true],
        'created_at' => 'string',
        'updated_at' => 'string',
        'preferences' => ['type' => 'any', 'optional' => true],
        'social_links' => ['type' => 'SocialLink[]', 'optional' => true],
        'user' => ['type' => 'ProfileUser', 'optional' => true],
        'profile_url' => 'string',
    ],
    types: [
        'QrCodeData' => [
            'url' => 'string',
            'generated_at' => 'string',
            'type' => 'string',
        ],
        'SocialLink' => [
            'id' => 'number',
            'platform' => 'string',
            'url' => 'string',
            'display_order' => 'number',
        ],
        'ProfileUser' => [
            'id' => 'number',
            'name' => 'string',
            'email' => 'string',
        ],
    ],
    group: 'profile'
)]
class ProfileResource {}
