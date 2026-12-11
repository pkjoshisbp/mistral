<?php

return [
    'api_key' => env('OPENAI_API_KEY'),
    'organization' => env('OPENAI_ORGANIZATION'),
    'request_timeout' => env('OPENAI_REQUEST_TIMEOUT', 30),
    'default_model' => env('OPENAI_DEFAULT_MODEL', 'gpt-6.1-terra'),
    'query_understanding_model' => env('OPENAI_QUERY_UNDERSTANDING_MODEL', 'gpt-6.1-terra'),
    'query_understanding_reasoning_effort' => env('OPENAI_QUERY_UNDERSTANDING_REASONING_EFFORT', 'low'),
    'query_understanding_max_completion_tokens' => env('OPENAI_QUERY_UNDERSTANDING_MAX_COMPLETION_TOKENS', 800),
    'max_completion_tokens' => env('OPENAI_MAX_COMPLETION_TOKENS', 4096),
    'widget_max_visible_tokens' => env('OPENAI_WIDGET_MAX_VISIBLE_TOKENS', 1200),
    'widget_reasoning_buffer_min_tokens' => env('OPENAI_WIDGET_REASONING_BUFFER_MIN_TOKENS', 1200),

    /*
    |--------------------------------------------------------------------------
    | OpenAI Cost Estimates
    |--------------------------------------------------------------------------
    |
    | Prices are USD per 1M tokens. Keep these configurable so pricing changes
    | can be reflected without changing dashboard code.
    |
    */
    'pricing_per_million' => [
        'gpt-6.1-terra' => [
            'input' => (float) env('OPENAI_GPT61_TERRA_INPUT_PER_1M', 1.00),
            'cached_input' => (float) env('OPENAI_GPT61_TERRA_CACHED_INPUT_PER_1M', 0.05),
            'output' => (float) env('OPENAI_GPT61_TERRA_OUTPUT_PER_1M', 5.00),
        ],
        'gpt-6-luna' => [
            'input' => (float) env('OPENAI_GPT6_LUNA_INPUT_PER_1M', 0.10),
            'cached_input' => (float) env('OPENAI_GPT6_LUNA_CACHED_INPUT_PER_1M', 0.01),
            'output' => (float) env('OPENAI_GPT6_LUNA_OUTPUT_PER_1M', 0.50),
        ],
        'gpt-5.4' => [
            'input' => (float) env('OPENAI_GPT54_INPUT_PER_1M', 2.50),
            'cached_input' => (float) env('OPENAI_GPT54_CACHED_INPUT_PER_1M', 0.25),
            'output' => (float) env('OPENAI_GPT54_OUTPUT_PER_1M', 15.00),
        ],
        'gpt-5.4-mini' => [
            'input' => (float) env('OPENAI_GPT54_MINI_INPUT_PER_1M', 0.75),
            'cached_input' => (float) env('OPENAI_GPT54_MINI_CACHED_INPUT_PER_1M', 0.075),
            'output' => (float) env('OPENAI_GPT54_MINI_OUTPUT_PER_1M', 4.50),
        ],
        'gpt-5.2' => [
            'input' => (float) env('OPENAI_GPT52_INPUT_PER_1M', 1.75),
            'cached_input' => (float) env('OPENAI_GPT52_CACHED_INPUT_PER_1M', 0.175),
            'output' => (float) env('OPENAI_GPT52_OUTPUT_PER_1M', 14.00),
        ],
        'gpt-5.2-pro' => [
            'input' => (float) env('OPENAI_GPT52_PRO_INPUT_PER_1M', 21.00),
            'cached_input' => (float) env('OPENAI_GPT52_PRO_CACHED_INPUT_PER_1M', 21.00),
            'output' => (float) env('OPENAI_GPT52_PRO_OUTPUT_PER_1M', 168.00),
        ],
        'gpt-5.1-mini' => [
            'input' => (float) env('OPENAI_GPT51_MINI_INPUT_PER_1M', 0.25),
            'cached_input' => (float) env('OPENAI_GPT51_MINI_CACHED_INPUT_PER_1M', 0.025),
            'output' => (float) env('OPENAI_GPT51_MINI_OUTPUT_PER_1M', 2.00),
        ],
        'gpt-5.1' => [
            'input' => (float) env('OPENAI_GPT51_INPUT_PER_1M', 1.25),
            'cached_input' => (float) env('OPENAI_GPT51_CACHED_INPUT_PER_1M', 0.125),
            'output' => (float) env('OPENAI_GPT51_OUTPUT_PER_1M', 10.00),
        ],
        'gpt-5' => [
            'input' => (float) env('OPENAI_GPT5_INPUT_PER_1M', 1.25),
            'cached_input' => (float) env('OPENAI_GPT5_CACHED_INPUT_PER_1M', 0.125),
            'output' => (float) env('OPENAI_GPT5_OUTPUT_PER_1M', 10.00),
        ],
        'gpt-5-mini' => [
            'input' => (float) env('OPENAI_GPT5_MINI_INPUT_PER_1M', 0.25),
            'cached_input' => (float) env('OPENAI_GPT5_MINI_CACHED_INPUT_PER_1M', 0.025),
            'output' => (float) env('OPENAI_GPT5_MINI_OUTPUT_PER_1M', 2.00),
        ],
        'gpt-5-nano' => [
            'input' => (float) env('OPENAI_GPT5_NANO_INPUT_PER_1M', 0.05),
            'cached_input' => (float) env('OPENAI_GPT5_NANO_CACHED_INPUT_PER_1M', 0.005),
            'output' => (float) env('OPENAI_GPT5_NANO_OUTPUT_PER_1M', 0.40),
        ],
    ],
];
