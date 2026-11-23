<?php

namespace App\View\Components\Admin;

use App\Models\Comment;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** نشان تعداد کامنت‌های در انتظار تأیید کنار لینک «کامنت‌ها» در سایدبار (بدون کش؛ هر بار شمارش تازه). */
class PendingComments extends Component
{
    private const MAX = 99;

    public int $count;

    public function __construct()
    {
        $this->count = Comment::query()->pending()->count();
    }

    public function label(): string
    {
        return \App\Support\Persian::digits(min($this->count, self::MAX)).($this->count > self::MAX ? '+' : '');
    }

    public function render(): View
    {
        return view('components.admin.pending-comments');
    }
}
