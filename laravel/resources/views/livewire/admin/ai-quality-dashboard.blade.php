<div>
  <div class="content-header"><div class="container-fluid"><h1>AI Quality Review</h1></div></div>
  <section class="content"><div class="container-fluid">
    <div class="alert alert-info">
      These are automated <strong>review flags, not confirmed errors</strong>. The scanner does not alter prompts, knowledge bases, visitor messages or live AI responses.
    </div>
    <div class="card"><div class="card-body">
      <div class="row align-items-center">
        <div class="col-md-3 mb-2"><strong>Open:</strong> {{ $counts['open'] ?? 0 }}</div>
        <div class="col-md-3 mb-2"><strong>Resolved:</strong> {{ $counts['resolved'] ?? 0 }}</div>
        <div class="col-md-3 mb-2"><strong>Dismissed:</strong> {{ $counts['dismissed'] ?? 0 }}</div>
        <div class="col-md-3 mb-2"><button class="btn btn-primary btn-sm" wire:click="scan" wire:loading.attr="disabled">Scan past 24 hours</button></div>
      </div>
      @if($scanResult)<div class="alert alert-secondary mt-2">{{ $scanResult }}</div>@endif
      <div class="row mt-2">
        <div class="col-md-4"><label>Status</label><select class="form-control" wire:model.live="status"><option value="open">Open</option><option value="resolved">Resolved</option><option value="dismissed">Dismissed</option><option value="all">All</option></select></div>
        <div class="col-md-5"><label>Organization</label><select class="form-control" wire:model.live="organizationId"><option value="">All organizations</option>@foreach($organizations as $org)<option value="{{ $org->id }}">{{ $org->name }}</option>@endforeach</select></div>
      </div>
    </div></div>
    <div class="card"><div class="card-header"><strong>Conversations needing review ({{ $findings->total() }})</strong></div>
      <div class="card-body">
        @forelse($findings as $finding)
          <div class="border rounded p-3 mb-3" wire:key="quality-conversation-{{ $finding->conversation_id }}">
            <div class="d-flex justify-content-between flex-wrap"><strong>{{ $finding->organization_name }}</strong><small>{{ $finding->latest_flag }}</small></div>
            <div class="text-muted my-2">{{ $finding->flag_count }} automated flag(s) in this conversation: {{ str_replace('_', ' ', $finding->categories) }}. These flags require checking the complete visitor–AI exchange.</div>
            <div class="mt-2">
              <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.chat-history', ['focusConversation' => $finding->conversation_id]) }}">Open conversation</a>
              @if($status === 'open')
                <button class="btn btn-outline-success btn-sm" wire:click="setStatus({{ $finding->conversation_id }}, 'resolved')">Mark resolved</button>
                <button class="btn btn-outline-secondary btn-sm" wire:click="setStatus({{ $finding->conversation_id }}, 'dismissed')">Dismiss</button>
              @else
                <button class="btn btn-outline-warning btn-sm" wire:click="setStatus({{ $finding->conversation_id }}, 'open')">Reopen</button>
              @endif
            </div>
          </div>
        @empty
          <p class="text-muted mb-0">No conversations for the selected filters.</p>
        @endforelse
        {{ $findings->links() }}
      </div>
    </div>
  </div></section>
</div>
