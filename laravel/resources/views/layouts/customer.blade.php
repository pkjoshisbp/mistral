<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ config('app.name', 'AI Chat Support Customer Panel') }}</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <!-- AdminLTE -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <!-- Global responsive overrides -->
  <style>
    /* Keep document scrolling vertical; wide tables retain their own scroll area. */
    html, body { overflow-x: hidden; }
    @supports (overflow: clip) {
      html, body { overflow-x: clip; }
    }
    .content-wrapper { min-width: 0; }
    .content-wrapper .table-responsive { max-width: 100%; }
    @media (max-width: 991.98px) {
      html, body { overscroll-behavior-x: none; }
      .content-wrapper { overflow-wrap: anywhere; }
      .content-wrapper .card, .content-wrapper .card-body { min-width: 0; }
      .content-wrapper .form-control { min-width: 0; max-width: 100%; }
    }
    @media (max-width: 576px) {
      .btn-group { flex-wrap: wrap; gap: 0.25rem; }
      .btn-group > .btn { border-radius: 0.25rem !important; }
      .card-header.d-flex { flex-wrap: wrap; }
      .content-header .breadcrumb { display: none; }
      .main-sidebar { z-index: 1045; }
    }
    .conversation-card .card-header { background: #f8f9fa; }
    .conversation-card .card-footer { border-top: 1px solid #dee2e6; }
    .message-content { word-break: break-word; white-space: normal; }
    .gap-1 { gap: 0.25rem !important; }
    .gap-2 { gap: 0.5rem !important; }
  </style>
  <!-- Livewire Styles -->
  @livewireStyles
@vite('resources/js/agent-realtime.js')
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      @auth
        @livewire('customer.new-chat-push-manager')
      @endauth
      @auth
      <!-- User Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#" role="button">
          <i class="fas fa-user"></i> {{ Auth::user()->name }}
          @if(Auth::user()->organization)
            <small class="badge badge-primary ml-1">{{ Auth::user()->organization->name }}</small>
          @endif
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <span class="dropdown-item dropdown-header">{{ Auth::user()->name }}</span>
          @if(Auth::user()->organization)
            <span class="dropdown-item dropdown-header text-sm">{{ Auth::user()->organization->name }}</span>
          @endif
          <div class="dropdown-divider"></div>
          <a href="{{ route('customer.profile.edit') }}" class="dropdown-item">
            <i class="fas fa-user mr-2"></i> Profile
          </a>
          <div class="dropdown-divider"></div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-left" style="background: none; border: none; width: 100%;">
              <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </button>
          </form>
        </div>
      </li>
      @endauth
      <li class="nav-item">
        <a class="nav-link" data-widget="fullscreen" href="#" role="button">
          <i class="fas fa-expand-arrows-alt"></i>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('customer.dashboard') }}" class="brand-link">
      <i class="fas fa-robot brand-image"></i>
      <span class="brand-text font-weight-light">AI Chat Support</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      @auth
      <!-- Sidebar user panel -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="image">
          <i class="fas fa-user-circle fa-2x text-white"></i>
        </div>
        <div class="info">
          <a href="{{ route('customer.profile.edit') }}" class="d-block">{{ Auth::user()->name }}</a>
          @if(Auth::user()->primaryOrganization())
            <small class="text-muted">{{ Auth::user()->primaryOrganization()->name }}</small>
          @endif
        </div>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <li class="nav-item">
            <a href="{{ route('customer.dashboard') }}" class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>Dashboard</p>
            </a>
          </li>
          
          @if(Auth::user()->hasAnyAccess())
          <li class="nav-header">DATA MANAGEMENT</li>
          <li class="nav-item">
            <a href="{{ route('customer.organization') }}" class="nav-link {{ request()->routeIs('customer.organization') ? 'active' : '' }}">
              <i class="nav-icon fas fa-building"></i>
              <p>Organization</p>
            </a>
          </li>
          <li class="nav-item has-treeview {{ request()->routeIs('customer.services') || request()->routeIs('customer.faqs') || request()->routeIs('customer.general-info') ? 'menu-open' : '' }}">
            <a href="#" class="nav-link {{ request()->routeIs('customer.services') || request()->routeIs('customer.faqs') || request()->routeIs('customer.general-info') ? 'active' : '' }}">
              <i class="nav-icon fas fa-magic"></i>
              <p>Content Hub <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="{{ route('customer.services') }}" class="nav-link {{ request()->routeIs('customer.services') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Services</p></a></li>
              <li class="nav-item"><a href="{{ route('customer.faqs') }}" class="nav-link {{ request()->routeIs('customer.faqs') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>FAQs</p></a></li>
              <li class="nav-item"><a href="{{ route('customer.general-info') }}" class="nav-link {{ request()->routeIs('customer.general-info') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>General Info</p></a></li>
            </ul>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.documents') }}" class="nav-link {{ request()->routeIs('customer.documents') ? 'active' : '' }}">
              <i class="nav-icon fas fa-file-alt"></i>
              <p>Documents</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.crawler') }}" class="nav-link {{ request()->routeIs('customer.crawler') ? 'active' : '' }}">
              <i class="nav-icon fas fa-spider"></i>
              <p>Website Crawler</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.api-integration') }}" class="nav-link {{ request()->routeIs('customer.api-integration') ? 'active' : '' }}">
              <i class="nav-icon fas fa-plug"></i>
              <p>API Integration</p>
            </a>
          </li>
          
          <li class="nav-item">
            <a href="{{ route('customer.integration-settings') }}" class="nav-link {{ request()->routeIs('customer.integration-settings') ? 'active' : '' }}">
              <i class="nav-icon fas fa-sliders-h"></i>
              <p>Integration Settings</p>
            </a>
          </li>
          
          <li class="nav-item">
            <a href="{{ route('customer.action-manager') }}" class="nav-link {{ request()->routeIs('customer.action-manager') ? 'active' : '' }}">
              <i class="nav-icon fas fa-cogs"></i>
              <p>Live Data Actions</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.csv-import') }}" class="nav-link {{ request()->routeIs('customer.csv-import') ? 'active' : '' }}">
              <i class="nav-icon fas fa-file-csv"></i>
              <p>CSV Import</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.catalog-prices') }}" class="nav-link {{ request()->routeIs('customer.catalog-prices') ? 'active' : '' }}">
              <i class="nav-icon fas fa-tags"></i>
              <p>Catalog Prices</p>
            </a>
          </li>
          <li class="nav-header">MY LEADS</li>
          <li class="nav-item">
            <a href="{{ route('customer.leads') }}" class="nav-link {{ request()->routeIs('customer.leads') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user-tag"></i>
              <p>My Leads</p>
            </a>
          </li>

          <li class="nav-header">WIDGET &amp; INTEGRATIONS</li>
          <li class="nav-item">
            <a href="{{ route('customer.widget') }}" class="nav-link {{ request()->routeIs('customer.widget') ? 'active' : '' }}">
              <i class="nav-icon fas fa-code"></i>
              <p>Widget Settings</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.whatsapp') }}" class="nav-link {{ request()->routeIs('customer.whatsapp') ? 'active' : '' }}">
              <i class="nav-icon fab fa-whatsapp"></i>
              <p>WhatsApp Integration</p>
            </a>
          </li>

          <li class="nav-header">LIVE CHAT</li>
          <li class="nav-item">
            <a href="{{ route('customer.chat-test') }}" class="nav-link {{ request()->routeIs('customer.chat-test') ? 'active' : '' }}">
              <i class="nav-icon fas fa-flask"></i>
              <p>Test Chat</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.live-chats') }}" class="nav-link {{ request()->routeIs('customer.live-chats') ? 'active' : '' }}">
              <i class="nav-icon fas fa-headset"></i>
              <p>Live Chats</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.chat-history') }}" class="nav-link {{ request()->routeIs('customer.chat-history') ? 'active' : '' }}">
              <i class="nav-icon fas fa-history"></i>
              <p>Chat History</p>
            </a>
          </li>

          <li class="nav-header">PERSONAL ASSISTANT</li>
          <li class="nav-item">
            <a href="{{ route('customer.personal-assistant') }}" class="nav-link {{ request()->routeIs('customer.personal-assistant') ? 'active' : '' }}">
              <i class="nav-icon fas fa-microphone"></i>
              <p>Personal Assistant</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.personal-assistant-widget') }}" class="nav-link {{ request()->routeIs('customer.personal-assistant-widget') ? 'active' : '' }}">
              <i class="nav-icon fas fa-comment-dots"></i>
              <p>Assistant Widget</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.assistant-memory') }}" class="nav-link {{ request()->routeIs('customer.assistant-memory') ? 'active' : '' }}">
              <i class="nav-icon fas fa-brain"></i>
              <p>Extended Memory</p>
            </a>
          </li>
          @else
          <li class="nav-header">ACCESS REQUIRED</li>
          <li class="nav-item">
            <div class="nav-link text-muted">
              <i class="nav-icon fas fa-lock"></i>
              <p><small>Subscription or credits required to access features</small></p>
            </div>
          </li>
          @endif

          <li class="nav-header">ACCOUNT</li>
          <li class="nav-item">
            <a href="{{ route('customer.subscription') }}" class="nav-link {{ request()->routeIs('customer.subscription') ? 'active' : '' }}">
              <i class="nav-icon fas fa-credit-card"></i>
              <p>Subscription</p>
            </a>
          </li>
          @if(Auth::user()->hasAnyAccess())
          <li class="nav-item">
            <a href="{{ route('customer.token-usage') }}" class="nav-link {{ request()->routeIs('customer.token-usage') ? 'active' : '' }}">
              <i class="nav-icon fas fa-microchip"></i>
              <p>Token Usage</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('customer.credits') }}" class="nav-link {{ request()->routeIs('customer.credits') ? 'active' : '' }}">
              <i class="nav-icon fas fa-coins"></i>
              <p>My Credits</p>
            </a>
          </li>
          @endif
          <li class="nav-item">
            <a href="{{ route('customer.profile.edit') }}" class="nav-link {{ request()->routeIs('customer.profile.edit') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user"></i>
              <p>Profile</p>
            </a>
          </li>
        </ul>
      </nav>
      @endauth
    </div>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    @isset($slot)
      {{ $slot }}
    @else
      @yield('content')
    @endisset
  </div>

  <!-- Footer -->
  <footer class="main-footer">
    <strong>Copyright &copy; 2025 AI Chat Support.</strong>
    All rights reserved.
    <div class="float-right d-none d-sm-inline-block">
      <b>Customer Panel</b> v1.0.0
    </div>
  </footer>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<!-- Check for payment redirect after login -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectedPlanId = sessionStorage.getItem('selected_plan_id');
    const paymentProvider = sessionStorage.getItem('payment_provider');
    
    if (selectedPlanId && paymentProvider) {
        // Show notification and redirect
        setTimeout(() => {
            if (confirm('You were in the process of subscribing to a plan. Would you like to continue with the payment?')) {
                // Redirect back to homepage to trigger payment
                window.location.href = '{{ url("/") }}#plans';
            } else {
                // Clear stored values if user cancels
                sessionStorage.removeItem('selected_plan_id');
                sessionStorage.removeItem('payment_provider');
            }
        }, 1000);
    }
});
</script>

<!-- Livewire Scripts -->
@livewireScripts
</body>
</html>
