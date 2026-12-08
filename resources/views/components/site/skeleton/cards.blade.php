@props(['count' => 12])

{{-- شبکه‌ی کارت‌ها با همان ستون‌بندی grid-list--songs. --}}
<ul class="grid-list grid-list--songs" role="list" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        <li><x-site.skeleton.card /></li>
    @endfor
</ul>
