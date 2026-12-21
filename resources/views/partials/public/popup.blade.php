{{-- Phase 10 — marketing popup host. public/js/popup.js reads the JSON payload, picks at most one
     eligible popup and builds the modal (triggers, frequency, impression + click tracking). --}}
@if (! empty($popupCandidates))
  <div id="utPopupRoot" class="ut-popup-root" hidden
       data-popups="{{ json_encode($popupCandidates) }}"
       data-impression-url="{{ route('public.popup.impression', ['popup' => '__ID__']) }}"></div>
@endif
