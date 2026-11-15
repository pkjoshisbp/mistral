<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use App\Models\OrganizationFaq;
use App\Services\AiAgentService;
use App\Services\FaqFollowUpService;
use App\Services\FollowUpStateService;
use App\Services\Widget\Behaviors\IndianArtZoneWidgetBehavior;
use App\Services\Widget\OrganizationWidgetBehaviorRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class WidgetJobIntentRetrievalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The historical base FAQ migration only creates the ID/timestamps in
        // fresh SQLite databases; production has this legacy column already.
        $missing = array_values(array_filter(
            ['organization_id', 'question', 'answer', 'follow_up', 'category', 'sort_order', 'is_active'],
            static fn (string $column): bool => !Schema::hasColumn('organization_faqs', $column)
        ));
        if ($missing !== []) {
            Schema::table('organization_faqs', function (Blueprint $table) use ($missing): void {
                foreach ($missing as $column) {
                    match ($column) {
                        'organization_id' => $table->unsignedBigInteger($column)->nullable()->index(),
                        'sort_order' => $table->integer($column)->default(0),
                        'is_active' => $table->boolean($column)->default(true),
                        default => $table->text($column)->nullable(),
                    };
                }
            });
        }
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_misspelled_vacancy_query_uses_only_the_current_organizations_faq(): void
    {
        $school = Organization::create(['name' => 'School A', 'slug' => 'school-a', 'settings' => []]);
        $other = Organization::create(['name' => 'School B', 'slug' => 'school-b', 'settings' => []]);
        OrganizationFaq::create([
            'organization_id' => $school->id, 'question' => 'How can teachers apply for jobs?',
            'answer' => 'Apply through https://school-a.example/career',
            'category' => 'Careers', 'keywords' => 'jobs, teacher, vacancies, vacancy, careers', 'is_active' => true,
        ]);
        OrganizationFaq::create([
            'organization_id' => $other->id, 'question' => 'How can teachers apply for jobs?',
            'answer' => 'Apply through https://school-b.example/career',
            'category' => 'Careers', 'keywords' => 'jobs, teacher, vacancies, vacancy, careers', 'is_active' => true,
        ]);
        $controller = new WidgetController(
            Mockery::mock(AiAgentService::class), Mockery::mock(FaqFollowUpService::class),
            Mockery::mock(FollowUpStateService::class), new OrganizationWidgetBehaviorRegistry(new IndianArtZoneWidgetBehavior())
        );
        $method = new ReflectionMethod($controller, 'getKeywordFaqMatchResponse');
        $match = $method->invoke($controller, $school, 'I want to know teachers vaccancy for next session', null);
        $this->assertNotNull($match);
        $this->assertStringContainsString('school-a.example/career', $match['response']);
        $this->assertStringNotContainsString('school-b.example', $match['response']);
    }

    public function test_gpt_job_intent_selects_verified_careers_faq_for_indirect_application_message(): void
    {
        $organization = Organization::create([
            'name' => 'Example School',
            'slug' => 'example-school',
            'settings' => [],
        ]);
        OrganizationFaq::create([
            'organization_id' => $organization->id,
            'question' => 'How can teachers or staff apply for jobs?',
            'answer' => 'Send your resume to hr@example.edu.',
            'category' => 'Careers',
            'keywords' => 'careers, jobs, teacher, staff, vacancy, resume',
            'is_active' => true,
        ]);
        OrganizationFaq::create([
            'organization_id' => $organization->id,
            'question' => 'What is Example School?',
            'answer' => 'Example School provides education.',
            'category' => 'General',
            'keywords' => 'example school, school information',
            'is_active' => true,
        ]);

        $controller = new WidgetController(
            Mockery::mock(AiAgentService::class),
            Mockery::mock(FaqFollowUpService::class),
            Mockery::mock(FollowUpStateService::class),
            new OrganizationWidgetBehaviorRegistry(new IndianArtZoneWidgetBehavior())
        );
        $method = new ReflectionMethod($controller, 'getKeywordFaqMatchResponse');
        $method->setAccessible(true);
        $match = $method->invoke(
            $controller,
            $organization,
            'I have no formal experience, but I am passionate about teaching and will work sincerely.',
            ['intent' => 'job_query', 'confidence' => 0.9]
        );

        $this->assertSame('Careers', $match['payload']['category'] ?? null);
        $this->assertStringContainsString('hr@example.edu', $match['response'] ?? '');
    }
}
