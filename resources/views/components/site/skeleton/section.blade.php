@props(['count' => 6])

{{-- یک بخش با عنوان و ردیف کارت‌ها (مثل کاروسل‌های خانه). --}}
<section class="section" aria-hidden="true">
    <div class="section__head">
        <span class="sk sk--heading"></span>
        <span class="sk sk--link"></span>
    </div>
    <div class="carousel">
        <ul class="carousel__track" role="list">
            @for ($i = 0; $i < $count; $i++)
                <li class="carousel__item"><x-site.skeleton.card /></li>
            @endfor
        </ul>
    </div>
</section>
