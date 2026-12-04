{{-- The titles and the messages are shown as text; one marked as HTML (an Htmlable, e.g. new HtmlString($html)) is shown as it is. --}}
@if($error = admin_message_bag(session()->get('error')))
    <div class="alert alert-danger alert-dismissable">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-ban"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($error->get('title'), 0)) }}</h4>
        <p>{{ admin_message_html(\Illuminate\Support\Arr::get($error->get('message'), 0)) }}</p>
    </div>
@elseif ($errors = session()->get('errors'))
    @if ($errors->hasBag('error'))
      <div class="alert alert-danger alert-dismissable">

        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        @foreach($errors->getBag("error")->toArray() as $message)
            <p>{{ \Illuminate\Support\Arr::get($message, 0) }}</p>
        @endforeach
      </div>
    @endif
@elseif(isset($alert_error))
    <div class="alert alert-danger alert-dismissable">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-ban"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($alert_error->get('title'), 0)) }}</h4>
        <p>{{ admin_message_html(\Illuminate\Support\Arr::get($alert_error->get('message'), 0)) }}</p>
    </div>
@endif

@if($success = admin_message_bag(session()->get('success')))
    <div class="alert alert-success alert-dismissable">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-check"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($success->get('title'), 0)) }}</h4>
        <p>{{ admin_message_html(\Illuminate\Support\Arr::get($success->get('message'), 0)) }}</p>
    </div>
@endif

@if($info = admin_message_bag(session()->get('info')))
    <div class="alert alert-info alert-dismissable pt-0">
        <button type="button" class="btn-close float-end fs-8 pt-5" data-bs-dismiss="alert" aria-label="Close"></button>
        <h4 class="text-white pt-3"><i class="icon fa fa-info pe-2"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($info->get('title'), 0)) }}</h4>
        <p class="text-white">{{ admin_message_html(\Illuminate\Support\Arr::get($info->get('message'), 0)) }}</p>

    </div>
@endif

@if($warning = admin_message_bag(session()->get('warning')))
    <div class="alert alert-warning alert-dismissable">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-warning"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($warning->get('title'), 0)) }}</h4>
        <p>{{ admin_message_html(\Illuminate\Support\Arr::get($warning->get('message'), 0)) }}</p>
    </div>
@elseif(isset($alert_warning))
    <div class="alert alert-warning alert-dismissable">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h4><i class="icon fa fa-warning"></i>{{ admin_message_html(\Illuminate\Support\Arr::get($alert_warning->get('title'), 0)) }}</h4>
        <p>{{ admin_message_html(\Illuminate\Support\Arr::get($alert_warning->get('message'), 0)) }}</p>
    </div>
@endif