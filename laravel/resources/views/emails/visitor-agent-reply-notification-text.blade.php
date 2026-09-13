You have a new reply from {{ $organization->name }}

@if($conversation->visitor_name)Hello {{ $conversation->visitor_name }},

@endif{{ $agent_message->message }}

Reply from {{ $agent_message->sender_name ?: 'Support Agent' }}
@if($organization->website)

Return to {{ $organization->name }}: {{ $organization->website }}
@endif

This transactional email was sent because you provided this email address during your chat.
