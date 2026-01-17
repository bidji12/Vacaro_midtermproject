<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Member;
use App\Models\Plan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB; // To use for more complex stats if needed
use Illuminate\Support\Facades\Storage;
use Dompdf\Dompdf;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource (Dashboard/Members Page).
     */
    public function index(Request $request)
    {
        $query = Member::with('plan');

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        if ($request->filled('plan_filter') && $request->plan_filter != '') {
            $query->where('plan_id', $request->plan_filter);
        }

        // Fetch real data from the database
        $plans = Plan::all(); // Used for dropdowns

        // Fetch members along with their associated plan name (using Eager Loading)
        $members = $query->latest()->get();

        // Calculate real statistics for the cards
        $totalMembers = Member::count();
        $totalPlans = Plan::count();
        // Calculate the membership rate (percentage of members actively enrolled in a plan)
        $membersWithPlan = Member::whereNotNull('plan_id')->count();
        $membershipRate = $totalMembers > 0 ? round(($membersWithPlan / $totalMembers) * 100) . '%' : '0%';

        $stats = [
            'total_members' => $totalMembers,
            'total_plans' => $totalPlans,
            'membership_rate' => $membershipRate,
        ];

        return view('dashboard', compact('members', 'plans', 'stats'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email',
            'start_date' => 'required|date',
            'plan_id' => 'nullable|exists:plans,id',
            'member_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($request->hasFile('member_photo')) {
            $photoPath = $request->file('member_photo')->store('member_photos', 'public');
            $validated['photo'] = $photoPath;
        }

        Member::create($validated);

        return back()->with('success', 'Member added successfully!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email,'.$member->id,
            'start_date' => 'required|date',
            'plan_id' => 'nullable|exists:plans,id',
            'member_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($request->hasFile('member_photo')) {
            if($member->photo) {
                Storage::disk('public')->delete($member->photo);
            }
            $photoPath = $request->file('member_photo')->store('member_photos', 'public');
            $validated['photo'] = $photoPath;
        }

        $member->update($validated);

        return back()->with('success', 'Member updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {
        // 1. Database Delete Logic
        $member->delete();

        return back()->with('success', 'Member deleted successfully!');
    }

    public function trash()
    {
        $members = Member::onlyTrashed()->with('plan')->latest('deleted_at')->get();
        $plans = Plan::all();

        return view('trash', compact('members', 'plans'));
    }

    public function restore ($id)
    {
        $members = Member::withTrashed()-> findOrFail($id);
        $members->restore();

        return redirect()->route('dashboard')->with('success', 'Member restored successfully!');
    }

    public function forceDelete($id)
    {
        $members = Member::withTrashed()->findOrFail($id);
        
        if ($members->photo) {
            Storage::disk('public')->delete($members->photo);
        }

        $members->forceDelete();
        return redirect()->route('members.trash')->with('success', 'Member permanently deleted!');
    }

    public function export(Request $request)
    {
        $query = Member::with('plan');

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        if ($request->filled('plan_filter') && $request->plan_filter != '') {
            $query->where('plan_id', $request->plan_filter);
        }

        // Fetch real data from the database
        $members = $query->latest()->get();

        $filename = 'members_export_' .date('Y-m-d_His') . '_pdf';

        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Members Export</title>
            <style>
                body {
                    font-family: "Helvetica", Arial, sans-serif;
                    background: #f0f9f9; /* teal-50 */
                    margin: 0;
                    padding: 30px;
                    color: #0f172a; /* slate-900 */
                }

                .container {
                    max-width: 1100px;
                    margin: auto;
                    background: #ffffff; /* white */
                    padding: 32px;
                    border-radius: 10px;
                    border: 1px solid #cbd5e1; /* slate-300 */
                }

                .header {
                    text-align: center;
                    margin-bottom: 30px;
                }

                .header h1 {
                    margin: 0;
                    font-size: 26px;
                    letter-spacing: 0.5px;
                    color: #0f172a; /* slate-900 */
                }

                .header p {
                    margin-top: 8px;
                    font-size: 14px;
                    color: #64748b; /* slate-500 */
                }

                .divider {
                    height: 2px;
                    background: #cbd5e1; /* slate-300 */
                    margin: 25px 0;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 14px;
                }

                th {
                    background: #e0f2f1; /* teal-100 */
                    color: #0f172a; /* slate-900 */
                    padding: 12px 10px;
                    text-align: left;
                    font-weight: 600;
                    border-bottom: 1px solid #cbd5e1; /* slate-300 */
                }

                td {
                    padding: 10px;
                    border-bottom: 1px solid #cbd5e1; /* slate-300 */
                    vertical-align: top;
                    color: #334155; /* slate-700 */
                }

                tr:nth-child(even) {
                    background: #f0f9f9; /* teal-50 */
                }

                .badge {
                    display: inline-block;
                    padding: 4px 10px;
                    font-size: 12px;
                    border-radius: 999px;
                    background: #d1fae5; /* green-100 */
                    color: #065f46; /* green-700 */
                    font-weight: 600;
                }

                .email {
                    color: #1e40af; /* blue-800 */
                }

                .date {
                    color: #0f172a; /* slate-900 */
                    font-weight: bold;
                }

                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 13px;
                    color: #64748b; /* slate-500 */
                }

                @media print {
                    body {
                        background: white;
                        padding: 0;
                    }
                    .container {
                        border-radius: 0;
                        border: none;
                    }
                }
            </style>
        </head>
        <body>
            <div class="container">

                <div class="header">
                    <h1>Members Report</h1>
                    <p>
                        Exported on ' . date('F d, Y \\a\\t h:i A') . '<br>
                        Total Members: ' . $members->count() . '
                    </p>
                </div>

                <div class="divider"></div>

                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Start Date</th>
                            <th>Membership Plan</th>
                        </tr>
                    </thead>
                    <tbody>';
                        
        $number = 1;
        foreach ($members as $member) {
            $html .= '<tr>
                <td>' . $number++ . '</td>
                <td>';
            if ($member->photo) {
                $html .= '<img src="' . asset('storage/' . $member->photo) . '" alt="' . htmlspecialchars($member->name) . '" style="height:40px;width:40px;border-radius:50%;object-fit:cover;">';
            } else {
                $html .= 'N/A';
            }
            $html .= '</td>
                <td>' . htmlspecialchars($member->name) . '</td>
                <td class="email">' . htmlspecialchars($member->email) . '</td>
                <td class="date">' . \Carbon\Carbon::parse($member->start_date)->format('F d, Y') . '</td>
                <td><span class="badge">' . htmlspecialchars($member->plan?->name ?? 'N/A') . '</span></td>
            </tr>';
        }

        $html .= '</tbody>
                </table>

                <div class="footer">
                    Total Members: ' . $members->count() . '<br/>
                    © ' . date('Y') . ' Membership Management System. All rights reserved.
                </div>

            </div>
        </body>
        </html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->stream($filename, ['Attachment' => true]);
    }
}
