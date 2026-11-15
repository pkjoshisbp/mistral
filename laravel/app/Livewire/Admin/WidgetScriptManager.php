<?php

namespace App\Livewire\Admin;

use App\Models\Organization;
use Livewire\Component;

class WidgetScriptManager extends Component
{
    public $selectedOrganization = '';
    public $widgetSettings = [
        'position' => 'bottom-right',
        'theme' => 'default',
        'primaryColor' => '#007bff',
        'greeting' => 'Hello! How can I help you today?',
        'placeholder' => 'Type your message here...',
        'title' => 'AI Chat Support',
        'subtitle' => 'We\'re here to help',
        'showOnPages' => 'all',
        'excludePages' => '',
        'analytics' => true,
        'collectEmail' => false, // false = optional/skippable; true = mandatory contact before chat
        'offline_message' => 'We\'ll get back to you soon!',
        'welcome_delay' => 3000,
        'auto_open' => false,
    ];

    public $generatedScript = '';
    public $showScriptModal = false;

    protected $queryString = ['selectedOrganization'];

    public function mount()
    {
        if ($this->selectedOrganization) {
            $this->loadOrganizationSettings();
            $this->generateScript();
        }
    }

    public function updatedSelectedOrganization()
    {
        $this->loadOrganizationSettings();
        $this->generateScript();
    }

    private function loadOrganizationSettings(): void
    {
        if (!$this->selectedOrganization) {
            return;
        }

        $organization = Organization::find($this->selectedOrganization);
        if (!$organization) {
            return;
        }

        $settings = is_array($organization->settings ?? null) ? $organization->settings : [];
        $this->widgetSettings['position'] = $settings['widget_position'] ?? 'bottom-right';
        $this->widgetSettings['theme'] = $settings['widget_theme'] ?? 'default';
        $this->widgetSettings['primaryColor'] = $settings['primary_color'] ?? '#007bff';
        $this->widgetSettings['greeting'] = $settings['welcome_message'] ?? 'Hello! How can I help you today?';
        $this->widgetSettings['collectEmail'] = (bool) ($settings['require_contact_for_guests'] ?? false);
    }

    public function generateScript()
    {
        if (!$this->selectedOrganization) {
            $this->generatedScript = '';
            return;
        }

        $organization = Organization::find($this->selectedOrganization);
        if (!$organization) {
            return;
        }

        $baseUrl = rtrim(config('app.url'), '/');
        $embedTarget = $organization->slug ?: (string) $organization->id;

        $this->generatedScript = <<<JS
<!-- AI Chat Support Widget -->
<!-- Organization: {$organization->name} -->
<script>
(function() {
    var script = document.createElement('script');
    script.src = '{$baseUrl}/widget/{$embedTarget}/script.js';
    script.async = true;
    document.head.appendChild(script);
})();
</script>
JS;
    }

    public function showScript()
    {
        $this->generateScript();
        $this->showScriptModal = true;
    }

    public function closeScriptModal()
    {
        $this->showScriptModal = false;
    }

    public function updateSettings()
    {
        if (!$this->selectedOrganization) {
            return;
        }

        $organization = Organization::find($this->selectedOrganization);
        if (!$organization) {
            return;
        }

        $settings = is_array($organization->settings ?? null) ? $organization->settings : [];
        $settings['widget_position'] = $this->widgetSettings['position'] ?? 'bottom-right';
        $settings['widget_theme'] = $this->widgetSettings['theme'] ?? 'default';
        $settings['primary_color'] = $this->widgetSettings['primaryColor'] ?? '#007bff';
        $settings['welcome_message'] = $this->widgetSettings['greeting'] ?? 'Hello! How can I help you today?';
        $settings['require_contact_for_guests'] = (bool) ($this->widgetSettings['collectEmail'] ?? false);
        $organization->settings = $settings;
        $organization->save();

        $this->generateScript();
        session()->flash('success', 'Widget settings updated successfully!');
    }

    public function getOrganizationsProperty()
    {
        return Organization::orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.admin.widget-script-manager')
            ->layout('layouts.admin');
    }
}
