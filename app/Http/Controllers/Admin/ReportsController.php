<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

/** Staff: private reports, and suspending or banning accounts. */
class ReportsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(in_array($request->user()->staff_role, ['super_admin', 'safety'], true), 403);

        $status = $request->query('status', 'open');

        return view('admin.reports', [
            'status' => $status,
            'reports' => Report::with(['reporter', 'subject'])->where('status', $status)->oldest()->paginate(30)->withQueryString(),
        ]);
    }

    public function update(Request $request, Report $report)
    {
        abort_unless(in_array($request->user()->staff_role, ['super_admin', 'safety'], true), 403);

        $data = $request->validate(['staff_note' => 'nullable|string|max:2000', 'status' => 'required|in:open,closed']);
        $report->update($data);

        return back()->with('status', 'Report updated.');
    }

    public function status(Request $request, User $user)
    {
        abort_unless(in_array($request->user()->staff_role, ['super_admin', 'safety'], true), 403);
        abort_if($user->isStaff(), 403);

        $data = $request->validate(['status' => 'required|in:active,suspended,banned']);
        $user->update($data);

        return back()->with('status', $user->publicName().' is now '.$data['status'].'.');
    }
}
