<?php

namespace Tests\Unit;

use App\Models\Organization;
use App\Models\OrganizationFaq;
use App\Services\Widget\Behaviors\VedicInternationalSchoolWidgetBehavior;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VedicInternationalSchoolWidgetBehaviorTest extends TestCase
{
    use RefreshDatabase;

    private VedicInternationalSchoolWidgetBehavior $behavior;

    protected function setUp(): void
    {
        parent::setUp();

        $missing = array_values(array_filter(
            ['organization_id', 'question', 'answer', 'follow_up', 'keywords', 'category', 'sort_order', 'is_active'],
            static fn (string $column): bool => ! Schema::hasColumn('organization_faqs', $column)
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

        $this->behavior = new VedicInternationalSchoolWidgetBehavior;
    }

    public function test_it_only_supports_vedic_international_school(): void
    {
        $this->assertTrue($this->behavior->supports(new Organization(['slug' => 'vedic-international-school'])));
        $this->assertFalse($this->behavior->supports(new Organization(['slug' => 'ai-chat-support'])));
    }

    public function test_career_aliases_select_the_latest_verified_faq_without_rewriting_contacts(): void
    {
        $vedic = $this->organization('Vedic International School', 'vedic-international-school');
        OrganizationFaq::query()->create([
            'organization_id' => $vedic->id,
            'question' => 'How can teachers or staff apply for jobs?',
            'answer' => '<p>Send your resume to hr@vedic.ac.in or call 9692312340.</p>',
            'category' => 'Careers',
            'keywords' => 'careers, jobs, teacher, staff, vacancy, resume',
            'is_active' => true,
        ]);

        foreach (['Carrier', 'carees post khali', 'Looking for job'] as $query) {
            $match = $this->behavior->preferredFaqMatch($vedic, $query);

            $this->assertNotNull($match, "Expected a Vedic careers FAQ match for [{$query}].");
            $this->assertStringContainsString('9692312340', $match['response']);
            $this->assertStringNotContainsString('8117812340', $match['response']);
            $this->assertTrue($this->behavior->shouldSkipFaqPolish($match));
            $this->assertTrue($this->behavior->shouldPreserveFaqContacts($match));
        }
    }

    public function test_carrier_shipping_language_does_not_match_careers(): void
    {
        $vedic = $this->organization('Vedic International School', 'vedic-international-school');

        $this->assertNull($this->behavior->preferredFaqMatch($vedic, 'Where can I track my carrier shipment?'));
    }

    private function organization(string $name, string $slug): Organization
    {
        return Organization::query()->create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'settings' => [],
        ]);
    }
}
