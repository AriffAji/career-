<?php

namespace App\Http\Controllers;

use App\Models\EmployeeChangeFlag;
use Illuminate\Http\Request;

class ChangeFlagController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status') === 'ditinjau' ? 'ditinjau' : 'menunggu';

        $flags = EmployeeChangeFlag::with(['employee', 'batch'])
            ->where('status', $status)
            ->when($request->integer('employee'), fn ($q, $id) => $q->where('employee_id', $id))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('flags.index', [
            'flags' => $flags,
            'status' => $status,
            'fields' => config('employee_import.fields'),
            'pendingCount' => EmployeeChangeFlag::where('status', 'menunggu')->count(),
        ]);
    }

    public function review(EmployeeChangeFlag $flag)
    {
        $flag->update(['status' => 'ditinjau', 'resolved_at' => now()]);

        return back()->with('status', 'Perubahan ditandai sudah ditinjau.');
    }
}
