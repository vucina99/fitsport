<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageLegalApprovalRequest;
use App\Models\Page;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Legal pages (privacy, cookies, terms) stay draft-labelled and noindex until a
 * responsible person approves the exact text. Editing the text clears the approval.
 */
class PageLegalApprovalController extends Controller
{
    public function store(PageLegalApprovalRequest $request, Page $page, ActivityLogger $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $page, $activity) {
            $page->forceFill(['legal_approved_at' => now()])->save();
            $activity->log('page.legal_approved', $page, 'Pravno odobrenje: '.$page->key, [], $request->user());
        });

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Pravni tekst je odobren.');
    }
}
