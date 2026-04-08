<?php

namespace App\Http\Controllers;

use App\Models\ExpenseJob;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseJobController extends Controller
{
    /**
     * Display a listing of expense jobs.
     */
    public function index(): Response
    {
        $jobs = ExpenseJob::with('receipts')
            ->latest()
            ->get()
            ->map(function ($job) {
                return [
                    'id' => $job->id,
                    'name' => $job->name,
                    'created_at' => $job->created_at->format('M d, Y g:i A'),
                    'receipts_count' => $job->receipts->count(),
                    'total_amount' => $job->receipts->sum(fn ($r) => $r->parsed_data['total'] ?? 0),
                    'receipts_preview' => $job->receipts->take(3)->map(fn ($r) => [
                        'vendor' => $r->parsed_data['vendor'] ?? 'Unknown',
                        'date' => $r->parsed_data['date'] ?? null,
                    ]),
                ];
            });

        return Inertia::render('Jobs/Index', [
            'jobs' => $jobs,
        ]);
    }

    /**
     * Show the form for editing the specified expense job.
     */
    public function edit(ExpenseJob $expenseJob): Response
    {
        $expenseJob->load('receipts');

        return Inertia::render('Receipts/Upload', [
            'job' => $expenseJob->toArray(),
            'receipts' => $expenseJob->receipts->toArray(),
        ]);
    }
}
