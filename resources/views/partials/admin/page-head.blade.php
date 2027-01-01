{{-- Title + breadcrumb for every admin page, from AppServiceProvider's $pageTitle / $breadcrumb
     (same data partials/breadcrumbs.blade.php shows). A page can hide it with @section('ax_hide_head', '1'). --}}
@hasSection('ax_hide_head')
@else
    @if(!empty($pageTitle) || !empty($breadcrumb))
        <x-admin.page-head :title="$pageTitle ?? ''" :crumbs="$breadcrumb ?? []" />
    @endif
@endif
